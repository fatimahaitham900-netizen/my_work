<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EquipmentRepair;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentRepairService
{
    public const string ADMIN_CATEGORY = 'إجراءات نقل / بيع / إدخال';

    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<EquipmentRepair>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = EquipmentRepair::query();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('equipment_code', 'like', "%{$search}%")
                    ->orWhere('branch', 'like', "%{$search}%")
                    ->orWhere('site_location', 'like', "%{$search}%")
                    ->orWhere('fault_category', 'like', "%{$search}%")
                    ->orWhere('repair_report', 'like', "%{$search}%");
            });
        }

        foreach (['branch', 'site_location', 'fault_category', 'equipment_code', 'report_month'] as $column) {
            $value = trim((string) ($filters[$column] ?? ''));
            if ($value !== '') {
                $query->where($column, $value);
            }
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $query->whereDate('reported_at', '>=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $query->whereDate('reported_at', '<=', $dateTo);
        }

        return $query
            ->orderByDesc('report_month')
            ->orderByRaw('CASE WHEN row_no IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('row_no', 'asc')
            ->orderByDesc('reported_at')
            ->orderByDesc('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, EquipmentRepair>
     */
    public function paginate(array $filters, int $perPage = 100): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function kpis(array $filters = []): array
    {
        $records = $this->filteredQuery($filters)->get([
            'equipment_code',
            'branch',
            'repair_cost',
            'fault_category',
        ]);

        $total = $records->count();
        $totalCost = (float) $records->sum('repair_cost');
        $uniqueEquipment = $records->pluck('equipment_code')
            ->map(static fn (?string $c): string => strtoupper(trim((string) $c)))
            ->filter()
            ->unique()
            ->count();

        $repeatCodesCount = $records
            ->where('fault_category', '!=', self::ADMIN_CATEGORY)
            ->pluck('equipment_code')
            ->map(static fn (?string $c): string => strtoupper(trim((string) $c)))
            ->filter()
            ->countBy()
            ->filter(static fn (int $cnt): bool => $cnt >= 2)
            ->count();

        $actualRepairsCount = $records
            ->where('fault_category', '!=', self::ADMIN_CATEGORY)
            ->count();

        return [
            'total' => $total,
            'actual_repairs' => $actualRepairsCount,
            'unique_equipment' => $uniqueEquipment,
            'repeat_equipment_count' => $repeatCodesCount,
            'total_cost' => number_format($totalCost, 0),
            'total_cost_raw' => $totalCost,
            'avg_cost' => $actualRepairsCount > 0 ? number_format($totalCost / $actualRepairsCount, 0) : '0',
        ];
    }

    /**
     * @return array{branches: list<string>, site_locations: list<string>, fault_categories: list<string>, equipment_codes: list<string>, report_months: list<string>}
     */
    public function filterOptions(): array
    {
        $distinct = static fn (string $column): array => EquipmentRepair::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->all();

        $months = EquipmentRepair::query()
            ->whereNotNull('report_month')
            ->where('report_month', '!=', '')
            ->distinct()
            ->orderByDesc('report_month')
            ->pluck('report_month')
            ->all();

        return [
            'branches' => $distinct('branch'),
            'site_locations' => $distinct('site_location'),
            'fault_categories' => $distinct('fault_category'),
            'equipment_codes' => $distinct('equipment_code'),
            'report_months' => $months,
        ];
    }

    /**
     * Rank equipment/vehicles with the most repairs & recurring issues.
     *
     * @param  array<string, mixed>  $filters
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int|float>}
     */
    public function topBrokenEquipmentAnalytics(array $filters = []): array
    {
        $records = $this->filteredQuery($filters)
            ->where('fault_category', '!=', self::ADMIN_CATEGORY)
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->get();

        $grouped = $records->groupBy(static fn (EquipmentRepair $r): string => strtoupper(trim((string) $r->equipment_code)));

        $rows = [];
        foreach ($grouped as $code => $items) {
            /** @var Collection<int, EquipmentRepair> $items */
            $repairsCount = $items->count();
            $totalCost = (float) $items->sum('repair_cost');
            $maxCost = (float) $items->max('repair_cost');
            $avgCost = $repairsCount > 0 ? $totalCost / $repairsCount : 0.0;

            $topCategory = $items->pluck('fault_category')
                ->filter()
                ->countBy()
                ->sortDesc()
                ->keys()
                ->first() ?? 'غير محدد';

            $branches = $items->pluck('branch')->filter()->unique()->values()->all();
            $locations = $items->pluck('site_location')->filter()->unique()->values()->all();

            $latestReportAt = $items->pluck('reported_at')->filter()->sortDesc()->first();

            $reportsList = $items
                ->sortByDesc('reported_at')
                ->take(4)
                ->map(static fn (EquipmentRepair $r): array => [
                    'date' => $r->reported_at?->format('Y-m-d') ?? '—',
                    'cost' => (float) $r->repair_cost,
                    'category' => $r->fault_category ?: 'غير محدد',
                    'report' => $r->repair_report ?: 'بدون وصف',
                ])
                ->values()
                ->all();

            $rows[] = [
                'equipment_code' => $code,
                'vehicle_type' => EquipmentRepair::inferVehicleType($code),
                'branch' => implode(' / ', $branches) ?: '—',
                'site_location' => $locations[0] ?? '—',
                'repairs_count' => $repairsCount,
                'is_repeated' => $repairsCount >= 2,
                'total_cost' => $totalCost,
                'avg_cost' => $avgCost,
                'max_cost' => $maxCost,
                'top_category' => $topCategory,
                'categories_count' => $items->pluck('fault_category')->filter()->unique()->count(),
                'latest_reported_at' => $latestReportAt?->format('Y-m-d H:i') ?? '—',
                'recent_reports' => $reportsList,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['repairs_count'] <=> $a['repairs_count']
            ?: $b['total_cost'] <=> $a['total_cost']
            ?: strcmp($a['equipment_code'], $b['equipment_code']));

        $repeatedUnits = array_values(array_filter($rows, static fn (array $r): bool => $r['repairs_count'] >= 2));

        return [
            'rows' => $rows,
            'summary' => [
                'total_units' => count($rows),
                'repeated_units' => count($repeatedUnits),
                'single_units' => count($rows) - count($repeatedUnits),
                'repeated_tickets' => array_sum(array_column($repeatedUnits, 'repairs_count')),
                'repeated_cost' => array_sum(array_column($repeatedUnits, 'total_cost')),
            ],
        ];
    }

    /**
     * Group recurring fault categories and repeated fault patterns.
     *
     * @param  array<string, mixed>  $filters
     * @return array{categories: list<array<string, mixed>>, repeated_equipment_categories: list<array<string, mixed>>, total_repairs: int, total_cost: float}
     */
    public function recurringFaultsAnalytics(array $filters = []): array
    {
        $records = $this->filteredQuery($filters)->get();
        $totalRepairs = $records->count();
        $totalCost = (float) $records->sum('repair_cost');

        $categories = [];
        foreach ($records->groupBy(static fn (EquipmentRepair $r): string => $r->fault_category ?: 'غير محدد') as $category => $items) {
            /** @var Collection<int, EquipmentRepair> $items */
            $count = $items->count();
            $catCost = (float) $items->sum('repair_cost');
            $uniqueUnits = $items->pluck('equipment_code')
                ->map(static fn (?string $c): string => strtoupper(trim((string) $c)))
                ->filter()
                ->unique()
                ->count();

            $topBranches = $items->pluck('branch')
                ->filter()
                ->countBy()
                ->sortDesc()
                ->take(3)
                ->map(static fn (int $cnt, string $name): string => "{$name} ({$cnt})")
                ->values()
                ->all();

            $topUnits = $items->pluck('equipment_code')
                ->filter()
                ->countBy()
                ->sortDesc()
                ->take(4)
                ->map(static fn (int $cnt, string $code): string => $cnt > 1 ? "{$code} ({$cnt}×)" : $code)
                ->values()
                ->all();

            $categories[] = [
                'category' => $category,
                'count' => $count,
                'count_pct' => $totalRepairs > 0 ? round(($count / $totalRepairs) * 100, 1) : 0.0,
                'total_cost' => $catCost,
                'cost_pct' => $totalCost > 0 ? round(($catCost / $totalCost) * 100, 1) : 0.0,
                'avg_cost' => $count > 0 ? $catCost / $count : 0.0,
                'unique_units' => $uniqueUnits,
                'top_branches' => $topBranches,
                'top_units' => $topUnits,
                'is_admin' => $category === self::ADMIN_CATEGORY,
            ];
        }

        usort($categories, static fn (array $a, array $b): int => $b['count'] <=> $a['count'] ?: $b['total_cost'] <=> $a['total_cost']);

        // Also surface specific equipment units that experienced the SAME fault category >= 2 times
        $repeatedSameFault = [];
        $actual = $records->where('fault_category', '!=', self::ADMIN_CATEGORY)
            ->filter(static fn (EquipmentRepair $r): bool => trim((string) $r->equipment_code) !== '');

        foreach ($actual->groupBy(static fn (EquipmentRepair $r): string => strtoupper(trim((string) $r->equipment_code)).'||'.($r->fault_category ?: 'غير محدد')) as $compositeKey => $items) {
            if ($items->count() < 2) {
                continue;
            }
            [$eqCode, $faultCat] = explode('||', $compositeKey, 2);
            $repeatedSameFault[] = [
                'equipment_code' => $eqCode,
                'vehicle_type' => EquipmentRepair::inferVehicleType($eqCode),
                'branch' => $items->pluck('branch')->filter()->first() ?: '—',
                'fault_category' => $faultCat,
                'occurrences' => $items->count(),
                'total_cost' => (float) $items->sum('repair_cost'),
                'details' => $items->pluck('repair_report')->filter()->take(3)->implode(' • '),
            ];
        }

        usort($repeatedSameFault, static fn (array $a, array $b): int => $b['occurrences'] <=> $a['occurrences'] ?: $b['total_cost'] <=> $a['total_cost']);

        return [
            'categories' => $categories,
            'repeated_equipment_categories' => $repeatedSameFault,
            'total_repairs' => $totalRepairs,
            'total_cost' => $totalCost,
        ];
    }

    /**
     * Build comprehensive technical report data: by branch, by vehicle type, high-cost repairs, and findings.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function technicalReportAnalytics(array $filters = []): array
    {
        $records = $this->filteredQuery($filters)->get();
        $totalCount = $records->count();
        $totalCost = (float) $records->sum('repair_cost');

        $actualRecords = $records->where('fault_category', '!=', self::ADMIN_CATEGORY);
        $adminRecords = $records->where('fault_category', self::ADMIN_CATEGORY);
        $zeroCostCount = $records->filter(static fn (EquipmentRepair $r): bool => (float) $r->repair_cost <= 0)->count();

        // 1. Branch breakdown
        $byBranch = [];
        foreach ($records->groupBy(static fn (EquipmentRepair $r): string => trim((string) ($r->branch ?? '')) ?: 'غير محدد') as $branch => $items) {
            $cnt = $items->count();
            $cost = (float) $items->sum('repair_cost');
            $topCat = $items->where('fault_category', '!=', self::ADMIN_CATEGORY)
                ->pluck('fault_category')
                ->countBy()
                ->sortDesc()
                ->keys()
                ->first() ?? ($items->pluck('fault_category')->countBy()->sortDesc()->keys()->first() ?? '—');

            $byBranch[] = [
                'branch' => $branch,
                'count' => $cnt,
                'unique_units' => $items->pluck('equipment_code')->map(static fn (?string $c): string => strtoupper(trim((string) $c)))->filter()->unique()->count(),
                'total_cost' => $cost,
                'cost_pct' => $totalCost > 0 ? round(($cost / $totalCost) * 100, 1) : 0.0,
                'avg_cost' => $cnt > 0 ? $cost / $cnt : 0.0,
                'top_fault' => $topCat,
            ];
        }
        usort($byBranch, static fn (array $a, array $b): int => $b['total_cost'] <=> $a['total_cost'] ?: $b['count'] <=> $a['count']);

        // 2. Vehicle/Equipment Type breakdown (derived from equipment_code prefix)
        $byVehicleType = [];
        foreach ($actualRecords->groupBy(static fn (EquipmentRepair $r): string => EquipmentRepair::inferVehicleType($r->equipment_code)) as $vType => $items) {
            $cnt = $items->count();
            $cost = (float) $items->sum('repair_cost');
            $topCat = $items->pluck('fault_category')->countBy()->sortDesc()->keys()->first() ?? '—';

            $byVehicleType[] = [
                'vehicle_type' => $vType,
                'count' => $cnt,
                'unique_units' => $items->pluck('equipment_code')->map(static fn (?string $c): string => strtoupper(trim((string) $c)))->filter()->unique()->count(),
                'total_cost' => $cost,
                'cost_pct' => $totalCost > 0 ? round(($cost / $totalCost) * 100, 1) : 0.0,
                'avg_cost' => $cnt > 0 ? $cost / $cnt : 0.0,
                'top_fault' => $topCat,
            ];
        }
        usort($byVehicleType, static fn (array $a, array $b): int => $b['total_cost'] <=> $a['total_cost'] ?: $b['count'] <=> $a['count']);

        // 3. Top expensive individual repairs
        $expensiveRepairs = $records
            ->filter(static fn (EquipmentRepair $r): bool => (float) $r->repair_cost > 0)
            ->sortByDesc(static fn (EquipmentRepair $r): array => [(float) $r->repair_cost, $r->reported_at?->timestamp ?? 0])
            ->take(15)
            ->map(static fn (EquipmentRepair $r): array => [
                'row_no' => $r->row_no,
                'equipment_code' => $r->equipment_code ?: '—',
                'vehicle_type' => EquipmentRepair::inferVehicleType($r->equipment_code),
                'branch' => $r->branch ?: '—',
                'reported_at' => $r->reported_at?->format('Y-m-d') ?? '—',
                'repair_cost' => (float) $r->repair_cost,
                'fault_category' => $r->fault_category ?: '—',
                'repair_report' => $r->repair_report ?: '—',
            ])
            ->values()
            ->all();

        $recurring = $this->recurringFaultsAnalytics($filters);
        $topEquipment = $this->topBrokenEquipmentAnalytics($filters);

        // 4. Data-driven Engineering Findings & Recommendations
        $findings = [];
        $topCat = $recurring['categories'][0] ?? null;
        if ($topCat !== null) {
            $findings[] = [
                'severity' => 'rose',
                'title' => sprintf('الأعطال الأكثر تكراراً: %s (%d بلاغ — %.1f%%)', $topCat['category'], $topCat['count'], $topCat['count_pct']),
                'detail' => sprintf('بلغت تكلفتها الإجمالية %s ر.س (%.1f%% من إجمالي التكلفة) وأثرت على %d معدة/سيارة. يوصى بمراجعة جودة الإطارات/الوقائية أو فحص المسارات الميدانية بالمشروع.', number_format($topCat['total_cost'], 0), $topCat['cost_pct'], $topCat['unique_units']),
            ];
        }

        $topCostBranch = $byBranch[0] ?? null;
        if ($topCostBranch !== null) {
            $findings[] = [
                'severity' => 'amber',
                'title' => sprintf('أعلى فرع استهلاكاً لتكاليف الإصلاح: %s (%s ر.س — %.1f%%)', $topCostBranch['branch'], number_format($topCostBranch['total_cost'], 0), $topCostBranch['cost_pct']),
                'detail' => sprintf('سُجل في الفرع %d بلاغ إصلاح على %d معدة بمتوسط %s ر.س للبلاغ، وأبرز الأعطال فيه (%s).', $topCostBranch['count'], $topCostBranch['unique_units'], number_format($topCostBranch['avg_cost'], 0), $topCostBranch['top_fault']),
            ];
        }

        $repeatedCount = (int) ($topEquipment['summary']['repeated_units'] ?? 0);
        if ($repeatedCount > 0) {
            $topUnit = $topEquipment['rows'][0];
            $findings[] = [
                'severity' => 'indigo',
                'title' => sprintf('مؤشر تكرار الأعطال: %d معدة/سيارة تكرر دخولها للورشة مرتين فأكثر', $repeatedCount),
                'detail' => sprintf('تتصدرها %s (%s) بعدد %d مرات وتكلفة %s ر.س (%s). يوصى بإدخال المعدات التي تكررت أعطالها 4+ مرات للفحص الهندسي الشامل لتجنب تكرار الصرف.', $topUnit['equipment_code'], $topUnit['vehicle_type'], $topUnit['repairs_count'], number_format($topUnit['total_cost'], 0), $topUnit['top_category']),
            ];
        }

        if ($adminRecords->count() > 0 || $zeroCostCount > 0) {
            $findings[] = [
                'severity' => 'slate',
                'title' => sprintf('سجلات غير صيانية / بتكلفة صفرية: %d سجل بتكلفة صفرية منها %d إجراءات بيع أو نقل', $zeroCostCount, $adminRecords->count()),
                'detail' => 'يظهر في كشف الشهر سجلات معدات مباعة ("تم البيع / تشليح") وإدخالات بالخطأ وأوامر نقل بين الورش؛ يوصى بفصل قيود الأصول المباعة عن كشوف الصيانة الشهرية مستقبلاً لرفع دقة المؤشر.',
            ];
        }

        return [
            'totals' => [
                'total_count' => $totalCount,
                'actual_repairs' => $actualRecords->count(),
                'admin_entries' => $adminRecords->count(),
                'zero_cost_count' => $zeroCostCount,
                'total_cost' => $totalCost,
                'avg_cost' => $actualRecords->count() > 0 ? $totalCost / $actualRecords->count() : 0.0,
                'unique_units' => (int) ($topEquipment['summary']['total_units'] ?? 0),
                'repeated_units' => $repeatedCount,
            ],
            'by_branch' => $byBranch,
            'by_vehicle_type' => $byVehicleType,
            'expensive_repairs' => $expensiveRepairs,
            'top_categories' => array_slice($recurring['categories'], 0, 10),
            'findings' => $findings,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): EquipmentRepair
    {
        $data['fault_category'] = $data['fault_category'] ?? EquipmentRepair::classifyFault($data['repair_report'] ?? null);
        $data['repair_cost'] = $data['repair_cost'] ?? 0;

        $record = EquipmentRepair::query()->create($data);
        DashboardService::clearCache();

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(EquipmentRepair $record, array $data): EquipmentRepair
    {
        if (! isset($data['fault_category']) && array_key_exists('repair_report', $data)) {
            $data['fault_category'] = EquipmentRepair::classifyFault($data['repair_report']);
        }
        $data['repair_cost'] = $data['repair_cost'] ?? 0;

        $record->update($data);
        DashboardService::clearCache();

        return $record->refresh();
    }

    public function delete(EquipmentRepair $record): void
    {
        $record->delete();
        DashboardService::clearCache();
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(EquipmentRepair $record, bool $includeAudit): array
    {
        return [
            'id' => $record->id,
            'title' => sprintf('%s — %s', $record->equipment_code ?: 'إصلاح', $record->branch ?: '—'),
            'subtitle' => $record->site_location ?: 'سجل إصلاح المعدات والسيارات',
            'status_label' => $record->fault_category ?: 'غير محدد',
            'status_badge' => 'bg-indigo-100 text-indigo-900',
            'fields' => [
                ['label' => 'الفرع', 'value' => $record->branch ?: '—'],
                ['label' => 'الموقع', 'value' => $record->site_location ?: '—'],
                ['label' => 'الكود', 'value' => $record->equipment_code ?: '—'],
                ['label' => 'نوع المعدة', 'value' => EquipmentRepair::inferVehicleType($record->equipment_code)],
                ['label' => 'تاريخ البلاغ', 'value' => $record->reported_at?->format('Y-m-d H:i') ?? '—'],
                ['label' => 'تكلفة الإصلاح', 'value' => number_format((float) $record->repair_cost, 0).' ر.س'],
                ['label' => 'تصنيف العطل', 'value' => $record->fault_category ?: '—'],
                ['label' => 'تقرير الإصلاح', 'value' => $record->repair_report ?: '—', 'full' => true],
            ],
            'record' => [
                'id' => $record->id,
                'branch' => $record->branch ?? '',
                'site_location' => $record->site_location ?? '',
                'equipment_code' => $record->equipment_code ?? '',
                'reported_at' => $record->reported_at?->format('Y-m-d\TH:i') ?? '',
                'report_month' => $record->report_month ?? '2026-10',
                'repair_cost' => (string) $record->repair_cost,
                'fault_category' => $record->fault_category ?? '',
                'repair_report' => $record->repair_report ?? '',
            ],
            'can_view_audit_logs' => $includeAudit,
            'audit_logs' => $includeAudit ? $this->auditLogPresenter->forModel($record) : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters): StreamedResponse
    {
        $view = (string) ($filters['view'] ?? 'list');

        if ($view === 'top_equipment') {
            return $this->exportTopEquipmentExcel($filters);
        }

        if ($view === 'recurring_faults') {
            return $this->exportRecurringFaultsExcel($filters);
        }

        $headers = [
            'م',
            'الشهر',
            'الفرع',
            'الموقع',
            'الكود',
            'نوع المعدة',
            'تاريخ البلاغ',
            'تكلفة الإصلاح',
            'تصنيف العطل',
            'تقرير الإصلاح',
        ];

        $rows = [];
        $index = 1;
        foreach ($this->filteredQuery($filters)->cursor() as $record) {
            $rows[] = [
                $record->row_no ?? $index,
                EquipmentRepair::monthLabel($record->report_month),
                $record->branch ?? '',
                $record->site_location ?? '',
                $record->equipment_code ?? '',
                EquipmentRepair::inferVehicleType($record->equipment_code),
                $record->reported_at?->format('Y-m-d H:i') ?? '',
                (float) $record->repair_cost,
                $record->fault_category ?? '',
                $record->repair_report ?? '',
            ];
            $index++;
        }

        return $this->csvExportService->stream(
            filename: 'equipment-repairs-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentRepair::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'سجل إصلاح المعدات والسيارات',
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportTopEquipmentExcel(array $filters = []): StreamedResponse
    {
        $data = $this->topBrokenEquipmentAnalytics($filters);
        $headers = [
            'م',
            'الكود',
            'النوع',
            'الفرع',
            'عدد الأعطال',
            'تصنيف العطل الأبرز',
            'إجمالي التكلفة (ر.س)',
            'متوسط التكلفة (ر.س)',
            'أحدث بلاغ',
        ];

        $rows = [];
        $totalCost = 0.0;
        $totalCount = 0;
        foreach ($data['rows'] as $index => $row) {
            $rows[] = [
                $index + 1,
                $row['equipment_code'],
                $row['vehicle_type'],
                $row['branch'],
                (int) $row['repairs_count'],
                $row['top_category'],
                (float) $row['total_cost'],
                round((float) $row['avg_cost'], 2),
                $row['latest_reported_at'],
            ];
            $totalCost += (float) $row['total_cost'];
            $totalCount += (int) $row['repairs_count'];
        }

        $rows[] = ['', 'الإجمالي العام', '', '', $totalCount, '', $totalCost, '', ''];

        return $this->csvExportService->stream(
            filename: 'top-broken-equipment-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentRepair::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'المعدات والسيارات الأكثر عطلاً',
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportRecurringFaultsExcel(array $filters = []): StreamedResponse
    {
        $data = $this->recurringFaultsAnalytics($filters);
        $headers = [
            'م',
            'تصنيف العطل المتكرر',
            'عدد البلاغات',
            'النسبة من الإجمالي %',
            'عدد المعدات المتأثرة',
            'إجمالي التكلفة (ر.س)',
            'متوسط التكلفة (ر.س)',
            'أبرز الفروع',
        ];

        $rows = [];
        foreach ($data['categories'] as $index => $cat) {
            $rows[] = [
                $index + 1,
                $cat['category'],
                (int) $cat['count'],
                $cat['count_pct'].'%',
                (int) $cat['unique_units'],
                (float) $cat['total_cost'],
                round((float) $cat['avg_cost'], 2),
                implode('، ', $cat['top_branches']),
            ];
        }

        $rows[] = ['', 'الإجمالي العام', (int) $data['total_repairs'], '100%', '', (float) $data['total_cost'], '', ''];

        return $this->csvExportService->stream(
            filename: 'recurring-faults-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentRepair::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'تحليل الأعطال المتكررة',
        );
    }
}
