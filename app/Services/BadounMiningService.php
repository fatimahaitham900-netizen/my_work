<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Driver;
use App\Models\EquipmentBreakdown;
use App\Models\EquipmentDistribution;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BadounMiningService
{
    /**
     * Normalized Arabic keywords identifying Badoun Mining crushers, mixers, and production units.
     *
     * @var list<string>
     */
    private const UNIT_KEYWORDS = [
        'كسار',
        'خلاط',
        'وحدات انتاج',
        'وحده انتاج',
        'اسفلت',
        'خرسان',
        'بادون',
    ];

    /**
     * Build the full executive dataset for Badoun Mining equipment, linked live
     * to EquipmentDistribution, Driver, and EquipmentBreakdown.
     *
     * @param  array{unit?: string, branch?: string, status?: string, equipment_type?: string, search?: string}  $filters
     * @return array<string, mixed>
     */
    public function buildDashboard(array $filters = []): array
    {
        $selectedUnit = trim((string) ($filters['unit'] ?? ''));
        $selectedBranch = trim((string) ($filters['branch'] ?? ''));
        $selectedStatus = trim((string) ($filters['status'] ?? ''));
        $selectedType = trim((string) ($filters['equipment_type'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));

        $distributions = EquipmentDistribution::query()
            ->orderBy('branch')
            ->orderBy('site_location')
            ->orderBy('equipment_type')
            ->orderBy('equipment_code')
            ->get();

        $miningEquipments = $distributions
            ->filter(fn (EquipmentDistribution $item): bool => $this->isMiningProductionUnit($item->site_location))
            ->values();

        // Index drivers by normalized equipment_code (preferring active drivers)
        $driversByCode = [];
        $allDrivers = Driver::query()
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->orderByRaw("CASE WHEN staff_category = 'driver' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        foreach ($allDrivers as $driver) {
            $normCode = $this->normalizeCode($driver->equipment_code);
            if ($normCode !== '' && ! isset($driversByCode[$normCode])) {
                $driversByCode[$normCode] = $driver;
            }
        }

        // Index latest / active workshop breakdowns by normalized equipment_code
        $breakdownsByCode = [];
        $allBreakdowns = EquipmentBreakdown::query()
            ->orderByRaw("CASE WHEN repair_status = 'completed' THEN 1 ELSE 0 END")
            ->orderByDesc('workshop_entry_date')
            ->orderByDesc('breakdown_date')
            ->orderByDesc('id')
            ->get();

        foreach ($allBreakdowns as $breakdown) {
            $normCode = $this->normalizeCode($breakdown->equipment_code);
            if ($normCode !== '' && ! isset($breakdownsByCode[$normCode])) {
                $breakdownsByCode[$normCode] = $breakdown;
            }
        }

        $today = Carbon::today();
        $enrichedItems = $miningEquipments->map(function (EquipmentDistribution $item) use ($driversByCode, $breakdownsByCode, $today): array {
            $normCode = $this->normalizeCode($item->equipment_code);
            /** @var Driver|null $driver */
            $driver = $normCode !== '' ? ($driversByCode[$normCode] ?? null) : null;
            /** @var EquipmentBreakdown|null $breakdown */
            $breakdown = $normCode !== '' ? ($breakdownsByCode[$normCode] ?? null) : null;

            $repairStatusValue = $breakdown?->repair_status instanceof \BackedEnum
                ? (string) $breakdown->repair_status->value
                : (string) ($breakdown?->repair_status ?? '');
            $hasActiveBreakdown = $breakdown !== null && $repairStatusValue !== 'completed';
            $statusText = trim((string) ($item->equipment_status ?? ''));
            $normalizedStatus = $this->normalizeArabic($statusText);

            $isWorkshopByDist = str_contains($normalizedStatus, 'ورشه') || str_contains($normalizedStatus, 'متعطل');
            $isWorking = str_contains($normalizedStatus, 'تشغيل') && ! $hasActiveBreakdown;
            $isWorkshop = $isWorkshopByDist || $hasActiveBreakdown;
            $isNoDriver = $driver === null || str_contains($normalizedStatus, 'بدون سائق');
            $isIdle = ! $isWorking && ! $isWorkshop;

            $statusBucket = match (true) {
                $isWorkshop => 'workshop',
                $isWorking => 'working',
                str_contains($normalizedStatus, 'بدون سائق') => 'no_driver',
                default => 'idle',
            };

            $daysInWorkshop = null;
            if ($breakdown !== null) {
                $refDate = $breakdown->workshop_entry_date ?? $breakdown->breakdown_date;
                if ($refDate !== null) {
                    $daysInWorkshop = max(0, (int) $refDate->copy()->startOfDay()->diffInDays($today, false));
                }
            }

            $rawUnitName = trim((string) ($item->site_location ?? 'غير محدد'));
            $unitName = $this->resolveCanonicalUnitName($rawUnitName);
            $branchName = trim((string) ($item->branch ?? 'غير محدد'));
            $unitKey = $this->unitKey($branchName, $unitName);

            $notesClean = trim((string) ($item->notes ?? ''));
            if ($notesClean === '0' || $notesClean === '-') {
                $notesClean = '';
            }

            return [
                'id' => $item->id,
                'unit_key' => $unitKey,
                'unit_name' => $unitName,
                'unit_category' => $this->detectUnitCategory($unitName),
                'branch' => $branchName,
                'equipment_code' => trim((string) $item->equipment_code),
                'equipment_type' => trim((string) ($item->equipment_type ?? 'غير محدد')),
                'equipment_status' => $statusText !== '' ? $statusText : 'غير محدد',
                'status_bucket' => $statusBucket,
                'is_working' => $isWorking,
                'is_workshop' => $isWorkshop,
                'is_idle' => $isIdle,
                'is_no_driver' => $isNoDriver,
                'has_driver' => $driver !== null,
                'notes' => $notesClean,
                'driver' => $driver ? [
                    'id' => $driver->id,
                    'name' => trim((string) $driver->driver_name),
                    'employee_id' => trim((string) ($driver->employee_id ?? '')),
                    'nationality' => trim((string) ($driver->nationality ?? '')),
                    'sponsor' => trim((string) ($driver->sponsor ?? '')),
                    'status' => trim((string) ($driver->status ?? '')) !== '' ? trim((string) $driver->status) : 'على رأس العمل',
                    'site_location' => trim((string) ($driver->site_location ?? '')),
                ] : null,
                'breakdown' => $breakdown ? [
                    'id' => $breakdown->id,
                    'workshop_name' => trim((string) ($breakdown->workshop_name ?? '')),
                    'fault_description' => trim((string) ($breakdown->fault_description ?? '')),
                    'workshop_status' => trim((string) ($breakdown->workshop_status ?? '')),
                    'repair_status' => $repairStatusValue,
                    'is_active' => $hasActiveBreakdown,
                    'breakdown_date' => $breakdown->breakdown_date?->format('Y-m-d'),
                    'days_in_workshop' => $daysInWorkshop,
                ] : null,
            ];
        });

        // Build per-unit summary cards from ALL mining equipment (unfiltered by unit/status so user can switch freely)
        $units = $enrichedItems
            ->groupBy('unit_key')
            ->map(function (Collection $unitItems, string $unitKey): array {
                $first = $unitItems->first();
                $total = $unitItems->count();
                $working = $unitItems->where('is_working', true)->count();
                $workshop = $unitItems->where('is_workshop', true)->count();
                $idle = $unitItems->where('is_idle', true)->count();
                $withDriver = $unitItems->where('has_driver', true)->count();
                $withoutDriver = $total - $withDriver;
                $readiness = $total > 0 ? (int) round(($working / $total) * 100) : 0;

                $topTypes = $unitItems
                    ->groupBy('equipment_type')
                    ->map(static fn (Collection $group): int => $group->count())
                    ->sortDesc()
                    ->take(4)
                    ->all();

                return [
                    'key' => $unitKey,
                    'name' => $first['unit_name'],
                    'branch' => $first['branch'],
                    'category' => $first['unit_category'],
                    'total' => $total,
                    'working' => $working,
                    'workshop' => $workshop,
                    'idle' => $idle,
                    'with_driver' => $withDriver,
                    'without_driver' => $withoutDriver,
                    'readiness' => $readiness,
                    'top_types' => $topTypes,
                ];
            })
            ->sortByDesc('total')
            ->values();

        // Overall KPIs across all Badoun Mining production units
        $totalEquipment = $enrichedItems->count();
        $totalWorking = $enrichedItems->where('is_working', true)->count();
        $totalWorkshop = $enrichedItems->where('is_workshop', true)->count();
        $totalIdle = $enrichedItems->where('is_idle', true)->count();
        $totalWithDriver = $enrichedItems->where('has_driver', true)->count();
        $totalWithoutDriver = $totalEquipment - $totalWithDriver;
        $overallReadiness = $totalEquipment > 0 ? (int) round(($totalWorking / $totalEquipment) * 100) : 0;

        // Apply active filters for the detailed per-unit tables
        $filteredItems = $enrichedItems->filter(function (array $row) use ($selectedUnit, $selectedBranch, $selectedStatus, $selectedType, $search): bool {
            if ($selectedUnit !== '' && $row['unit_key'] !== $selectedUnit) {
                return false;
            }

            if ($selectedBranch !== '' && $row['branch'] !== $selectedBranch) {
                return false;
            }

            if ($selectedType !== '' && $row['equipment_type'] !== $selectedType) {
                return false;
            }

            if ($selectedStatus !== '') {
                $matchesStatus = match ($selectedStatus) {
                    'working' => $row['is_working'],
                    'workshop' => $row['is_workshop'],
                    'no_driver' => ! $row['has_driver'],
                    'idle' => $row['is_idle'],
                    default => true,
                };
                if (! $matchesStatus) {
                    return false;
                }
            }

            if ($search !== '') {
                $needle = mb_strtolower($search, 'UTF-8');
                $haystack = mb_strtolower(implode(' ', [
                    $row['equipment_code'],
                    $row['equipment_type'],
                    $row['unit_name'],
                    $row['branch'],
                    $row['equipment_status'],
                    $row['notes'],
                    $row['driver']['name'] ?? '',
                    $row['driver']['employee_id'] ?? '',
                    $row['driver']['nationality'] ?? '',
                    $row['breakdown']['workshop_name'] ?? '',
                    $row['breakdown']['fault_description'] ?? '',
                    $row['breakdown']['workshop_status'] ?? '',
                ]), 'UTF-8');

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        // Group filtered rows by production unit so each unit is cleanly separated
        $groupedUnits = $filteredItems
            ->groupBy('unit_key')
            ->map(function (Collection $unitRows, string $unitKey) use ($units): array {
                $meta = $units->firstWhere('key', $unitKey);

                return [
                    'meta' => $meta,
                    'rows' => $unitRows->values()->all(),
                ];
            })
            ->sortByDesc(static fn (array $group): int => count($group['rows']))
            ->values();

        return [
            'summary' => [
                'total_units' => $units->count(),
                'total_equipment' => $totalEquipment,
                'working' => $totalWorking,
                'workshop' => $totalWorkshop,
                'idle' => $totalIdle,
                'with_driver' => $totalWithDriver,
                'without_driver' => $totalWithoutDriver,
                'readiness' => $overallReadiness,
            ],
            'units' => $units->all(),
            'groupedUnits' => $groupedUnits->all(),
            'filtered_count' => $filteredItems->count(),
            'branches' => $enrichedItems->pluck('branch')->filter()->unique()->sort()->values()->all(),
            'equipment_types' => $enrichedItems->pluck('equipment_type')->filter()->unique()->sort()->values()->all(),
            'filters' => [
                'unit' => $selectedUnit,
                'branch' => $selectedBranch,
                'status' => $selectedStatus,
                'equipment_type' => $selectedType,
                'search' => $search,
            ],
        ];
    }

    public function isMiningProductionUnit(?string $siteLocation): bool
    {
        $normalized = $this->normalizeArabic((string) $siteLocation);
        if ($normalized === '') {
            return false;
        }

        foreach (self::UNIT_KEYWORDS as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function resolveCanonicalUnitName(string $siteLocation): string
    {
        $trimmed = trim($siteLocation);

        // Merge "ورشة كسارة ..." / "ورشه كساره ..." into its parent production unit (e.g. "كسارة الشفا")
        $stripped = preg_replace('/^(?:ورشة|ورشه)\s+/u', '', $trimmed) ?? $trimmed;

        if ($stripped !== $trimmed && $this->isMiningProductionUnit($stripped)) {
            return trim($stripped);
        }

        return $trimmed;
    }

    private function detectUnitCategory(string $unitName): string
    {
        $normalized = $this->normalizeArabic($unitName);

        if (str_contains($normalized, 'كسار') && str_contains($normalized, 'خلاط')) {
            return 'كسارة وخلاطة';
        }

        if (str_contains($normalized, 'كسار')) {
            return 'كسارة';
        }

        if (str_contains($normalized, 'خلاط') || str_contains($normalized, 'اسفلت') || str_contains($normalized, 'خرسان')) {
            return 'خلاطة';
        }

        return 'وحدة إنتاج';
    }

    private function unitKey(string $branch, string $unitName): string
    {
        return substr(md5($this->normalizeArabic($branch).'|'.$this->normalizeArabic($unitName)), 0, 12);
    }

    private function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $code)) ?? '');
    }

    private function normalizeArabic(string $value): string
    {
        $value = trim($value);
        $value = str_replace(['أ', 'إ', 'آ'], 'ا', $value);
        $value = str_replace('ة', 'ه', $value);
        $value = str_replace('ى', 'ي', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower($value, 'UTF-8');
    }
}
