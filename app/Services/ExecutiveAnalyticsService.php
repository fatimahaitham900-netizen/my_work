<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EquipmentBreakdown;
use App\Models\EquipmentDistribution;
use App\Models\MaintenanceDeviation;
use Illuminate\Support\Facades\DB;

class ExecutiveAnalyticsService
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly BadounMiningService $badounMiningService,
    ) {}

    /**
     * Build all datasets required for the executive graphical deviations report.
     *
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $summary = $this->dashboardService->getSummary();

        // 1. Fleet operational status distribution (from EquipmentDistribution)
        $statusRows = EquipmentDistribution::query()
            ->select('equipment_status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('equipment_status')
            ->get();

        $fleetTotal = 0;
        $fleetWorking = 0;
        $fleetWorkshop = 0;
        $fleetNoDriver = 0;
        $fleetIdle = 0;

        foreach ($statusRows as $row) {
            $cnt = (int) $row->cnt;
            $fleetTotal += $cnt;
            $label = trim((string) $row->equipment_status);

            if (str_contains($label, 'تشغيل')) {
                $fleetWorking += $cnt;
            } elseif (str_contains($label, 'ورشة') || str_contains($label, 'ورشه') || str_contains($label, 'متعطل')) {
                $fleetWorkshop += $cnt;
            } elseif (str_contains($label, 'بدون سائق')) {
                $fleetNoDriver += $cnt;
            } else {
                $fleetIdle += $cnt;
            }
        }

        $readinessRate = $fleetTotal > 0 ? round(($fleetWorking / $fleetTotal) * 100, 1) : 0.0;

        // 2. Top workshops by active breakdowns + top equipment types in workshops
        // 2. Top workshops by active breakdowns + accurate canonical equipment types in workshops (linked to EquipmentDistribution)
        $workshopRows = EquipmentBreakdown::query()
            ->select(DB::raw("COALESCE(NULLIF(TRIM(workshop_name), ''), 'غير محدد') as name"), DB::raw('COUNT(*) as cnt'))
            ->groupBy('name')
            ->orderByDesc('cnt')
            ->limit(8)
            ->get();

        $workshopEquipmentTypeRows = EquipmentBreakdown::query()
            ->select(DB::raw("COALESCE(NULLIF(TRIM(equipment_name), ''), 'غير محدد') as name"), DB::raw('COUNT(*) as cnt'))
            ->groupBy('name')
            ->orderByDesc('cnt')
            ->limit(10)
            ->get();
        $distTypeByCode = [];
        foreach (EquipmentDistribution::query()->get(['equipment_code', 'equipment_type']) as $distRow) {
            $normCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $distRow->equipment_code)) ?? '');
            $typeLabel = trim((string) ($distRow->equipment_type ?? ''));
            if ($normCode !== '' && $typeLabel !== '') {
                $distTypeByCode[$normCode] = $typeLabel;
            }
        }

        $workshopTypeCounts = [];
        foreach (EquipmentBreakdown::query()->get(['equipment_code', 'equipment_name']) as $brkRow) {
            $normCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $brkRow->equipment_code)) ?? '');
            $canonicalType = $distTypeByCode[$normCode] ?? trim((string) ($brkRow->equipment_name ?? ''));
            if ($canonicalType === '') {
                $canonicalType = 'غير محدد';
            }
            $workshopTypeCounts[$canonicalType] = ($workshopTypeCounts[$canonicalType] ?? 0) + 1;
        }
        arsort($workshopTypeCounts);
        $topWorkshopTypes = array_slice($workshopTypeCounts, 0, 10, true);

        // 3. Extract regulatory expired counts from DashboardService
        $regStrip = collect($summary['regulatory_combined_strip'] ?? []);
        $regLabels = [];
        $regEquipment = [];
        $regCars = [];
        $totalExpiredRegulatory = 0;

        $regByKey = [];
        foreach ($regStrip as $group) {
            $gKey = (string) ($group['key'] ?? '');
            $regLabels[] = (string) ($group['title'] ?? '');
            $eqVal = $this->parseInt($group['sub_boxes'][0]['value'] ?? '0');
            $carVal = $this->parseInt($group['sub_boxes'][1]['value'] ?? '0');
            $regEquipment[] = $eqVal;
            $regCars[] = $carVal;
            $regByKey[$gKey] = ['eq' => $eqVal, 'car' => $carVal, 'total' => $eqVal + $carVal];
            $totalExpiredRegulatory += ($eqVal + $carVal);
        }

        $expiredPeriodicEq = $regByKey['periodic_inspection']['eq'] ?? 0;
        $expiredPeriodicCar = $regByKey['periodic_inspection']['car'] ?? 0;
        $expiredRegEq = $regByKey['registrations']['eq'] ?? 0;
        $expiredRegCar = $regByKey['registrations']['car'] ?? 0;
        $expiredOperatingCardsTotal = $regByKey['operating_cards']['total'] ?? 0;
        $expiredInsurancesTotal = $regByKey['insurances']['total'] ?? 0;

        // 4. Extract executive card numbers for the master Deviations Overview bar chart
        $cardsByKey = collect($summary['executive_cards'] ?? [])->keyBy('key');

        $stoppedOnBreakdowns = $this->parseInt($cardsByKey->get('stopped_drivers_status')['cells'][0]['value'] ?? '0');
        $stoppedNoEquipment = $this->parseInt($cardsByKey->get('stopped_drivers_status')['cells'][1]['value'] ?? '0');
        $eqBreakdowns = $this->parseInt($cardsByKey->get('workshop_breakdowns_status')['cells'][0]['value'] ?? '0');
        $carBreakdowns = $this->parseInt($cardsByKey->get('workshop_breakdowns_status')['cells'][1]['value'] ?? '0');
        $busBreakdowns = $this->parseInt($cardsByKey->get('workshop_breakdowns_status')['cells'][2]['value'] ?? '0');
        $idleEquipment = $this->parseInt($cardsByKey->get('idle_project_equipment')['cells'][0]['value'] ?? '0');
        $spareParts = $this->parseInt($cardsByKey->get('spare_part_transfers')['cells'][0]['value'] ?? '0');
        $rentalCount = $this->parseInt($cardsByKey->get('total_project_rental_equipment')['cells'][0]['value'] ?? '0');
        $rentalAmount = $this->parseInt($cardsByKey->get('total_project_rental_equipment')['cells'][1]['value'] ?? '0');
        $ownershipTransfers = $this->parseInt($cardsByKey->get('ownership_transfers')['cells'][0]['value'] ?? '0');
        $regAmendments = $this->parseInt($cardsByKey->get('registration_amendment_needed')['cells'][0]['value'] ?? '0');
        $dailyMaintDev = $this->parseFloat($cardsByKey->get('maintenance_deviations')['cells'][0]['value'] ?? '0');
        $prevMaintDev = $this->parseFloat($cardsByKey->get('maintenance_deviations')['cells'][1]['value'] ?? '0');

        $deviationsBreakdown = collect([
            ['label' => 'معدات متعطلة بالورش', 'value' => $eqBreakdowns, 'route' => route('equipment-breakdowns.index'), 'color' => '#dc2626'],
            ['label' => 'سيارات وباصات متعطلة', 'value' => $carBreakdowns + $busBreakdowns, 'route' => route('car-breakdowns.index'), 'color' => '#f97316'],
            ['label' => 'معدات بدون عمل فعلي', 'value' => $idleEquipment, 'route' => route('idle-project-equipment.index'), 'color' => '#d97706'],
            ['label' => 'سائقين متوقفين', 'value' => $stoppedOnBreakdowns + $stoppedNoEquipment, 'route' => route('breakdown-stoppages.index'), 'color' => '#7c3aed'],
            ['label' => 'نقل قطع غيار بدون تعميد', 'value' => $spareParts, 'route' => route('spare-part-transfers.index'), 'color' => '#0284c7'],
            ['label' => 'معدات إيجار', 'value' => $rentalCount, 'route' => route('rental-equipment.index'), 'color' => '#0369a1'],
            ['label' => 'نقل ملكية وتعديل استمارة', 'value' => $ownershipTransfers + $regAmendments, 'route' => route('ownership-transfers.index'), 'color' => '#475569'],
        ])->filter(static fn (array $item): bool => $item['value'] > 0 || in_array($item['label'], ['معدات متعطلة بالورش', 'سيارات وباصات متعطلة', 'معدات بدون عمل فعلي'], true))
            ->sortByDesc('value')
            ->values();

        $totalCriticalDeviations = $totalExpiredRegulatory + $eqBreakdowns + $carBreakdowns + $busBreakdowns + $idleEquipment + $stoppedOnBreakdowns + $stoppedNoEquipment + $spareParts;

        // 5. Transport Violations by Year
        $violationCards = collect($summary['transport_violation_year_cards'] ?? [])
            ->filter(static fn (array $c): bool => empty($c['is_total']) && ($c['year'] ?? '') !== '');

        $violationYears = [];
        $violationCounts = [];
        $violationAmounts = [];
        $totalViolationsCount = 0;
        $totalViolationsAmount = 0;

        foreach ($violationCards as $vCard) {
            $cnt = $this->parseInt($vCard['cells'][0]['value'] ?? '0');
            $amt = $this->parseInt($vCard['cells'][1]['value'] ?? '0');
            $violationYears[] = (string) $vCard['year'];
            $violationCounts[] = $cnt;
            $violationAmounts[] = $amt;
            $totalViolationsCount += $cnt;
            $totalViolationsAmount += $amt;
        }

        // 6. Financial Support by Month (Unrepaired / Remaining Equipment Count per Month)
        $finRows = collect($summary['financial_support_summary']['rows'] ?? []);
        $finMonths = [];
        $finUnrepaired = [];
        $totalFinancialSupport = 0;

        foreach ($finRows as $fRow) {
            $finMonths[] = (string) ($fRow['title'] ?? '');
            $rep = (int) round((float) ($fRow['repair_support_amount'] ?? 0));
            $cus = (int) round((float) ($fRow['custody_amount'] ?? 0));
            $totalEq = (int) ($fRow['total_equipment_count'] ?? 0);
            $repairedEq = (int) ($fRow['repaired_count'] ?? 0);
            $remainingEq = isset($fRow['remaining_count'])
                ? max(0, (int) $fRow['remaining_count'])
                : max(0, $totalEq - $repairedEq);
            $finUnrepaired[] = $remainingEq;
            $totalFinancialSupport += ($rep + $cus);
        }

        // 7. Maintenance Deviations daily trend (days 1..31 with values)
        $maintRows = MaintenanceDeviation::query()
            ->orderBy('day_number')
            ->get();

        $maintDays = [];
        $maintDailyRates = [];
        $maintPrevRates = [];

        foreach ($maintRows as $mRow) {
            if ($mRow->daily_maintenance_rate === null && $mRow->preventive_maintenance_rate === null) {
                continue;
            }
            $maintDays[] = 'يوم '.$mRow->day_number;
            $maintDailyRates[] = $mRow->daily_maintenance_rate !== null ? round((float) $mRow->daily_maintenance_rate, 1) : null;
            $maintPrevRates[] = $mRow->preventive_maintenance_rate !== null ? round((float) $mRow->preventive_maintenance_rate, 1) : null;
        }

        // 8. Badoun Mining readiness by production unit
        $badoun = $this->badounMiningService->buildDashboard();
        $badounUnits = collect($badoun['units'] ?? [])->values();

        // 9. Executive Priority Alerts (auto-ranked bottlenecks)
        $priorityAlerts = collect([
            [
                'title' => 'الأوراق النظامية المنتهية (فحص دوري واستمارات)',
                'count' => $totalExpiredRegulatory,
                'severity' => $totalExpiredRegulatory > 50 ? 'حرج' : 'متوسط',
                'detail' => 'تتطلب تجديداً عاجلاً لتفادي المخالفات وتوقف المعدات',
                'route' => route('regulatory-documents.index'),
            ],
            [
                'title' => 'المعدات والسيارات المتعطلة بالورش',
                'count' => $eqBreakdowns + $carBreakdowns + $busBreakdowns,
                'severity' => ($eqBreakdowns + $carBreakdowns) > 50 ? 'حرج' : 'متوسط',
                'detail' => "{$eqBreakdowns} معدة، {$carBreakdowns} سيارة، {$busBreakdowns} باص متوقفة حالياً بالورش",
                'route' => route('equipment-breakdowns.index'),
            ],
            [
                'title' => 'معدات بدون عمل فعلي بالمشاريع',
                'count' => $idleEquipment,
                'severity' => $idleEquipment > 15 ? 'مرتفع' : 'متوسط',
                'detail' => 'معدات متوقفة يمكن إعادة توزيعها أو استبدالها بمعدات الإيجار',
                'route' => route('idle-project-equipment.index'),
            ],
            [
                'title' => 'سائقين متوقفين (أعطال + بدون معدات)',
                'count' => $stoppedOnBreakdowns + $stoppedNoEquipment,
                'severity' => ($stoppedOnBreakdowns + $stoppedNoEquipment) > 10 ? 'مرتفع' : 'عادي',
                'detail' => "{$stoppedOnBreakdowns} سائق متوقف على عطل و{$stoppedNoEquipment} سائق بدون معدة",
                'route' => route('breakdown-stoppages.index'),
            ],
            [
                'title' => 'نقل قطع غيار بدون تعميد الإدارة',
                'count' => $spareParts,
                'severity' => $spareParts > 0 ? 'مرتفع' : 'سليم',
                'detail' => 'عمليات نقل قطع غيار مرصودة تتطلب المراجعة والاعتماد',
                'route' => route('spare-part-transfers.index'),
            ],
        ])->filter(static fn (array $a): bool => $a['count'] > 0)->sortByDesc('count')->values()->all();

        return [
            'kpis' => [
                'fleet_total' => $fleetTotal,
                'fleet_working' => $fleetWorking,
                'readiness_rate' => $readinessRate,
                'total_critical_deviations' => $totalCriticalDeviations,
                'total_violations_count' => $totalViolationsCount,
                'total_violations_amount' => $totalViolationsAmount,
                'total_financial_support' => $totalFinancialSupport,
                'rental_amount' => $rentalAmount,
                'daily_maint_dev' => $dailyMaintDev,
                'prev_maint_dev' => $prevMaintDev,
            ],
            'charts' => [
                'deviations' => [
                    'labels' => $deviationsBreakdown->pluck('label')->all(),
                    'values' => $deviationsBreakdown->pluck('value')->all(),
                    'colors' => $deviationsBreakdown->pluck('color')->all(),
                ],
                'fleet_status' => [
                    'labels' => ['عاملة (تشغيل فعلي)', 'متعطلة بالورشة', 'متوقفة بدون سائق', 'متوقفة بدون عمل / أخرى'],
                    'values' => [$fleetWorking, $fleetWorkshop, $fleetNoDriver, $fleetIdle],
                    'colors' => ['#10b981', '#dc2626', '#f59e0b', '#0284c7'],
                ],
                'workshops' => [
                    'labels' => $workshopRows->pluck('name')->all(),
                    'values' => $workshopRows->pluck('cnt')->map(static fn ($v): int => (int) $v)->all(),
                ],
                'workshop_types' => [
                    'labels' => $workshopEquipmentTypeRows->pluck('name')->all(),
                    'values' => $workshopEquipmentTypeRows->pluck('cnt')->map(static fn ($v): int => (int) $v)->all(),
                    'labels' => array_keys($topWorkshopTypes),
                    'values' => array_values($topWorkshopTypes),
                ],
                'regulatory' => [
                    'labels' => $regLabels,
                    'equipment' => $regEquipment,
                    'cars' => $regCars,
                ],
                'violations' => [
                    'years' => $violationYears,
                    'counts' => $violationCounts,
                    'amounts' => $violationAmounts,
                ],
                'financial' => [
                    'months' => $finMonths,
                    'unrepaired' => $finUnrepaired,
                ],
                'maintenance' => [
                    'days' => $maintDays,
                    'daily' => $maintDailyRates,
                    'preventive' => $maintPrevRates,
                ],
                'badoun' => [
                    'labels' => $badounUnits->pluck('name')->all(),
                    'readiness' => $badounUnits->pluck('readiness')->all(),
                    'totals' => $badounUnits->pluck('total')->all(),
                ],
            ],
            'priority_alerts' => $priorityAlerts,
        ];
    }

    private function parseInt(mixed $value): int
    {
        return (int) preg_replace('/[^0-9]/', '', (string) $value);
    }

    private function parseFloat(mixed $value): float
    {
        return (float) preg_replace('/[^0-9.]/', '', (string) $value);
    }
}

