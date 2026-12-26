<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BreakdownCategory;
use App\Enums\BreakdownSeverity;
use App\Enums\DriverStoppageStatus;
use App\Enums\RepairStatus;
use App\Models\BreakdownDriverStoppage;
use App\Models\Driver;
use App\Models\EquipmentBreakdown;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentBreakdownService
{
    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<EquipmentBreakdown>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = EquipmentBreakdown::query()
            ->withCount([
                'driverStoppages as waiting_stoppages_count' => static fn (Builder $sub): Builder => $sub->where('status', DriverStoppageStatus::Waiting->value),
            ]);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('equipment_code', 'like', "%{$search}%")
                    ->orWhere('equipment_name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('workshop_name', 'like', "%{$search}%")
                    ->orWhere('fault_description', 'like', "%{$search}%")
                    ->orWhere('workshop_status', 'like', "%{$search}%")
                    ->orWhere('cost_note', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $workshopName = trim((string) ($filters['workshop_name'] ?? ''));
        if ($workshopName !== '') {
            $query->where('workshop_name', $workshopName);
        }

        $workshopStatus = trim((string) ($filters['workshop_status'] ?? ''));
        if ($workshopStatus !== '') {
            $query->where('workshop_status', $workshopStatus);
        }

        $equipmentName = trim((string) ($filters['equipment_name'] ?? ''));
        if ($equipmentName !== '') {
            $query->where('equipment_name', $equipmentName);
        }

        $equipmentType = trim((string) ($filters['equipment_type'] ?? ''));
        if ($equipmentType !== '') {
            $distTypeByCode = [];
            foreach (\App\Models\EquipmentDistribution::query()->get(['equipment_code', 'equipment_type']) as $distRow) {
                $normCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $distRow->equipment_code)) ?? '');
                $typeLabel = trim((string) ($distRow->equipment_type ?? ''));
                if ($normCode !== '' && $typeLabel !== '') {
                    $distTypeByCode[$normCode] = $typeLabel;
                }
            }

            $matchingIds = [];
            foreach (EquipmentBreakdown::query()->get(['id', 'equipment_code', 'equipment_name']) as $brkRow) {
                $normCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $brkRow->equipment_code)) ?? '');
                $canonicalType = $distTypeByCode[$normCode] ?? trim((string) ($brkRow->equipment_name ?? ''));
                if ($canonicalType === '') {
                    $canonicalType = 'غير محدد';
                }
                if ($canonicalType === $equipmentType) {
                    $matchingIds[] = $brkRow->id;
                }
            }

            $query->whereIn('id', $matchingIds !== [] ? $matchingIds : [0]);
        }

        $withoutDriver = (string) ($filters['without_driver'] ?? '');
        if ($withoutDriver === '1') {
            $driverCodes = [];
            foreach (Driver::query()->where('staff_category', Driver::CATEGORY_DRIVER)->get(['equipment_code']) as $drv) {
                $norm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $drv->equipment_code)) ?? '');
                if ($norm !== '') {
                    $driverCodes[$norm] = true;
                }
            }
            foreach (\App\Models\EquipmentDistribution::query()->get(['equipment_code', 'driver_name']) as $distRow) {
                $distDriver = trim((string) ($distRow->driver_name ?? ''));
                if ($distDriver !== '' && ! in_array($distDriver, ['-', '—', 'لا يوجد', 'بدون سائق', 'لايوجد'], true)) {
                    $norm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $distRow->equipment_code)) ?? '');
                    if ($norm !== '') {
                        $driverCodes[$norm] = true;
                    }
                }
            }

            $nonDrivenTypes = ['مولدات كهرباء', 'مولد كهرباء', 'مولدات', 'مولد'];
            $distTypeByCode = [];
            foreach (\App\Models\EquipmentDistribution::query()->get(['equipment_code', 'equipment_type']) as $distRow) {
                $norm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $distRow->equipment_code)) ?? '');
                $typeLabel = trim((string) ($distRow->equipment_type ?? ''));
                if ($norm !== '' && $typeLabel !== '') {
                    $distTypeByCode[$norm] = $typeLabel;
                }
            }

            $noDriverIds = [];
            foreach ((clone $query)->get(['id', 'equipment_code', 'equipment_name']) as $brkRow) {
                $norm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $brkRow->equipment_code)) ?? '');
                if ($norm === '' || ! isset($distTypeByCode[$norm])) {
                    continue;
                }
                $canonicalType = $distTypeByCode[$norm];
                if (in_array($canonicalType, $nonDrivenTypes, true)) {
                    continue;
                }
                if (! isset($driverCodes[$norm])) {
                    $noDriverIds[] = $brkRow->id;
                }
            }

            $query->whereIn('id', $noDriverIds !== [] ? $noDriverIds : [0]);
        }

        $brand = trim((string) ($filters['brand'] ?? ''));
        if ($brand !== '') {
            $query->where('brand', $brand);
        }

        $category = (string) ($filters['category'] ?? '');
        if ($category !== '' && BreakdownCategory::tryFrom($category) !== null) {
            $query->where('category', $category);
        }

        $severity = (string) ($filters['severity'] ?? '');
        if ($severity !== '' && BreakdownSeverity::tryFrom($severity) !== null) {
            $query->where('severity', $severity);
        }

        $repairStatus = (string) ($filters['repair_status'] ?? '');
        if ($repairStatus !== '' && RepairStatus::tryFrom($repairStatus) !== null) {
            $query->where('repair_status', $repairStatus);
        }

        $sparePartsDelay = (string) ($filters['spare_parts_delay'] ?? '');
        if ($sparePartsDelay === '1') {
            $query->where('spare_parts_delay', true);
        } elseif ($sparePartsDelay === '0') {
            $query->where('spare_parts_delay', false);
        }

        $focus = (string) ($filters['focus'] ?? '');
        if ($focus === 'critical') {
            $query->critical();
        } elseif ($focus === 'active') {
            $query->active();
        }

        $dateFrom = (string) ($filters['date_from'] ?? '');
        if ($dateFrom !== '') {
            $query->whereDate('breakdown_date', '>=', $dateFrom);
        }

        $dateTo = (string) ($filters['date_to'] ?? '');
        if ($dateTo !== '') {
            $query->whereDate('breakdown_date', '<=', $dateTo);
        }

        return $query
            ->orderByRaw("
                CASE
                    WHEN workshop_name IS NULL OR TRIM(workshop_name) = '' THEN 99
                    WHEN workshop_name LIKE '%نجران%' THEN 1
                    WHEN workshop_name LIKE '%المدين%' OR workshop_name LIKE '%مدين%' THEN 2
                    WHEN workshop_name LIKE '%الجنادري%' OR workshop_name LIKE '%جنادري%' OR workshop_name LIKE '%الرياض%' OR workshop_name LIKE '%الحائر%' THEN 3
                    WHEN workshop_name LIKE '%مكة%' OR workshop_name LIKE '%مكه%' THEN 4
                    WHEN workshop_name LIKE '%رفيد%' OR workshop_name LIKE '%أبها%' OR workshop_name LIKE '%ابها%' THEN 5
                    WHEN workshop_name LIKE '%ولي العهد%' OR workshop_name LIKE '%ولى العهد%' THEN 6
                    WHEN workshop_name LIKE '%جازان%' OR workshop_name LIKE '%جيزان%' THEN 7
                    WHEN workshop_name LIKE '%حائل%' OR workshop_name LIKE '%حايل%' THEN 8
                    WHEN workshop_name LIKE '%الجوف%' THEN 9
                    ELSE 50
                END ASC
            ")
            ->orderByRaw("REPLACE(REPLACE(REPLACE(TRIM(COALESCE(workshop_name, '')), 'ة', 'ه'), 'أ', 'ا'), 'إ', 'ا') ASC")
            ->orderByRaw('CASE WHEN breakdown_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('breakdown_date', 'asc')
            ->orderBy('id', 'asc');
    }

    public static function workshopSortPriority(?string $workshopName): int
    {
        $w = trim((string) $workshopName);
        if ($w === '') {
            return 99;
        }

        return match (true) {
            str_contains($w, 'نجران') => 1,
            str_contains($w, 'المدين') || str_contains($w, 'مدين') => 2,
            str_contains($w, 'الجنادري') || str_contains($w, 'جنادري') || str_contains($w, 'الرياض') || str_contains($w, 'الحائر') => 3,
            str_contains($w, 'مكة') || str_contains($w, 'مكه') => 4,
            str_contains($w, 'رفيد') || str_contains($w, 'أبها') || str_contains($w, 'ابها') => 5,
            str_contains($w, 'ولي العهد') || str_contains($w, 'ولى العهد') => 6,
            str_contains($w, 'جازان') || str_contains($w, 'جيزان') => 7,
            str_contains($w, 'حائل') || str_contains($w, 'حايل') => 8,
            str_contains($w, 'الجوف') => 9,
            default => 50,
        };
    }

    public static function normalizeWorkshopGroupKey(?string $workshopName): string
    {
        $w = trim((string) $workshopName);

        return str_replace(['ة', 'أ', 'إ', 'آ'], ['ه', 'ا', 'ا', 'ا'], $w);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, EquipmentBreakdown>
     */
    public function paginate(array $filters, int $perPage = 120): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @return list<string>
     */
    public function workshops(): array
    {
        return EquipmentBreakdown::query()
            ->whereNotNull('workshop_name')
            ->where('workshop_name', '!=', '')
            ->distinct()
            ->orderBy('workshop_name')
            ->pluck('workshop_name')
            ->all();
    }

    /**
     * @return list<string>
     */
    public function workshopStatuses(): array
    {
        return EquipmentBreakdown::query()
            ->whereNotNull('workshop_status')
            ->where('workshop_status', '!=', '')
            ->distinct()
            ->orderBy('workshop_status')
            ->pluck('workshop_status')
            ->all();
    }

    /**
     * @return list<string>
     */
    public function equipmentNames(): array
    {
        return EquipmentBreakdown::query()
            ->whereNotNull('equipment_name')
            ->where('equipment_name', '!=', '')
            ->distinct()
            ->orderBy('equipment_name')
            ->pluck('equipment_name')
            ->all();
    }

    /**
     * @return list<string>
     */
    public function brands(): array
    {
        return EquipmentBreakdown::query()
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand')
            ->all();
    }

    /**
     * Build a pivot matrix (Row Dimension x Workshops) with cell counts, row totals, and workshop totals.
     *
     * @param  'brand'|'equipment_name'|'workshop_status'  $rowColumn
     * @return array{
     *     workshops: list<string>,
     *     rows: list<array{label: string, raw_value: string, counts: array<string, int>, total: int, percentage: float}>,
     *     column_totals: array<string, int>,
     *     grand_total: int
     * }
     */
    public function buildWorkshopMatrix(string $rowColumn): array
    {
        $workshops = $this->workshops();
        $records = EquipmentBreakdown::query()
            ->selectRaw("{$rowColumn} as row_key, workshop_name, COUNT(*) as aggregate_count")
            ->groupBy($rowColumn, 'workshop_name')
            ->get();

        $grouped = [];
        $columnTotals = array_fill_keys($workshops, 0);
        $grandTotal = 0;

        foreach ($records as $item) {
            $rawValue = trim((string) ($item->row_key ?? ''));
            $label = $rawValue !== '' ? $rawValue : 'غير محدد';
            $workshop = trim((string) ($item->workshop_name ?? ''));
            $count = (int) $item->aggregate_count;

            if ($workshop !== '' && ! in_array($workshop, $workshops, true)) {
                $workshops[] = $workshop;
                $columnTotals[$workshop] = 0;
            }

            if (! isset($grouped[$label])) {
                $grouped[$label] = [
                    'label' => $label,
                    'raw_value' => $rawValue,
                    'counts' => [],
                    'total' => 0,
                ];
            }

            if ($workshop !== '') {
                $grouped[$label]['counts'][$workshop] = ($grouped[$label]['counts'][$workshop] ?? 0) + $count;
                $columnTotals[$workshop] = ($columnTotals[$workshop] ?? 0) + $count;
            }

            $grouped[$label]['total'] += $count;
            $grandTotal += $count;
        }

        $rows = array_values($grouped);
        usort($rows, static fn (array $a, array $b): int => $b['total'] <=> $a['total'] ?: strcmp($a['label'], $b['label']));

        foreach ($rows as &$row) {
            $row['percentage'] = $grandTotal > 0 ? round(($row['total'] / $grandTotal) * 100, 1) : 0.0;
        }
        unset($row);

        return [
            'workshops' => $workshops,
            'rows' => $rows,
            'column_totals' => $columnTotals,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * @return array{total: int, critical: int, spare_parts_delay: int, repaired: int}
     */
    public function kpis(): array
    {
        return [
            'total' => EquipmentBreakdown::query()->count(),
            'critical' => EquipmentBreakdown::query()->critical()->count(),
            'spare_parts_delay' => EquipmentBreakdown::query()->waitingParts()->count(),
            'repaired' => EquipmentBreakdown::query()->where('repair_status', RepairStatus::Repaired->value)->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): EquipmentBreakdown
    {
        return EquipmentBreakdown::query()->create($data);
    }

    /**
     * Update breakdown and optionally cascade-update any linked waiting idle drivers upon repair.
     *
     * @param  array<string, mixed>  $data
     * @return array{breakdown: EquipmentBreakdown, resolved_stoppages_count: int}
     */
    public function update(
        EquipmentBreakdown $breakdown,
        array $data,
        bool $resolveLinkedStoppages = false,
        DriverStoppageStatus $linkedStatus = DriverStoppageStatus::Resolved,
    ): array {
        return DB::transaction(function () use ($breakdown, $data, $resolveLinkedStoppages, $linkedStatus): array {
            $breakdown->update($data);
            $breakdown->refresh();

            $resolvedCount = 0;

            if ($breakdown->repair_status === RepairStatus::Repaired && $resolveLinkedStoppages) {
                $waitingStoppages = $breakdown->driverStoppages()
                    ->where('status', DriverStoppageStatus::Waiting->value)
                    ->get();

                foreach ($waitingStoppages as $stoppage) {
                    $stoppage->update(['status' => $linkedStatus]);
                    $resolvedCount++;
                }
            }

            return [
                'breakdown' => $breakdown,
                'resolved_stoppages_count' => $resolvedCount,
            ];
        });
    }

    public function delete(EquipmentBreakdown $breakdown): void
    {
        $breakdown->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters): StreamedResponse
    {
        $records = $this->filteredQuery($filters)->get();

        $headers = [
            'م',
            'المعدة',
            'النوع',
            'الكود',
            'الورشة',
            'تاريخ التوقف',
            'أيام التوقف',
            'حجم العطل',
            'العطل',
            'الموقف',
            'المبلغ',
            'تاريخ الإصلاح',
            'ملاحظات الموقف',
        ];

        $rows = $records->values()->map(static function (EquipmentBreakdown $item, int $index): array {
            $sizeLabel = match ($item->severity) {
                BreakdownSeverity::Critical => 'ثقيل',
                BreakdownSeverity::Medium => 'متوسط',
                BreakdownSeverity::Minor => 'خفيف',
                default => '—',
            };

            $amountDisplay = $item->cost_note
                ?: ((float) $item->estimated_cost > 0 ? (float) $item->estimated_cost : '');

            return [
                $index + 1,
                $item->equipment_name,
                $item->brand,
                $item->equipment_code,
                $item->workshop_name,
                $item->breakdown_date?->format('Y-m-d'),
                $item->downtime_days,
                $sizeLabel,
                $item->fault_description,
                $item->workshop_status ?: $item->repair_status?->label(),
                $amountDisplay,
                $item->expected_repair_date_display !== '—' ? $item->expected_repair_date_display : ($item->expected_repair_date instanceof \DateTimeInterface ? $item->expected_repair_date->format('Y-m-d') : (string) ($item->expected_repair_date ?? '')),
                $item->notes,
            ];
        });

        return $this->csvExportService->stream(
            filename: 'equipment-breakdowns-'.now()->format('Y-m-d').'.csv',
            auditableClass: EquipmentBreakdown::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
        );
    }

    /**
     * Export the status/equipment pivot matrix across workshops as a styled RTL Excel (.xlsx) report.
     *
     * @param  'workshop_status'|'equipment_name'  $dimension
     */
    public function exportMatrix(string $dimension = 'workshop_status'): StreamedResponse
    {
        $rowColumn = $dimension === 'equipment_name' ? 'equipment_name' : 'workshop_status';
        $matrix = $this->buildWorkshopMatrix($rowColumn);
        $isStatus = $rowColumn === 'workshop_status';

        $headers = [
            'م',
            $isStatus ? 'الموقف' : 'نوع المعدة',
            ...$matrix['workshops'],
            $isStatus ? 'عدد المعدات' : 'الإجمالي',
            'النسبة من الإجمالي',
        ];

        $rows = [];
        foreach ($matrix['rows'] as $index => $row) {
            $line = [
                $index + 1,
                $row['label'],
            ];
            foreach ($matrix['workshops'] as $workshop) {
                $count = (int) ($row['counts'][$workshop] ?? 0);
                $line[] = $count > 0 ? $count : '';
            }
            $line[] = (int) $row['total'];
            $line[] = number_format((float) $row['percentage'], 1).'%';
            $rows[] = $line;
        }

        $totalLine = ['', 'الإجمالي'];
        foreach ($matrix['workshops'] as $workshop) {
            $colTotal = (int) ($matrix['column_totals'][$workshop] ?? 0);
            $totalLine[] = $colTotal > 0 ? $colTotal : '';
        }
        $totalLine[] = (int) $matrix['grand_total'];
        $totalLine[] = '100%';
        $rows[] = $totalLine;

        $filename = ($isStatus ? 'equipment-breakdowns-by-status-' : 'equipment-breakdowns-by-type-').now()->format('Y-m-d').'.xlsx';
        $title = $isStatus ? 'توزيع المعدات المتعطلة حسب الموقف والورش' : 'توزيع المعدات المتعطلة حسب نوع المعدة والورش';

        return $this->csvExportService->stream(
            filename: $filename,
            auditableClass: EquipmentBreakdown::class,
            headers: $headers,
            rows: $rows,
            filters: ['matrix' => $rowColumn],
            sheetTitle: $title,
        );
    }

    /**
     * Build joined rows of stopped/broken equipment that have an assigned or stopped driver.
     *
     * @return list<array<string, mixed>>
     */
    public function buildDriverLinkedBreakdowns(): array
    {
        $breakdowns = EquipmentBreakdown::query()
            ->active()
            ->orderByRaw('CASE WHEN breakdown_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('breakdown_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($breakdowns->isEmpty()) {
            return [];
        }

        $driversByCode = Driver::query()
            ->where('staff_category', Driver::CATEGORY_DRIVER)
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->get()
            ->groupBy(static fn (Driver $driver): string => strtoupper(trim((string) $driver->equipment_code)));

        $waitingStoppages = BreakdownDriverStoppage::query()
            ->where('status', DriverStoppageStatus::Waiting->value)
            ->get();

        $stoppagesByBreakdownId = $waitingStoppages
            ->whereNotNull('breakdown_id')
            ->groupBy('breakdown_id');

        $stoppagesByCode = $waitingStoppages
            ->filter(static fn (BreakdownDriverStoppage $stoppage): bool => trim((string) $stoppage->equipment_code) !== '')
            ->groupBy(static fn (BreakdownDriverStoppage $stoppage): string => strtoupper(trim((string) $stoppage->equipment_code)));

        $rows = [];

        foreach ($breakdowns as $breakdown) {
            $code = trim((string) ($breakdown->equipment_code ?? ''));
            $codeKey = strtoupper($code);

            /** @var array<string, array{driver_name: string, employee_id: string, branch: string, fault: string, start_date: ?Carbon, stoppage_workshop_status: string, has_stoppage: bool, has_driver: bool}> $candidates */
            $candidates = [];

            $registerCandidate = static function (
                string $driverName,
                string $employeeId,
                string $branch,
                string $fault,
                ?Carbon $startDate,
                string $stoppageWorkshopStatus,
                bool $isStoppage,
            ) use (&$candidates): void {
                $cleanName = trim($driverName);
                $cleanEmp = trim($employeeId);
                if ($cleanName === '' && $cleanEmp === '') {
                    return;
                }

                $key = $cleanEmp !== ''
                    ? 'emp:'.mb_strtolower($cleanEmp)
                    : 'name:'.mb_strtolower($cleanName);

                if (! isset($candidates[$key])) {
                    $candidates[$key] = [
                        'driver_name' => $cleanName,
                        'employee_id' => $cleanEmp,
                        'branch' => trim($branch),
                        'fault' => trim($fault),
                        'start_date' => $startDate,
                        'stoppage_workshop_status' => trim($stoppageWorkshopStatus),
                        'has_stoppage' => $isStoppage,
                        'has_driver' => ! $isStoppage,
                    ];

                    return;
                }

                if ($candidates[$key]['driver_name'] === '' && $cleanName !== '') {
                    $candidates[$key]['driver_name'] = $cleanName;
                }
                if ($candidates[$key]['employee_id'] === '' && $cleanEmp !== '') {
                    $candidates[$key]['employee_id'] = $cleanEmp;
                }
                if ($candidates[$key]['branch'] === '' && trim($branch) !== '') {
                    $candidates[$key]['branch'] = trim($branch);
                }
                if ($candidates[$key]['fault'] === '' && trim($fault) !== '') {
                    $candidates[$key]['fault'] = trim($fault);
                }
                if ($candidates[$key]['start_date'] === null && $startDate !== null) {
                    $candidates[$key]['start_date'] = $startDate;
                }
                if ($candidates[$key]['stoppage_workshop_status'] === '' && trim($stoppageWorkshopStatus) !== '') {
                    $candidates[$key]['stoppage_workshop_status'] = trim($stoppageWorkshopStatus);
                }
                $candidates[$key]['has_stoppage'] = $candidates[$key]['has_stoppage'] || $isStoppage;
                $candidates[$key]['has_driver'] = $candidates[$key]['has_driver'] || ! $isStoppage;
            };

            if ($codeKey !== '') {
                foreach ($driversByCode->get($codeKey, collect()) as $driver) {
                    $registerCandidate(
                        driverName: (string) ($driver->driver_name ?? ''),
                        employeeId: (string) ($driver->employee_id ?? ''),
                        branch: (string) ($driver->branch ?? ''),
                        fault: '',
                        startDate: null,
                        stoppageWorkshopStatus: '',
                        isStoppage: false,
                    );
                }
            }

            $matchedStoppages = collect()
                ->merge($stoppagesByBreakdownId->get($breakdown->id, collect()))
                ->merge($codeKey !== '' ? $stoppagesByCode->get($codeKey, collect()) : collect())
                ->unique('id');

            foreach ($matchedStoppages as $stoppage) {
                $registerCandidate(
                    driverName: (string) ($stoppage->driver_name ?? ''),
                    employeeId: (string) ($stoppage->employee_id ?? ''),
                    branch: (string) ($stoppage->branch ?? ''),
                    fault: (string) ($stoppage->fault_diagnosis ?? ''),
                    startDate: $stoppage->stoppage_start_date,
                    stoppageWorkshopStatus: (string) ($stoppage->workshop_status ?? ''),
                    isStoppage: true,
                );
            }

            foreach ($candidates as $candidate) {
                $stopDate = $breakdown->breakdown_date ?? $candidate['start_date'];
                $downtimeDays = $stopDate !== null
                    ? max(0, (int) $stopDate->startOfDay()->diffInDays(today(), false))
                    : 0;
                $workshopResponse = trim((string) ($breakdown->workshop_status ?: $candidate['stoppage_workshop_status']));
                if ($workshopResponse === '') {
                    $workshopResponse = $breakdown->repair_status?->label() ?? '—';
                }

                $faultText = trim((string) ($breakdown->fault_description ?: $candidate['fault']));

                $rows[] = [
                    'breakdown_id' => $breakdown->id,
                    'equipment_code' => $code !== '' ? $code : '—',
                    'equipment_name' => trim((string) ($breakdown->equipment_name ?? '')) ?: '—',
                    'brand' => trim((string) ($breakdown->brand ?? '')),
                    'branch' => $candidate['branch'] !== '' ? $candidate['branch'] : '—',
                    'workshop_name' => trim((string) ($breakdown->workshop_name ?? '')) ?: '—',
                    'driver_name' => $candidate['driver_name'] !== '' ? $candidate['driver_name'] : '—',
                    'employee_id' => $candidate['employee_id'] !== '' ? $candidate['employee_id'] : '—',
                    'fault_description' => $faultText !== '' ? $faultText : '—',
                    'breakdown_date' => $stopDate?->format('Y-m-d') ?? '',
                    'breakdown_date_display' => $stopDate?->format('d/m/Y') ?? '—',
                    'downtime_days' => $downtimeDays,
                    'workshop_status' => $workshopResponse,
                    'status_badge' => EquipmentBreakdown::workshopStatusBadgeClasses($workshopResponse, $breakdown->repair_status),
                    'spare_parts_delay' => (bool) $breakdown->spare_parts_delay,
                    'notes' => trim((string) ($breakdown->notes ?? '')),
                    'has_stoppage' => $candidate['has_stoppage'],
                    'has_driver' => $candidate['has_driver'],
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => $b['downtime_days'] <=> $a['downtime_days']
            ?: strcmp((string) $a['equipment_code'], (string) $b['equipment_code']));

        return $rows;
    }

    /**
     * Export the driver-linked stopped equipment report as an Excel (.xlsx) workbook.
     */
    public function exportDriverLinkedCsv(): StreamedResponse
    {
        $records = $this->buildDriverLinkedBreakdowns();

        $headers = [
            'م',
            'كود المعدة',
            'نوع المعدة',
            'الفرع',
            'اسم السائق',
            'الرقم الوظيفي',
            'العطل',
            'تاريخ التوقف',
            'أيام التوقف',
            'الورشة',
            'رد موقف الورش',
        ];

        $rows = [];
        foreach ($records as $index => $item) {
            $rows[] = [
                $index + 1,
                $item['equipment_code'],
                $item['equipment_name'],
                $item['branch'],
                $item['driver_name'],
                $item['employee_id'],
                $item['fault_description'],
                $item['breakdown_date_display'],
                $item['downtime_days'],
                $item['workshop_name'],
                $item['workshop_status'],
            ];
        }

        return $this->csvExportService->stream(
            filename: 'equipment-breakdowns-with-drivers-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentBreakdown::class,
            headers: $headers,
            rows: $rows,
            filters: ['view_mode' => 'with_drivers'],
            sheetTitle: 'المعدات المتوقفة المرتبطة بالسائقين',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(EquipmentBreakdown $breakdown, bool $canViewAuditLogs): array
    {
        $waitingStoppages = $breakdown->driverStoppages()
            ->where('status', DriverStoppageStatus::Waiting->value)
            ->get(['id', 'driver_name', 'employee_id', 'stoppage_start_date', 'status']);

        $linkedDrivers = $waitingStoppages->map(static fn (BreakdownDriverStoppage $stoppage): array => [
            'id' => $stoppage->id,
            'driver_name' => $stoppage->driver_name ?: '—',
            'employee_id' => $stoppage->employee_id ?: '—',
            'idle_days' => $stoppage->idle_days,
        ])->values()->all();

        $sizeLabel = match ($breakdown->severity) {
            BreakdownSeverity::Critical => 'ثقيل (حرج)',
            BreakdownSeverity::Medium => 'متوسط',
            BreakdownSeverity::Minor => 'خفيف',
            default => '—',
        };

        $amountValue = $breakdown->cost_note
            ?: ((float) $breakdown->estimated_cost > 0 ? number_format((float) $breakdown->estimated_cost, 0).' ر.س' : '—');

        return [
            'id' => $breakdown->id,
            'title' => sprintf('%s — %s', $breakdown->equipment_name ?: 'عطل معدة', $breakdown->equipment_code ?: '—'),
            'subtitle' => sprintf('%s • %s', $breakdown->brand ?: '—', $breakdown->workshop_name ?: '—'),
            'status_label' => $breakdown->workshop_status ?: ($breakdown->repair_status?->label() ?? '—'),
            'status_badge' => $breakdown->repair_status?->badgeClasses() ?? 'bg-slate-100 text-slate-700',
            'linked_waiting_stoppages' => $linkedDrivers,
            'fields' => [
                ['label' => 'المعدة', 'value' => $breakdown->equipment_name ?: '—'],
                ['label' => 'النوع', 'value' => $breakdown->brand ?: '—'],
                ['label' => 'الكود', 'value' => $breakdown->equipment_code ?: '—'],
                ['label' => 'الورشة', 'value' => $breakdown->workshop_name ?: '—'],
                ['label' => 'تاريخ التوقف', 'value' => $breakdown->breakdown_date?->format('Y-m-d') ?? '—'],
                ['label' => 'أيام التوقف', 'value' => "{$breakdown->downtime_days} يوم"],
                ['label' => 'حجم العطل', 'value' => $sizeLabel],
                ['label' => 'الموقف', 'value' => $breakdown->workshop_status ?: ($breakdown->repair_status?->label() ?? '—')],
                ['label' => 'المبلغ', 'value' => $amountValue],
                ['label' => 'تاريخ الإصلاح', 'value' => $breakdown->expected_repair_date_display],
                ['label' => 'العطل', 'value' => $breakdown->fault_description ?: '—', 'full' => true],
                ['label' => 'ملاحظات الموقف', 'value' => $breakdown->notes ?: '—', 'full' => true],
            ],
            'record' => [
                'id' => $breakdown->id,
                'equipment_code' => $breakdown->equipment_code ?? '',
                'equipment_name' => $breakdown->equipment_name ?? '',
                'brand' => $breakdown->brand ?? '',
                'workshop_name' => $breakdown->workshop_name ?? '',
                'category' => $breakdown->category?->value ?? 'mechanical',
                'severity' => $breakdown->severity?->value ?? 'medium',
                'breakdown_date' => $breakdown->breakdown_date?->format('Y-m-d') ?? '',
                'workshop_entry_date' => $breakdown->workshop_entry_date?->format('Y-m-d') ?? '',
                'expected_repair_date' => $breakdown->expected_repair_date_display !== '—' ? $breakdown->expected_repair_date_display : (string) ($breakdown->expected_repair_date ?? ''),
                'fault_description' => $breakdown->fault_description ?? '',
                'repair_status' => $breakdown->repair_status?->value ?? 'in_workshop',
                'workshop_status' => $breakdown->workshop_status ?? '',
                'spare_parts_delay' => $breakdown->spare_parts_delay,
                'estimated_cost' => (string) $breakdown->estimated_cost,
                'cost_note' => $breakdown->cost_note ?? '',
                'notes' => $breakdown->notes ?? '',
                'waiting_stoppages_count' => count($linkedDrivers),
                'linked_waiting_stoppages' => $linkedDrivers,
            ],
            'can_view_audit_logs' => $canViewAuditLogs,
            'audit_logs' => $canViewAuditLogs ? $this->auditLogPresenter->forModel($breakdown) : [],
        ];
    }
}
