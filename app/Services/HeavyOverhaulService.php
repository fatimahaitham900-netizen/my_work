<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BreakdownSeverity;
use App\Models\EquipmentBreakdown;
use App\Models\EquipmentRepair;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HeavyOverhaulService
{
    public const CAT_DUAL = 'عمرة مزدوجة (ماكينة + جير)';

    public const CAT_ENGINE = 'عمرات وتوضيب المكائن والمحركات';

    public const CAT_GEARBOX = 'عمرات وتوضيب الجيرات ونقل الحركة';

    public const CAT_AXLE = 'دفرنس وفخذة وفاينل درايف';

    public const CAT_HEAVY_OTHER = 'أعطال ثقيلة ورفع كفاءة الورش';

    /** @var list<string> */
    private const WORKSHOP_KEYWORDS = [
        'عمرة', 'عمره', 'توضيب', 'توظيب', 'اوفرهول',
        'ماكينة', 'ماكنة', 'مكينة', 'مكينه', 'ماكينه',
        'محرك', 'جير', 'قير', 'فاينل درايف', 'دفرنس',
        'فخذ', 'كرنك', 'سبائك', 'بلك', 'راس ماكينه', 'راس ماكينة',
    ];

    /** @var list<string> */
    private const REPAIR_KEYWORDS = [
        'عمرة', 'عمره', 'توضيب', 'توظيب', 'اوفرهول',
        'تغيير ماكينة', 'تغيير مكينة', 'تغيير محرك',
        'رأس ماكينة', 'راس ماكينة', 'رأس مكينة', 'راس مكينة', 'رأس ماكينه', 'راس ماكينه',
        'جير', 'قير', 'دفرنس', 'فاينل درايف', 'فخذة', 'فخذه',
        'كمبيوتر ماكينة', 'طرمبة الديزل', 'عمرة طلمبة',
    ];

    public function __construct(
        private readonly CsvExportService $csvExportService,
    ) {}

    /**
     * Collect and filter heavy overhaul & workshop records from both EquipmentBreakdown and EquipmentRepair.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function queryRecords(array $filters = []): Collection
    {
        $items = $this->collectWorkshopBreakdowns()->concat($this->collectExecutedRepairs());

        $view = (string) ($filters['view'] ?? 'all');
        if ($view === 'workshops') {
            $items = $items->where('source', 'workshop');
        } elseif ($view === 'repairs') {
            $items = $items->where('source', 'repair');
        }

        if (! empty($filters['source'])) {
            $items = $items->where('source', (string) $filters['source']);
        }

        if (! empty($filters['category'])) {
            $items = $items->where('category', (string) $filters['category']);
        }

        if (! empty($filters['workshop'])) {
            $items = $items->where('workshop', (string) $filters['workshop']);
        }

        if (! empty($filters['report_month'])) {
            $items = $items->where('report_month', (string) $filters['report_month']);
        }

        if (! empty($filters['equipment_code'])) {
            $targetCode = strtoupper(trim((string) $filters['equipment_code']));
            $items = $items->filter(static fn (array $r): bool => strtoupper($r['equipment_code']) === $targetCode);
        }

        if (! empty($filters['search'])) {
            $needle = mb_strtolower(trim((string) $filters['search']));
            $items = $items->filter(static function (array $r) use ($needle): bool {
                $haystack = mb_strtolower(implode(' ', [
                    $r['equipment_code'],
                    $r['vehicle_type'],
                    $r['workshop'],
                    $r['location_detail'],
                    $r['category'],
                    $r['description'],
                    $r['status_label'],
                ]));

                return str_contains($haystack, $needle);
            });
        }

        return $items
            ->sort(static function (array $a, array $b): int {
                // Active workshop overhauls first, ordered by longest downtime; executed repairs next by newest date.
                if ($a['source'] !== $b['source']) {
                    return $a['source'] === 'workshop' ? -1 : 1;
                }

                if ($a['source'] === 'workshop') {
                    return $b['downtime_days'] <=> $a['downtime_days']
                        ?: strcmp($a['equipment_code'], $b['equipment_code']);
                }

                return strcmp($b['date'], $a['date'])
                    ?: strcmp($a['equipment_code'], $b['equipment_code']);
            })
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function kpis(array $filters = []): array
    {
        $all = $this->queryRecords(array_merge($filters, ['view' => 'all']));
        $workshopRows = $all->where('source', 'workshop');
        $repairRows = $all->where('source', 'repair');

        return [
            'total' => $all->count(),
            'workshop_count' => $workshopRows->count(),
            'repairs_count' => $repairRows->count(),
            'engine_count' => $all->filter(static fn (array $r): bool => in_array($r['category'], [self::CAT_ENGINE, self::CAT_DUAL], true))->count(),
            'gearbox_count' => $all->filter(static fn (array $r): bool => in_array($r['category'], [self::CAT_GEARBOX, self::CAT_DUAL], true))->count(),
            'repeated_units_count' => $all
                ->pluck('equipment_code')
                ->filter(static fn (string $c): bool => $c !== '' && $c !== '—')
                ->countBy()
                ->filter(static fn (int $cnt): bool => $cnt >= 2)
                ->count(),
        ];
    }

    /**
     * @return array{categories: list<string>, workshops: list<string>, report_months: list<string>, equipment_codes: list<string>}
     */
    public function filterOptions(): array
    {
        $all = $this->collectWorkshopBreakdowns()->concat($this->collectExecutedRepairs());

        return [
            'categories' => [
                self::CAT_ENGINE,
                self::CAT_GEARBOX,
                self::CAT_DUAL,
                self::CAT_AXLE,
                self::CAT_HEAVY_OTHER,
            ],
            'workshops' => $all->pluck('workshop')->filter(static fn (string $w): bool => $w !== '—')->unique()->sort()->values()->all(),
            'report_months' => ['active_workshop', '2026-11', '2026-10'],
            'equipment_codes' => $all->pluck('equipment_code')->filter(static fn (string $c): bool => $c !== '—')->unique()->sort()->values()->all(),
        ];
    }

    /**
     * Build summary breakdown by overhaul type, by workshop/branch, and repeated heavy equipment.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function summaryAnalytics(array $filters = []): array
    {
        $records = $this->queryRecords(array_merge($filters, ['view' => 'all']));

        $byCategory = [];
        foreach ($records->groupBy('category') as $category => $items) {
            /** @var Collection<int, array<string, mixed>> $items */
            $byCategory[] = [
                'category' => $category,
                'workshop_count' => $items->where('source', 'workshop')->count(),
                'oct_count' => $items->where('report_month', '2026-10')->count(),
                'nov_count' => $items->where('report_month', '2026-11')->count(),
                'total_count' => $items->count(),
                'unique_units' => $items->pluck('equipment_code')->filter()->unique()->count(),
            ];
        }
        usort($byCategory, static fn (array $a, array $b): int => $b['total_count'] <=> $a['total_count']);

        $byWorkshop = [];
        foreach ($records->groupBy('workshop') as $workshop => $items) {
            /** @var Collection<int, array<string, mixed>> $items */
            $topCat = $items->pluck('category')->countBy()->sortDesc()->keys()->first() ?? '—';
            $byWorkshop[] = [
                'workshop' => $workshop,
                'workshop_count' => $items->where('source', 'workshop')->count(),
                'oct_count' => $items->where('report_month', '2026-10')->count(),
                'nov_count' => $items->where('report_month', '2026-11')->count(),
                'total_count' => $items->count(),
                'top_category' => $topCat,
            ];
        }
        usort($byWorkshop, static fn (array $a, array $b): int => $b['total_count'] <=> $a['total_count']);

        $repeatedUnits = [];
        foreach ($records->groupBy('equipment_code') as $code => $items) {
            /** @var Collection<int, array<string, mixed>> $items */
            if ($items->count() < 2 || $code === '—') {
                continue;
            }
            $repeatedUnits[] = [
                'equipment_code' => $code,
                'vehicle_type' => $items->pluck('vehicle_type')->first() ?: '—',
                'workshops' => $items->pluck('workshop')->unique()->implode(' / '),
                'workshop_count' => $items->where('source', 'workshop')->count(),
                'repairs_count' => $items->where('source', 'repair')->count(),
                'total_count' => $items->count(),
                'details' => $items->map(static fn (array $r): string => sprintf('[%s] %s', $r['date'], $r['description']))->implode(' • '),
            ];
        }
        usort($repeatedUnits, static fn (array $a, array $b): int => $b['total_count'] <=> $a['total_count'] ?: strcmp($a['equipment_code'], $b['equipment_code']));

        return [
            'by_category' => $byCategory,
            'by_workshop' => $byWorkshop,
            'repeated_units' => $repeatedUnits,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportExcel(array $filters = []): StreamedResponse
    {
        $view = (string) ($filters['view'] ?? 'all');

        if ($view === 'summary') {
            $summary = $this->summaryAnalytics($filters);
            $headers = ['م', 'التصنيف الثقيل', 'قائمة بالورشة', 'منفذة (أكتوبر)', 'منفذة (نوفمبر)', 'الإجمالي', 'المعدات المتأثرة'];
            $rows = [];
            foreach ($summary['by_category'] as $idx => $row) {
                $rows[] = [
                    $idx + 1,
                    $row['category'],
                    $row['workshop_count'],
                    $row['oct_count'],
                    $row['nov_count'],
                    $row['total_count'],
                    $row['unique_units'],
                ];
            }

            return $this->csvExportService->stream(
                filename: 'heavy-overhauls-summary-'.now()->format('Y-m-d').'.xlsx',
                auditableClass: EquipmentRepair::class,
                headers: $headers,
                rows: $rows,
                filters: $filters,
                sheetTitle: 'ملخص العمرات والأعطال الثقيلة',
            );
        }

        $records = $this->queryRecords($filters);
        $headers = [
            'م',
            'المصدر / الحالة',
            'كود المعدة',
            'النوع',
            'الورشة / الفرع',
            'الموقع',
            'التاريخ',
            'أيام التوقف',
            'تصنيف العمرة / التوضيب',
            'تفاصيل العطل والإصلاح',
            'الموقف الحالي',
        ];

        $rows = [];
        foreach ($records as $idx => $row) {
            $rows[] = [
                $idx + 1,
                $row['source_label'],
                $row['equipment_code'],
                $row['vehicle_type'],
                $row['workshop'],
                $row['location_detail'],
                $row['date'],
                $row['downtime_days'] !== null ? (int) $row['downtime_days'] : '—',
                $row['category'],
                $row['description'],
                $row['status_label'],
            ];
        }

        return $this->csvExportService->stream(
            filename: 'heavy-overhauls-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: EquipmentRepair::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'عمرات المكائن والجيرات والأعطال الثقيلة',
        );
    }

    public static function monthFilterLabel(string $key): string
    {
        return match ($key) {
            'active_workshop' => 'قائمة بالورشة حالياً',
            '2026-10' => 'أكتوبر 2026',
            '2026-11' => 'نوفمبر 2026',
            '2026-12' => 'ديسمبر 2026',
            default => $key,
        };
    }

    public static function classifyHeavyFault(?string $text): string
    {
        $normalized = mb_strtolower(trim((string) $text));
        if ($normalized === '') {
            return self::CAT_HEAVY_OTHER;
        }

        $hasEngine = str_contains($normalized, 'عمرة ماكين')
            || str_contains($normalized, 'عمرة ماكن')
            || str_contains($normalized, 'عمرة محرك')
            || str_contains($normalized, 'عمره ماكين')
            || str_contains($normalized, 'عمرة مكين')
            || str_contains($normalized, 'توضيب ماكين')
            || str_contains($normalized, 'توظيب ماكين')
            || str_contains($normalized, 'توضيب مكين')
            || str_contains($normalized, 'توظيب مكين')
            || str_contains($normalized, 'توظيبها')
            || str_contains($normalized, 'ماكينة')
            || str_contains($normalized, 'ماكنة')
            || str_contains($normalized, 'ماكينه')
            || str_contains($normalized, 'مكينة')
            || str_contains($normalized, 'مكينه')
            || str_contains($normalized, 'محرك')
            || str_contains($normalized, 'كرنك')
            || str_contains($normalized, 'بلك')
            || str_contains($normalized, 'سبائك')
            || str_contains($normalized, 'تبخير')
            || str_contains($normalized, 'اكل زيت')
            || str_contains($normalized, 'طرمبة الديزل')
            || str_contains($normalized, 'عمرة طلمبة')
            || $normalized === 'عمرة'
            || str_contains($normalized, 'عمرة)');

        $hasGear = str_contains($normalized, 'جير')
            || str_contains($normalized, 'قير')
            || str_contains($normalized, 'جيربوكس')
            || str_contains($normalized, 'pto');

        $hasAxle = str_contains($normalized, 'فاينل درايف')
            || str_contains($normalized, 'دفرنس')
            || str_contains($normalized, 'فخذ')
            || str_contains($normalized, 'اسبروكت');

        if ($hasEngine && $hasGear) {
            return self::CAT_DUAL;
        }

        if ($hasAxle && ! $hasEngine && ! $hasGear) {
            return self::CAT_AXLE;
        }

        if ($hasEngine) {
            return self::CAT_ENGINE;
        }

        if ($hasGear) {
            return self::CAT_GEARBOX;
        }

        if ($hasAxle) {
            return self::CAT_AXLE;
        }

        return self::CAT_HEAVY_OTHER;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function collectWorkshopBreakdowns(): Collection
    {
        return EquipmentBreakdown::query()
            ->where(function ($q): void {
                $q->where('severity', BreakdownSeverity::Critical->value);
                foreach (self::WORKSHOP_KEYWORDS as $kw) {
                    $q->orWhere('fault_description', 'like', "%{$kw}%");
                }
            })
            ->get()
            ->map(function (EquipmentBreakdown $e): array {
                $code = strtoupper(trim((string) ($e->equipment_code ?? ''))) ?: '—';
                $type = trim((string) ($e->equipment_name ?? '')) ?: EquipmentRepair::inferVehicleType($code);
                $brand = trim((string) ($e->brand ?? ''));
                $fullType = $brand !== '' ? "{$type} — {$brand}" : $type;

                $statusParts = array_filter([
                    $e->repair_status?->label(),
                    trim((string) ($e->workshop_status ?? '')),
                    trim((string) ($e->spare_parts_delay ?? '')) !== '' ? 'قطع غيار: '.$e->spare_parts_delay : null,
                ]);

                return [
                    'id' => 'wb-'.$e->id,
                    'source' => 'workshop',
                    'source_label' => 'متوقفة بالورشة',
                    'report_month' => 'active_workshop',
                    'equipment_code' => $code,
                    'vehicle_type' => $fullType,
                    'workshop' => trim((string) ($e->workshop_name ?? '')) ?: 'غير محدد',
                    'location_detail' => 'توقف حالي بالورشة',
                    'date' => $e->breakdown_date?->format('Y-m-d') ?? '—',
                    'downtime_days' => $e->downtime_days,
                    'category' => self::classifyHeavyFault($e->fault_description),
                    'severity_label' => $e->severity?->label() ?? 'ثقيل',
                    'description' => trim((string) ($e->fault_description ?? '')) ?: '—',
                    'status_label' => implode(' • ', $statusParts) ?: 'داخل الورشة',
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function collectExecutedRepairs(): Collection
    {
        return EquipmentRepair::query()
            ->where(function ($q): void {
                $q->where('fault_category', 'جير ونقل حركة');
                foreach (self::REPAIR_KEYWORDS as $kw) {
                    $q->orWhere('repair_report', 'like', "%{$kw}%");
                }
            })
            ->get()
            ->map(function (EquipmentRepair $r): array {
                $code = strtoupper(trim((string) ($r->equipment_code ?? ''))) ?: '—';
                $month = (string) ($r->report_month ?: '2026-10');

                return [
                    'id' => 'er-'.$r->id,
                    'source' => 'repair',
                    'source_label' => 'منفذة — '.EquipmentRepair::monthLabel($month),
                    'report_month' => $month,
                    'equipment_code' => $code,
                    'vehicle_type' => EquipmentRepair::inferVehicleType($code),
                    'workshop' => trim((string) ($r->branch ?? '')) ?: 'غير محدد',
                    'location_detail' => trim((string) ($r->site_location ?? '')) ?: '—',
                    'date' => $r->reported_at?->format('Y-m-d') ?? '—',
                    'downtime_days' => null,
                    'category' => self::classifyHeavyFault($r->repair_report),
                    'severity_label' => 'منفذ',
                    'description' => trim((string) ($r->repair_report ?? '')) ?: '—',
                    'status_label' => 'تم الإصلاح والتوضيب ('.$r->fault_category.')',
                ];
            });
    }
}
