<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EquipmentDistribution;
use App\Models\EquipmentRepair;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentRepairService
{
    public const string ADMIN_CATEGORY = 'إجراءات نقل / بيع / إدخال';

    /** @var list<string> */
    private const HEAVY_FAULT_KEYWORDS = [
        'عمرة', 'عمره', 'توضيب', 'توظيب', 'اوفرهول',
        'تغيير ماكينة', 'تغيير مكينة', 'تغيير محرك', 'تركيب الماكينة',
        'رأس ماكينة', 'راس ماكينة', 'رأس مكينة', 'راس مكينة', 'رأس ماكينه', 'راس ماكينه',
        'جير', 'قير', 'جيربوكس',
        'دفرنس', 'فاينل درايف', 'فخذة', 'فخذه',
        'طرمبة الديزل', 'عمرة طلمبة', 'كمبيوتر ماكينة',
        'جاسكت راس', 'ترس الحذافة',
    ];

    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    /**
     * Normalized equipment_code => equipment_type lookup from توزيعة المعدات.
     *
     * @return array<string, string>
     */
    private function distributionTypeMap(): array
    {
        $map = [];
        $rows = EquipmentDistribution::query()
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->whereNotNull('equipment_type')
            ->where('equipment_type', '!=', '')
            ->get(['equipment_code', 'equipment_type']);

        foreach ($rows as $row) {
            $norm = self::normalizeCode($row->equipment_code);
            if ($norm !== '') {
                $map[$norm] = trim((string) $row->equipment_type);
            }
        }

        return $map;
    }

    private static function normalizeCode(?string $code): string
    {
        if ($code === null) {
            return '';
        }

        return strtoupper(preg_replace('/[\s\-_]+/u', '', trim($code)) ?? '');
    }

    /**
     * @param  array<string, string>  $distTypes
     */
    private static function resolveVehicleType(string $code, array $distTypes): string
    {
        $norm = self::normalizeCode($code);
        if ($norm !== '' && isset($distTypes[$norm]) && $distTypes[$norm] !== '') {
            return $distTypes[$norm];
        }

        return EquipmentRepair::inferVehicleType($code);
    }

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
            ->orderBy('report_month', 'asc')
            ->orderByRaw('CASE WHEN row_no IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('row_no', 'asc')
            ->orderBy('reported_at', 'asc')
            ->orderBy('id', 'asc');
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
            ->orderBy('report_month')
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
                ->sort(static fn (EquipmentRepair $a, EquipmentRepair $b): int => ($a->reported_at?->timestamp ?? PHP_INT_MAX) <=> ($b->reported_at?->timestamp ?? PHP_INT_MAX)
                    ?: strcmp((string) $a->report_month, (string) $b->report_month)
                    ?: $a->id <=> $b->id)
                ->map(static fn (EquipmentRepair $r): array => [
                    'date' => $r->reported_at?->format('Y-m-d') ?? '—',
                    'report_month' => $r->report_month,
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
     * Group recurring fault categories and repeated fault patterns across all present months in chronological order.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     months: list<string>,
     *     categories: list<array<string, mixed>>,
     *     repeated_equipment_months: list<array<string, mixed>>,
     *     repeated_equipment_categories: list<array<string, mixed>>,
     *     total_repairs: int,
     *     total_cost: float
     * }
     */
    public function recurringFaultsAnalytics(array $filters = []): array
    {
        $records = $this->filteredQuery($filters)->get();
        $totalRepairs = $records->count();
        $totalCost = (float) $records->sum('repair_cost');
        $months = $records->pluck('report_month')
            ->filter(static fn (?string $m): bool => trim((string) $m) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $buildMonthCounts = static function (Collection $items) use ($months): array {
            $counts = [];
            foreach ($months as $month) {
                $counts[$month] = $items->where('report_month', $month)->count();
            }

            return $counts;
        };

        $categories = [];
        foreach ($records->groupBy(static fn (EquipmentRepair $r): string => $r->fault_category ?: 'غير محدد') as $category => $items) {
            /** @var Collection<int, EquipmentRepair> $items */
            $count = $items->count();
            $monthCounts = $buildMonthCounts($items);
            $octCount = $monthCounts['2026-10'] ?? 0;
            $novCount = $monthCounts['2026-11'] ?? 0;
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
                'month_counts' => $monthCounts,
                'oct_count' => $octCount,
                'nov_count' => $novCount,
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

        $actual = $records->where('fault_category', '!=', self::ADMIN_CATEGORY)
            ->filter(static fn (EquipmentRepair $r): bool => trim((string) $r->equipment_code) !== '');

        // Per-equipment monthly repair comparison across all months in chronological order
        $repeatedEquipmentMonths = [];
        $distTypes = $this->distributionTypeMap();

        foreach ($actual->groupBy(static fn (EquipmentRepair $r): string => strtoupper(trim((string) $r->equipment_code))) as $eqCode => $items) {
            /** @var Collection<int, EquipmentRepair> $items */
            if ($items->count() < 2) {
                continue;
            }

            $monthCounts = $buildMonthCounts($items);
            $branches = $items->pluck('branch')->filter()->unique()->values()->all();
            $workshops = $items->pluck('site_location')->filter()->unique()->values()->all();
            $faultCounts = $items->pluck('fault_category')
                ->filter()
                ->countBy()
                ->sortDesc()
                ->map(static fn (int $cnt, string $cat): string => "{$cat} ({$cnt}×)")
                ->values()
                ->all();

            $repeatedEquipmentMonths[] = [
                'equipment_code' => $eqCode,
                'vehicle_type' => self::resolveVehicleType($eqCode, $distTypes),
                'branch' => implode(' / ', $branches) ?: '—',
                'workshop' => implode(' / ', $workshops) ?: '—',
                'month_counts' => $monthCounts,
                'oct_count' => $monthCounts['2026-10'] ?? 0,
                'nov_count' => $monthCounts['2026-11'] ?? 0,
                'total_count' => $items->count(),
                'top_faults' => implode(' • ', array_slice($faultCounts, 0, 3)),
            ];
        }

        usort($repeatedEquipmentMonths, static fn (array $a, array $b): int => $b['total_count'] <=> $a['total_count']
            ?: $b['nov_count'] <=> $a['nov_count']
            ?: $b['oct_count'] <=> $a['oct_count']
            ?: strcmp($a['equipment_code'], $b['equipment_code']));

        // Also surface specific equipment units that experienced the SAME fault category >= 2 times
        $repeatedSameFault = [];
        foreach ($actual->groupBy(static fn (EquipmentRepair $r): string => strtoupper(trim((string) $r->equipment_code)).'||'.($r->fault_category ?: 'غير محدد')) as $compositeKey => $items) {
            if ($items->count() < 2) {
                continue;
            }
            [$eqCode, $faultCat] = explode('||', $compositeKey, 2);
            $monthCounts = $buildMonthCounts($items);
            $branches = $items->pluck('branch')->filter()->unique()->values()->all();
            $workshops = $items->pluck('site_location')->filter()->unique()->values()->all();
            $details = $items->sortBy('report_month')->sortBy('reported_at')
                ->map(static fn (EquipmentRepair $r): string => sprintf('[%s] %s', $r->reported_at?->format('Y-m-d') ?? EquipmentRepair::monthLabel($r->report_month), $r->repair_report ?: '—'))
                ->implode(' • ');

            $repeatedSameFault[] = [
                'equipment_code' => $eqCode,
                'vehicle_type' => EquipmentRepair::inferVehicleType($eqCode),
                'branch' => implode(' / ', $branches) ?: '—',
                'workshop' => implode(' / ', $workshops) ?: '—',
                'fault_category' => $faultCat,
                'month_counts' => $monthCounts,
                'oct_count' => $monthCounts['2026-10'] ?? 0,
                'nov_count' => $monthCounts['2026-11'] ?? 0,
                'occurrences' => $items->count(),
                'total_cost' => (float) $items->sum('repair_cost'),
                'details' => $details,
            ];
        }

        usort($repeatedSameFault, static fn (array $a, array $b): int => $b['occurrences'] <=> $a['occurrences'] ?: $b['nov_count'] <=> $a['nov_count']);

        return [
            'months' => $months,
            'categories' => $categories,
            'repeated_equipment_months' => $repeatedEquipmentMonths,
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
                'count_pct' => $totalCount > 0 ? round(($cnt / $totalCount) * 100, 1) : 0.0,
                'unique_units' => $items->pluck('equipment_code')->map(static fn (?string $c): string => strtoupper(trim((string) $c)))->filter()->unique()->count(),
                'total_cost' => $cost,
                'cost_pct' => $totalCost > 0 ? round(($cost / $totalCost) * 100, 1) : 0.0,
                'avg_cost' => $cnt > 0 ? $cost / $cnt : 0.0,
                'top_fault' => $topCat,
            ];
        }
        usort($byBranch, static fn (array $a, array $b): int => $b['count'] <=> $a['count'] ?: strcmp($a['branch'], $b['branch']));

        // 2. Vehicle/Equipment Type breakdown (derived from equipment_code prefix)
        $byVehicleType = [];
        $actualTotal = $actualRecords->count();
        foreach ($actualRecords->groupBy(static fn (EquipmentRepair $r): string => EquipmentRepair::inferVehicleType($r->equipment_code)) as $vType => $items) {
            $cnt = $items->count();
            $cost = (float) $items->sum('repair_cost');
            $topCat = $items->pluck('fault_category')->countBy()->sortDesc()->keys()->first() ?? '—';

            $byVehicleType[] = [
                'vehicle_type' => $vType,
                'count' => $cnt,
                'count_pct' => $actualTotal > 0 ? round(($cnt / $actualTotal) * 100, 1) : 0.0,
                'unique_units' => $items->pluck('equipment_code')->map(static fn (?string $c): string => strtoupper(trim((string) $c)))->filter()->unique()->count(),
                'total_cost' => $cost,
                'cost_pct' => $totalCost > 0 ? round(($cost / $totalCost) * 100, 1) : 0.0,
                'avg_cost' => $cnt > 0 ? $cost / $cnt : 0.0,
                'top_fault' => $topCat,
            ];
        }
        usort($byVehicleType, static fn (array $a, array $b): int => $b['count'] <=> $a['count'] ?: strcmp($a['vehicle_type'], $b['vehicle_type']));

        // 3. Top expensive individual repairs (kept empty when cost tracking is omitted)
        $expensiveRepairs = [];

        $recurring = $this->recurringFaultsAnalytics($filters);
        $topEquipment = $this->topBrokenEquipmentAnalytics($filters);

        // 4. Data-driven Engineering Findings & Recommendations
        $findings = [];
        $topCat = $recurring['categories'][0] ?? null;
        if ($topCat !== null) {
            $findings[] = [
                'severity' => 'rose',
                'title' => sprintf('الأعطال الأكثر تكراراً: %s (%d بلاغ — %.1f%%)', $topCat['category'], $topCat['count'], $topCat['count_pct']),
                'detail' => sprintf('أثرت على %d معدة/سيارة بنسبة %.1f%% من إجمالي الأعطال. يوصى بمراجعة الصيانة الوقائية وفحص المسارات التشغيلية بالمشروع.', $topCat['unique_units'], $topCat['count_pct']),
            ];
        }

        $topBranch = $byBranch[0] ?? null;
        if ($topBranch !== null) {
            $findings[] = [
                'severity' => 'amber',
                'title' => sprintf('أعلى فرع تسجيلاً للبلاغات: %s (%d بلاغ — %.1f%%)', $topBranch['branch'], $topBranch['count'], $topBranch['count_pct']),
                'detail' => sprintf('سُجل في الفرع %d بلاغ إصلاح على %d معدة، وأبرز الأعطال فيه (%s).', $topBranch['count'], $topBranch['unique_units'], $topBranch['top_fault']),
            ];
        }

        $repeatedCount = (int) ($topEquipment['summary']['repeated_units'] ?? 0);
        if ($repeatedCount > 0) {
            $topUnit = $topEquipment['rows'][0];
            $findings[] = [
                'severity' => 'indigo',
                'title' => sprintf('مؤشر تكرار الأعطال: %d معدة/سيارة تكرر دخولها للورشة مرتين فأكثر', $repeatedCount),
                'detail' => sprintf('تتصدرها %s (%s) بعدد %d مرات (%s). يوصى بإدخال المعدات التي تكررت أعطالها 4+ مرات للفحص الهندسي الشامل.', $topUnit['equipment_code'], $topUnit['vehicle_type'], $topUnit['repairs_count'], $topUnit['top_category']),
            ];
        }

        if ($adminRecords->count() > 0) {
            $findings[] = [
                'severity' => 'slate',
                'title' => sprintf('سجلات غير صيانية / إدارية: %d إجراء بيع أو نقل أو إخراج مؤقت', $adminRecords->count()),
                'detail' => 'يظهر في الكشف سجلات معدات مباعة ("تم البيع / تشليح") وإدخالات بالخطأ وأوامر نقل بين الورش؛ يوصى بفصل قيود الأصول المباعة عن كشوف الصيانة الشهرية مستقبلاً لرفع دقة المؤشر.',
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
                ['label' => 'تاريخ الإصلاح', 'value' => $record->reported_at?->format('Y-m-d H:i') ?? '—'],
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

        if ($view === 'heavy_faults') {
            return $this->exportHeavyFaultsExcel($filters);
        }

        $headers = [
            'م',
            'الشهر',
            'الفرع',
            'الموقع',
            'الكود',
            'نوع المعدة',
            'تاريخ الإصلاح',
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
            'أحدث بلاغ',
            'ملخص الأعطال المسجلة (التاريخ والعطل)',
        ];

        $rows = [];
        $totalCount = 0;
        foreach ($data['rows'] as $index => $row) {
            $summaryLines = array_map(
                static fn (array $rep): string => sprintf('[%s] %s', $rep['date'], $rep['report']),
                $row['recent_reports'],
            );

            $rows[] = [
                $index + 1,
                $row['equipment_code'],
                $row['vehicle_type'],
                $row['branch'],
                (int) $row['repairs_count'],
                $row['top_category'],
                $row['latest_reported_at'],
                implode(' | ', $summaryLines),
            ];
            $totalCount += (int) $row['repairs_count'];
        }

        $rows[] = ['', 'الإجمالي العام', '', '', $totalCount, '', '', ''];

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
        $months = $data['months'];
        $section = (string) ($filters['section'] ?? 'categories');

        if ($section === 'equipment') {
            $headers = array_merge(
                ['م', 'كود المعدة', 'النوع', 'الورشة / الموقع', 'الفرع'],
                array_map(static fn (string $m): string => EquipmentRepair::shortMonthLabel($m), $months),
                ['الإجمالي', 'أبرز الأعطال المتكررة'],
            );

            $rows = [];
            $monthTotals = array_fill_keys($months, 0);
            $totalSum = 0;
            foreach ($data['repeated_equipment_months'] as $index => $item) {
                $row = [
                    $index + 1,
                    $item['equipment_code'],
                    $item['vehicle_type'],
                    $item['workshop'],
                    $item['branch'],
                ];
                foreach ($months as $month) {
                    $cnt = (int) ($item['month_counts'][$month] ?? 0);
                    $row[] = $cnt;
                    $monthTotals[$month] += $cnt;
                }
                $row[] = (int) $item['total_count'];
                $row[] = $item['top_faults'];
                $rows[] = $row;
                $totalSum += (int) $item['total_count'];
            }

            $footer = ['', 'الإجمالي العام', '', '', ''];
            foreach ($months as $month) {
                $footer[] = $monthTotals[$month];
            }
            $footer[] = $totalSum;
            $footer[] = '';
            $rows[] = $footer;

            return $this->csvExportService->stream(
                filename: 'recurring-equipment-months-'.now()->format('Y-m-d').'.xlsx',
                auditableClass: EquipmentRepair::class,
                headers: $headers,
                rows: $rows,
                filters: $filters,
                sheetTitle: 'تكرار إصلاح المعدات حسب الشهور',
            );
        }

        $headers = array_merge(
            ['م', 'تصنيف العطل المتكرر', 'عدد البلاغات'],
            array_map(static fn (string $m): string => EquipmentRepair::shortMonthLabel($m), $months),
            ['النسبة من الإجمالي %', 'عدد المعدات المتأثرة', 'أبرز الفروع'],
        );

        $rows = [];
        $monthTotals = array_fill_keys($months, 0);
        foreach ($data['categories'] as $index => $cat) {
            $row = [
                $index + 1,
                $cat['category'],
                (int) $cat['count'],
            ];
            foreach ($months as $month) {
                $cnt = (int) ($cat['month_counts'][$month] ?? 0);
                $row[] = $cnt;
                $monthTotals[$month] += $cnt;
            }
            $row[] = $cat['count_pct'].'%';
            $row[] = (int) $cat['unique_units'];
            $row[] = implode('، ', $cat['top_branches']);
            $rows[] = $row;
        }

        $footer = ['', 'الإجمالي العام', (int) $data['total_repairs']];
        foreach ($months as $month) {
            $footer[] = $monthTotals[$month];
        }
        $footer[] = '100%';
        $footer[] = '';
        $footer[] = '';
        $rows[] = $footer;

        return $this->csvExportService->stream(
            filename: 'recurring-faults-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentRepair::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'تحليل الأعطال المتكررة',
        );
    }

    /**
     * Build heavy faults & overhaul records (engine/gearbox rebuilds), grouped by equipment
     * and sorted chronologically across all recorded months (earliest month to latest month).
     *
     * @param  array<string, mixed>  $filters
     * @return array{rows: list<array<string, mixed>>, summary: array<string, mixed>}
     */
    public function heavyFaultsAnalytics(array $filters = []): array
    {
        $records = $this->filteredQuery($filters)
            ->where(function (Builder $q): void {
                $q->where('fault_category', 'جير ونقل حركة');
                foreach (self::HEAVY_FAULT_KEYWORDS as $kw) {
                    $q->orWhere('repair_report', 'like', "%{$kw}%");
                }
            })
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->get();

        $months = $records->pluck('report_month')
            ->filter(static fn (?string $m): bool => trim((string) $m) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $monthSortKey = static fn (?string $month): string => preg_match('/^\d{4}-\d{2}$/', trim((string) $month)) === 1
            ? trim((string) $month)
            : '9999-99';

        $rows = [];
        foreach ($records->groupBy(static fn (EquipmentRepair $r): string => strtoupper(trim((string) $r->equipment_code))) as $code => $items) {
            /** @var Collection<int, EquipmentRepair> $items */
            $sortedItems = $items->sort(static fn (EquipmentRepair $a, EquipmentRepair $b): int => strcmp($monthSortKey($a->report_month), $monthSortKey($b->report_month))
                ?: ($a->reported_at?->timestamp ?? PHP_INT_MAX) <=> ($b->reported_at?->timestamp ?? PHP_INT_MAX)
                ?: $a->id <=> $b->id)->values();

            /** @var EquipmentRepair $first */
            $first = $sortedItems->first();
            $branches = $sortedItems->pluck('branch')->filter()->unique()->values()->all();
            $locations = $sortedItems->pluck('site_location')->filter()->unique()->values()->all();

            $monthCounts = [];
            foreach ($months as $month) {
                $monthCounts[$month] = $sortedItems->where('report_month', $month)->count();
            }

            $works = $sortedItems->map(static fn (EquipmentRepair $r): array => [
                'report_month' => (string) ($r->report_month ?: ''),
                'month_label' => EquipmentRepair::monthLabel($r->report_month),
                'date' => $r->reported_at?->format('Y-m-d') ?? '—',
                'category' => HeavyOverhaulService::classifyHeavyFault($r->repair_report),
                'report' => trim((string) ($r->repair_report ?? '')) ?: '—',
            ])->values()->all();

            $rows[] = [
                'equipment_code' => $code,
                'vehicle_type' => EquipmentRepair::inferVehicleType($code),
                'branch' => implode(' / ', $branches) ?: '—',
                'site_location' => implode(' / ', $locations) ?: '—',
                'month_counts' => $monthCounts,
                'oct_count' => $monthCounts['2026-10'] ?? 0,
                'nov_count' => $monthCounts['2026-11'] ?? 0,
                'total_count' => $sortedItems->count(),
                'first_month_key' => $monthSortKey($first->report_month),
                'first_timestamp' => $first->reported_at?->timestamp ?? PHP_INT_MAX,
                'works' => $works,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strcmp($a['first_month_key'], $b['first_month_key'])
            ?: $a['first_timestamp'] <=> $b['first_timestamp']
            ?: strcmp($a['equipment_code'], $b['equipment_code']));

        $summaryMonthCounts = [];
        foreach ($months as $month) {
            $summaryMonthCounts[$month] = $records->where('report_month', $month)->count();
        }

        return [
            'rows' => $rows,
            'summary' => [
                'units_count' => count($rows),
                'records_count' => $records->count(),
                'months' => $months,
                'month_counts' => $summaryMonthCounts,
                'oct_count' => $summaryMonthCounts['2026-10'] ?? 0,
                'nov_count' => $summaryMonthCounts['2026-11'] ?? 0,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportHeavyFaultsExcel(array $filters = []): StreamedResponse
    {
        $data = $this->heavyFaultsAnalytics($filters);
        $months = $data['summary']['months'] ?? [];
        $headers = array_merge(
            ['م', 'كود المعدة', 'النوع', 'الفرع', 'الموقع / الورشة'],
            array_map(static fn (string $m): string => EquipmentRepair::shortMonthLabel($m), $months),
            ['الإجمالي', 'ملخص الأعمال المسجلة (مرتبة زمنياً حسب الأشهر)'],
        );

        $rows = [];
        $monthTotals = array_fill_keys($months, 0);
        $totalSum = 0;
        foreach ($data['rows'] as $index => $row) {
            $summaryText = array_map(
                static fn (array $w): string => sprintf('[%s%s] %s', $w['month_label'], $w['date'] !== '—' ? ' • '.$w['date'] : '', $w['report']),
                $row['works'],
            );

            $excelRow = [
                $index + 1,
                $row['equipment_code'],
                $row['vehicle_type'],
                $row['branch'],
                $row['site_location'],
            ];
            foreach ($months as $month) {
                $cnt = (int) ($row['month_counts'][$month] ?? 0);
                $excelRow[] = $cnt;
                $monthTotals[$month] += $cnt;
            }
            $excelRow[] = (int) $row['total_count'];
            $excelRow[] = implode(' | ', $summaryText);
            $rows[] = $excelRow;
            $totalSum += (int) $row['total_count'];
        }

        $footer = ['', 'الإجمالي العام', '', '', ''];
        foreach ($months as $month) {
            $footer[] = $monthTotals[$month];
        }
        $footer[] = $totalSum;
        $footer[] = '';
        $rows[] = $footer;

        return $this->csvExportService->stream(
            filename: 'heavy-faults-overhauls-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentRepair::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'إصلاح الأعطال الثقيلة والعمرات',
        );
    }
}
