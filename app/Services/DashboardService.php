<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BreakdownCategory;
use App\Enums\BreakdownSeverity;
use App\Enums\ComplianceStatus;
use App\Enums\OwnershipTransferStatus;
use App\Enums\UnassignedDriverStatus;
use App\Models\AccidentClaim;
use App\Models\BreakdownDriverStoppage;
use App\Models\CarBreakdown;
use App\Models\CarRegulatoryDocument;
use App\Models\DashboardMetric;
use App\Models\Driver;
use App\Models\EquipmentBreakdown;
use App\Models\EquipmentDistribution;
use App\Models\EquipmentRepair;
use App\Models\FinancialSupportTransfer;
use App\Models\IdleProjectEquipment;
use App\Models\OwnershipTransfer;
use App\Models\RegistrationAmendment;
use App\Models\RegulatoryDocument;
use App\Models\RentalEquipment;
use App\Models\SparePartTransfer;
use App\Models\TransportViolation;
use App\Models\UnassignedDriver;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public const string CACHE_KEY = 'executive_dashboard.summary.v28';

    public const int CACHE_TTL_SECONDS = 300;

    /**
     * Retrieve cached executive KPI summary, chart series, and critical feed.
     *
     * @return array<string, mixed>
     */
    public function getSummary(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            self::clearCache();
        }

        /** @var array<string, mixed> $summary */
        $summary = Cache::remember(
            self::CACHE_KEY,
            now()->addSeconds(self::CACHE_TTL_SECONDS),
            fn (): array => $this->buildSummary(),
        );

        return $summary;
    }

    /**
     * Retrieve compact counts for master layout navigation and quick-alert counter.
     *
     * @return array{
     *     total_active_deviations: int,
     *     total_critical_alerts: int,
     *     module_counts: array<string, array{active: int, critical: int, title: string, route: string, route_params: array<string, string>}>
     * }
     */
    public function getNavigationAlertSummary(): array
    {
        $summary = $this->getSummary();
        $moduleCounts = [];

        foreach ($summary['modules'] as $module) {
            $moduleCounts[$module['key']] = [
                'active' => $module['active_count'],
                'critical' => $module['critical_count'],
                'title' => $module['title'],
                'route' => $module['route'],
                'route_params' => $module['route_params'],
            ];
        }

        foreach (['transport_violations', 'spare_part_transfers', 'car_breakdowns', 'idle_project_equipment', 'financial_support', 'maintenance_deviations', 'rental_equipment', 'registration_amendments', 'car_regulatory_documents', 'equipment_repairs'] as $extraKey) {
            if (isset($summary['navigation_extras'][$extraKey])) {
                $moduleCounts[$extraKey] = $summary['navigation_extras'][$extraKey];
            }
        }

        return [
            'total_active_deviations' => $summary['kpis']['total_active_deviations'],
            'total_critical_alerts' => $summary['kpis']['total_critical_alerts'],
            'module_counts' => $moduleCounts,
        ];
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSummary(): array
    {
        $today = today();
        $stoppageCriticalCutoff = $today->copy()->subDays(BreakdownDriverStoppage::CRITICAL_IDLE_DAYS_THRESHOLD);
        $unassignedCriticalCutoff = $today->copy()->subDays(UnassignedDriver::CRITICAL_IDLE_DAYS_THRESHOLD);
        $stoppageMediumCutoff = $today->copy()->subDays(3);

        // 1. Ownership Transfers
        $transfersTotal = OwnershipTransfer::query()->count();
        $transfersActive = OwnershipTransfer::query()->active()->count();
        $transfersCritical = OwnershipTransfer::query()->critical()->count();
        $transfersNonCritical = max(0, $transfersActive - $transfersCritical);

        // 2. Breakdown Driver Stoppages
        $stoppagesTotal = BreakdownDriverStoppage::query()->count();
        $stoppagesActive = BreakdownDriverStoppage::query()->active()->count();
        $stoppagesCritical = BreakdownDriverStoppage::query()->critical()->count();
        $stoppagesMedium = BreakdownDriverStoppage::query()
            ->active()
            ->whereDate('stoppage_start_date', '>', $stoppageCriticalCutoff)
            ->whereDate('stoppage_start_date', '<=', $stoppageMediumCutoff)
            ->count();
        $stoppagesMinor = max(0, $stoppagesActive - $stoppagesCritical - $stoppagesMedium);

        $totalIdleDriverDays = (int) BreakdownDriverStoppage::query()
            ->active()
            ->get(['stoppage_start_date'])
            ->sum(static fn (BreakdownDriverStoppage $stoppage): int => $stoppage->idle_days);

        // 3. Unassigned Drivers
        $unassignedTotal = UnassignedDriver::query()->count();
        $unassignedActive = UnassignedDriver::query()->active()->count();
        $unassignedCritical = UnassignedDriver::query()->critical()->count();
        $unassignedMedium = UnassignedDriver::query()
            ->where('status', UnassignedDriverStatus::Ready->value)
            ->whereDate('unassigned_since', '>', $unassignedCriticalCutoff)
            ->whereDate('license_expiry', '>=', $today)
            ->count();
        $unassignedMinor = max(0, $unassignedActive - $unassignedCritical - $unassignedMedium);

        // 4. Equipment Breakdowns
        $breakdownsTotal = EquipmentBreakdown::query()->count();
        $breakdownsActive = EquipmentBreakdown::query()->active()->count();
        $breakdownsCritical = EquipmentBreakdown::query()->critical()->count();
        $breakdownsMedium = EquipmentBreakdown::query()
            ->active()
            ->where('severity', BreakdownSeverity::Medium->value)
            ->count();
        $breakdownsMinor = EquipmentBreakdown::query()
            ->active()
            ->where('severity', BreakdownSeverity::Minor->value)
            ->count();
        $sparePartsDelays = EquipmentBreakdown::query()->waitingParts()->count();
        $activeBreakdownCost = (float) EquipmentBreakdown::query()->active()->sum('estimated_cost');

        // 5. Regulatory Documents
        $documentsTotal = RegulatoryDocument::query()->count();
        $documentsActive = RegulatoryDocument::query()->deviations()->count();
        $documentsCritical = RegulatoryDocument::query()->critical()->count();
        $documentsExpiringSoon = RegulatoryDocument::query()->expiringSoon()->count();
        $expiredPeriodicInspections = RegulatoryDocument::query()->expiredPeriodicInspections()->count();
        $periodicInspectionTotal = RegulatoryDocument::query()
            ->where('document_type', 'فحص دوري')
            ->count();
        $expiringSoonPeriodicInspections = RegulatoryDocument::query()
            ->where('document_type', 'فحص دوري')
            ->where('compliance_status', ComplianceStatus::ExpiringSoon->value)
            ->count();
        $expiredOperatingCards = RegulatoryDocument::query()->expiredOperatingCards()->count();
        $operatingCardsTotal = RegulatoryDocument::query()
            ->where('document_type', 'كرت تشغيل')
            ->count();
        $expiringSoonOperatingCards = RegulatoryDocument::query()
            ->where('document_type', 'كرت تشغيل')
            ->where('compliance_status', ComplianceStatus::ExpiringSoon->value)
            ->count();
        $expiredRegistrations = RegulatoryDocument::query()->expiredRegistrations()->count();
        $registrationsTotal = RegulatoryDocument::query()
            ->where('document_type', 'استمارة')
            ->count();
        $expiringSoonRegistrations = RegulatoryDocument::query()
            ->where('document_type', 'استمارة')
            ->where('compliance_status', ComplianceStatus::ExpiringSoon->value)
            ->count();
        $expiredInsurances = RegulatoryDocument::query()->expiredInsurances()->count();
        $regulatoryRenewalCost = (float) RegulatoryDocument::query()->deviations()->sum('renewal_cost');

        // 6. Transport Violations
        $violationsTotal = TransportViolation::query()->count();
        $violationsAmount = (float) TransportViolation::query()->sum('amount');
        $violationsPending = TransportViolation::query()->pendingObjection()->count();
        $violationsByYear = TransportViolation::query()
            ->get(['violation_date', 'amount'])
            ->groupBy(static fn (TransportViolation $v): string => $v->violation_date?->format('Y') ?? 'غير محدد')
            ->sortKeys()
            ->map(static fn ($group, string $year): array => [
                'year' => $year,
                'count' => $group->count(),
                'amount' => (float) $group->sum('amount'),
            ])
            ->values()
            ->all();

        // 7. Spare Part Transfers
        $sparePartTransfersTotal = SparePartTransfer::query()->count();
        $sparePartTransfersUnknown = SparePartTransfer::query()->unknownSource()->count();

        // 8. Car & Bus Breakdowns
        $carBreakdownsTotal = CarBreakdown::query()->count();
        $carBreakdownsCarsTotal = CarBreakdown::query()->cars()->count();
        $carBreakdownsBusesTotal = CarBreakdown::query()->buses()->count();
        $carBreakdownsMajor = CarBreakdown::query()->majorMechanical()->count();

        // 9. Idle Project Equipment
        $idleProjectEquipmentTotal = IdleProjectEquipment::query()->count();
        $idleProjectEquipmentHigh = IdleProjectEquipment::query()->highIdleDays(7)->count();

        // 10. Financial Support
        $financialSupportTotal = FinancialSupportTransfer::query()->count();
        $financialSupportUnderRepair = FinancialSupportTransfer::query()->underRepair()->count();
        $financialSupportSummary = app(FinancialSupportService::class)->dashboardTableSummary();

        // 11. Custom Editable Executive Dashboard Metrics
        $registrationAmendmentRaw = DashboardMetric::getValue(DashboardMetric::KEY_REGISTRATION_AMENDMENT, '0');
        $registrationAmendmentDisplay = is_numeric($registrationAmendmentRaw)
            ? number_format((float) $registrationAmendmentRaw)
            : $registrationAmendmentRaw;
        $dieselControlRaw = DashboardMetric::getValue(DashboardMetric::KEY_DIESEL_CONTROL, 'لا يوجد');
        $carsExpiredInspectionRaw = DashboardMetric::getValue(DashboardMetric::KEY_CARS_EXPIRED_INSPECTION, '0');
        $carsExpiredInspectionDisplay = is_numeric($carsExpiredInspectionRaw)
            ? number_format((float) $carsExpiredInspectionRaw)
            : $carsExpiredInspectionRaw;

        $carsExpiredRegistrationsRaw = DashboardMetric::getValue(DashboardMetric::KEY_CARS_EXPIRED_REGISTRATIONS, '0');
        $carsExpiredRegistrationsDisplay = is_numeric($carsExpiredRegistrationsRaw)
            ? number_format((float) $carsExpiredRegistrationsRaw)
            : $carsExpiredRegistrationsRaw;

        $carsExpiredInsurancesRaw = DashboardMetric::getValue(DashboardMetric::KEY_CARS_EXPIRED_INSURANCES, '0');
        $carsExpiredInsurancesDisplay = is_numeric($carsExpiredInsurancesRaw)
            ? number_format((float) $carsExpiredInsurancesRaw)
            : $carsExpiredInsurancesRaw;

        $highOilConsumptionRaw = DashboardMetric::getValue(DashboardMetric::KEY_HIGH_OIL_CONSUMPTION, '0');
        $highOilConsumptionDisplay = is_numeric($highOilConsumptionRaw)
            ? number_format((float) $highOilConsumptionRaw)
            : $highOilConsumptionRaw;

        $totalRentalEquipmentRaw = DashboardMetric::getValue(DashboardMetric::KEY_TOTAL_RENTAL_EQUIPMENT, '0');
        $totalRentalEquipmentDisplay = is_numeric($totalRentalEquipmentRaw)
            ? number_format((float) $totalRentalEquipmentRaw)
            : $totalRentalEquipmentRaw;

        // 12. Maintenance Deviations
        $maintenanceSummary = app(MaintenanceDeviationService::class)->summaryAverages();

        // 13. Rental Equipment
        $rentalEquipmentTotal = RentalEquipment::query()->count();
        $rentalEquipmentAmount = (float) RentalEquipment::query()->sum('rental_amount');

        // 14. Registration Amendments
        $registrationAmendmentsTotal = RegistrationAmendment::query()->count();

        // 15. Car Regulatory Documents (Periodic Inspection live breakdown: Total, Expired, Expiring < 30 days)
        $carRegCounts = CarRegulatoryDocument::query()
            ->selectRaw('document_type, COUNT(*) as total_rows')
            ->groupBy('document_type')
            ->pluck('total_rows', 'document_type');

        $carRegStatusBreakdown = static function (string $docType) use ($today): array {
            $rows = CarRegulatoryDocument::query()
                ->where('document_type', $docType)
                ->get(['expiry_date', 'status_label']);

            $total = $rows->count();
            $expired = 0;
            $expiringSoon = 0;

            foreach ($rows as $carRow) {
                $statusLabel = trim((string) ($carRow->status_label ?? ''));
                if ($carRow->expiry_date !== null) {
                    $daysRemaining = (int) $today->diffInDays($carRow->expiry_date->copy()->startOfDay(), false);
                    if ($daysRemaining < 0) {
                        $expired++;
                    } elseif ($daysRemaining <= 30) {
                        $expiringSoon++;
                    }
                } else {
                    if (str_contains($statusLabel, 'ساري') || str_contains($statusLabel, 'جديد')) {
                        continue;
                    }
                    if (str_contains($statusLabel, 'قارب') || str_contains($statusLabel, '30')) {
                        $expiringSoon++;
                    } else {
                        $expired++;
                    }
                }
            }

            return ['total' => $total, 'expired' => $expired, 'expiring_soon' => $expiringSoon];
        };

        $carInspectionStats = $carRegStatusBreakdown(CarRegulatoryDocument::TYPE_INSPECTION);
        $carInspectionTotal = $carInspectionStats['total'];
        $carInspectionExpired = $carInspectionStats['expired'];
        $carInspectionExpiringSoon = $carInspectionStats['expiring_soon'];

        $carRegistrationStats = $carRegStatusBreakdown(CarRegulatoryDocument::TYPE_REGISTRATION);
        $carRegistrationTotal = $carRegistrationStats['total'];
        $carRegistrationExpired = $carRegistrationStats['expired'];
        $carRegistrationExpiringSoon = $carRegistrationStats['expiring_soon'];
        $carRegExpiredInspections = (int) ($carRegCounts->get(CarRegulatoryDocument::TYPE_INSPECTION) ?? 0);
        $carRegExpiredRegistrations = (int) ($carRegCounts->get(CarRegulatoryDocument::TYPE_REGISTRATION) ?? 0);
        $carRegExpiredOperatingCards = (int) ($carRegCounts->get('كرت تشغيل') ?? 0);
        $carRegExpiredInsurances = (int) ($carRegCounts->get(CarRegulatoryDocument::TYPE_INSURANCE) ?? 0);
        $carRegTotal = (int) $carRegCounts->sum();

        // 16. Accidents & Insurance Claims
        $unclosedAccidentRows = AccidentClaim::query()
            ->unclosed()
            ->selectRaw('record_type, COUNT(*) as total_rows')
            ->groupBy('record_type')
            ->pluck('total_rows', 'record_type');

        $unclosedCarAccidentsCount = (int) ($unclosedAccidentRows->get(AccidentClaim::TYPE_CAR_ACCIDENT) ?? 0)
            + (int) ($unclosedAccidentRows->get(AccidentClaim::TYPE_ACCIDENT) ?? 0);
        $unclosedEquipmentAccidentsCount = (int) ($unclosedAccidentRows->get(AccidentClaim::TYPE_EQUIPMENT_ACCIDENT) ?? 0);
        $unclosedInvestigationsCount = (int) ($unclosedAccidentRows->get(AccidentClaim::TYPE_INVESTIGATION) ?? 0);
        $unclosedAccidentsCount = $unclosedCarAccidentsCount + $unclosedEquipmentAccidentsCount + $unclosedInvestigationsCount;

        $unrecoveredInsuranceAmount = (float) AccidentClaim::query()
            ->where('record_type', AccidentClaim::TYPE_INSURANCE_CLAIM)
            ->where(function ($query): void {
                $query->whereNull('claim_status')
                    ->orWhere(function ($sub): void {
                        $sub->where('claim_status', 'not like', '%مغلق%')
                            ->where('claim_status', 'not like', '%تم التعويض%')
                            ->where('claim_status', 'not like', '%تم الإغلاق%')
                            ->where('claim_status', 'not like', '%تم الاغلاق%');
                    });
            })
            ->get(['estimated_cost', 'compensation_amount'])
            ->sum(static fn (AccidentClaim $claim): float => max(0.0, (float) $claim->estimated_cost - (float) $claim->compensation_amount));

        $totalActiveDeviations = $transfersActive
            + $stoppagesActive
            + $unassignedActive
            + $breakdownsActive
            + $documentsActive;

        $totalCriticalAlerts = $transfersCritical
            + $stoppagesCritical
            + $unassignedCritical
            + $breakdownsCritical
            + $documentsCritical;

        $totalMediumAlerts = $transfersNonCritical
            + $stoppagesMedium
            + $unassignedMedium
            + $breakdownsMedium
            + $documentsExpiringSoon;

        $totalMinorAlerts = $stoppagesMinor + $unassignedMinor + $breakdownsMinor;

        $modules = [
            $this->makeModuleCard(
                key: 'ownership_transfers',
                title: 'نقل ملكيات المعدات',
                shortTitle: 'نقل الملكيات',
                subtitle: 'طلبات النقل المعلقة والمتأخرة عن الموعد',
                route: 'ownership-transfers.index',
                routeParams: $transfersCritical > 0 ? ['status' => OwnershipTransferStatus::Delayed->value] : ($transfersActive > 0 ? ['focus' => 'active'] : []),
                activeCount: $transfersActive,
                criticalCount: $transfersCritical,
                totalCount: $transfersTotal,
                criticalLabel: 'متأخرة عن الموعد',
                accent: 'indigo',
            ),
            $this->makeModuleCard(
                key: 'breakdown_driver_stoppages',
                title: 'سائقين متوقفين على أعطال',
                shortTitle: 'سائقين متوقفين',
                subtitle: 'سائقون بانتظار إصلاح معداتهم المعطلة',
                route: 'breakdown-stoppages.index',
                routeParams: $stoppagesCritical > 0 ? ['focus' => 'critical'] : ($stoppagesActive > 0 ? ['status' => 'waiting'] : []),
                activeCount: $stoppagesActive,
                criticalCount: $stoppagesCritical,
                totalCount: $stoppagesTotal,
                criticalLabel: 'توقف 7 أيام فأكثر',
                accent: 'rose',
            ),
            $this->makeModuleCard(
                key: 'unassigned_drivers',
                title: 'سائقين بدون معدات',
                shortTitle: 'بدون معدات',
                subtitle: 'سائقون جاهزون أو تحت التقييم بلا تكليف',
                route: 'unassigned-drivers.index',
                routeParams: $unassignedCritical > 0 ? ['focus' => 'critical'] : ($unassignedActive > 0 ? ['status' => UnassignedDriverStatus::Ready->value] : []),
                activeCount: $unassignedActive,
                criticalCount: $unassignedCritical,
                totalCount: $unassignedTotal,
                criticalLabel: 'خمول +14 يوماً أو رخصة منتهية',
                accent: 'amber',
            ),
            $this->makeModuleCard(
                key: 'equipment_breakdowns',
                title: 'معدات متعطلة بالورش',
                shortTitle: 'معدات متعطلة بالورش',
                subtitle: 'معدات قيد الإصلاح أو بانتظار قطع الغيار',
                route: 'equipment-breakdowns.index',
                routeParams: $breakdownsCritical > 0 ? ['severity' => BreakdownSeverity::Critical->value, 'focus' => 'active'] : ($breakdownsActive > 0 ? ['focus' => 'active'] : []),
                activeCount: $breakdownsActive,
                criticalCount: $breakdownsCritical,
                totalCount: $breakdownsTotal,
                criticalLabel: 'أعطال ذات خطورة حرجة',
                accent: 'sky',
            ),
            $this->makeModuleCard(
                key: 'regulatory_documents',
                title: 'الأوراق النظامية',
                shortTitle: 'الأوراق النظامية',
                subtitle: 'وثائق منتهية أو مفقودة أو قاربت على الانتهاء',
                route: 'regulatory-documents.index',
                routeParams: $documentsCritical > 0 ? ['focus' => 'critical'] : ($documentsActive > 0 ? ['compliance_status' => ComplianceStatus::ExpiringSoon->value] : []),
                activeCount: $documentsActive,
                criticalCount: $documentsCritical,
                totalCount: $documentsTotal,
                criticalLabel: 'منتهية أو مفقودة',
                accent: 'emerald',
            ),
        ];

        $executiveCards = [
            [
                'key' => 'stopped_drivers_status',
                'title' => 'موقف السائقين المتوقفين',
                'route' => 'breakdown-stoppages.index',
                'span' => 'sm:col-span-2 lg:col-span-4',
                'wide' => true,
                'cells' => [
                    [
                        'label' => 'إجمالي السائقين المتوقفين على أعطال المعدات',
                        'value' => number_format($stoppagesTotal),
                        'color' => 'text-purple-700',
                        'tinted' => false,
                        'route' => 'breakdown-stoppages.index',
                        'params' => [],
                    ],
                    [
                        'label' => 'إجمالي السائقين المتوقفين بدون معدات',
                        'value' => number_format($unassignedTotal),
                        'color' => 'text-amber-600',
                        'tinted' => false,
                        'route' => 'unassigned-drivers.index',
                        'params' => [],
                    ],
                ],
            ],
            [
                'key' => 'workshop_breakdowns_status',
                'title' => 'موقف الأعطال بالورش',
                'route' => 'equipment-breakdowns.index',
                'span' => 'sm:col-span-2 lg:col-span-6',
                'triple' => true,
                'wide' => true,
                'cells' => [
                    [
                        'label' => 'معدات متعطلة',
                        'value' => number_format($breakdownsTotal),
                        'color' => 'text-rose-600',
                        'tinted' => false,
                        'route' => 'equipment-breakdowns.index',
                        'params' => [],
                    ],
                    [
                        'label' => 'سيارات متعطلة',
                        'value' => number_format($carBreakdownsCarsTotal),
                        'color' => 'text-blue-600',
                        'tinted' => false,
                        'route' => 'car-breakdowns.index',
                        'params' => ['vehicle_category' => CarBreakdown::CATEGORY_CAR],
                    ],
                    [
                        'label' => 'باصات متعطلة',
                        'value' => number_format($carBreakdownsBusesTotal),
                        'color' => 'text-purple-700',
                        'tinted' => false,
                        'route' => 'car-breakdowns.index',
                        'params' => ['vehicle_category' => CarBreakdown::CATEGORY_BUS],
                    ],
                ],
            ],
            [
                'key' => 'total_project_rental_equipment',
                'title' => 'إجمالي معدات الإيجار بالمشاريع',
                'route' => 'rental-equipment.index',
                'span' => 'lg:col-span-3',
                'compact_two' => true,
                'cells' => [
                    ['label' => 'إجمالي معدات الإيجار', 'value' => number_format($rentalEquipmentTotal), 'color' => 'text-blue-600', 'tinted' => false, 'params' => []],
                    ['label' => 'إجمالي مبالغ الإيجار', 'value' => number_format($rentalEquipmentAmount, 0), 'color' => 'text-emerald-600', 'tinted' => true, 'params' => []],
                ],
            ],
            [
                'key' => 'maintenance_deviations',
                'title' => 'انحراف الصيانات',
                'route' => 'maintenance-deviations.index',
                'span' => 'lg:col-span-3',
                'compact_two' => true,
                'cells' => [
                    ['label' => 'الصيانة العادية', 'value' => $maintenanceSummary['daily_deviation_rate'].'%', 'color' => 'text-blue-600', 'tinted' => false, 'params' => []],
                    ['label' => 'الصيانة الوقائية', 'value' => $maintenanceSummary['preventive_deviation_rate'].'%', 'color' => 'text-rose-600', 'tinted' => true, 'params' => []],
                ],
            ],
            [
                'key' => 'ownership_transfers',
                'title' => 'معدات تحتاج إلى نقل ملكية',
                'route' => 'ownership-transfers.index',
                'span' => 'lg:col-span-3',
                'cells' => [
                    ['label' => 'إجمالي العدد', 'value' => number_format($transfersTotal), 'color' => 'text-blue-600', 'tinted' => false, 'params' => []],
                ],
            ],
            [
                'key' => 'idle_project_equipment',
                'title' => 'معدات بدون عمل فعلي بالمشاريع',
                'route' => 'idle-project-equipment.index',
                'span' => 'lg:col-span-3',
                'cells' => [
                    ['label' => 'إجمالي العدد', 'value' => number_format($idleProjectEquipmentTotal), 'color' => 'text-purple-700', 'tinted' => false, 'params' => []],
                ],
            ],
            [
                'key' => 'registration_amendment_needed',
                'title' => 'معدات تحتاج إلى تعديل استمارة',
                'route' => 'registration-amendments.index',
                'span' => 'lg:col-span-3',
                'cells' => [
                    ['label' => 'إجمالي العدد', 'value' => number_format($registrationAmendmentsTotal), 'color' => 'text-amber-600', 'tinted' => false, 'params' => []],
                ],
            ],
            [
                'key' => 'accidents_and_insurance_status',
                'title' => 'حوادث وتحقيقات لم تغلق',
                'route' => 'accident-claims.index',
                'span' => 'lg:col-span-3',
                'four_cols' => true,
                'compact_two' => true,
                'cells' => [
                    [
                        'label' => 'حوادث سيارات',
                        'value' => number_format($unclosedCarAccidentsCount),
                        'color' => 'text-rose-600',
                        'tinted' => false,
                        'route' => 'accident-claims.index',
                        'params' => ['record_type' => AccidentClaim::TYPE_CAR_ACCIDENT],
                    ],
                    [
                        'label' => 'حوادث معدات',
                        'value' => number_format($unclosedEquipmentAccidentsCount),
                        'color' => 'text-blue-600',
                        'tinted' => false,
                        'route' => 'accident-claims.index',
                        'params' => ['record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT],
                    ],
                    [
                        'label' => 'تحقيقات',
                        'value' => number_format($unclosedInvestigationsCount),
                        'color' => 'text-purple-700',
                        'tinted' => false,
                        'route' => 'accident-claims.index',
                        'params' => ['record_type' => AccidentClaim::TYPE_INVESTIGATION],
                    ],
                ],
            ],
            [
                'key' => 'spare_part_transfers',
                'title' => 'نقل قطع غيار بدون تعميد الإدارة',
                'route' => 'spare-part-transfers.index',
                'span' => 'lg:col-span-3',
                'cells' => [
                    ['label' => 'إجمالي العدد', 'value' => number_format($sparePartTransfersTotal), 'color' => 'text-slate-950', 'tinted' => false, 'params' => []],
                ],
            ],
            [
                'key' => 'diesel_consumption_control',
                'title' => 'معدلات استهلاك الديزل والرقابة على الصرف',
                'route' => 'dashboard',
                'span' => 'lg:col-span-3',
                'editable' => true,
                'metric_key' => DashboardMetric::KEY_DIESEL_CONTROL,
                'raw_value' => $dieselControlRaw,
                'cells' => [
                    ['label' => 'إجمالي العدد', 'value' => $dieselControlRaw, 'color' => 'text-emerald-600', 'tinted' => false, 'params' => []],
                ],
            ],
            [
                'key' => 'high_oil_consumption_equipment',
                'title' => 'تزويد زيوت للمعدات الذي صرفها عالي',
                'route' => 'dashboard',
                'span' => 'lg:col-span-3',
                'editable' => true,
                'metric_key' => DashboardMetric::KEY_HIGH_OIL_CONSUMPTION,
                'raw_value' => $highOilConsumptionRaw,
                'cells' => [
                    ['label' => 'إجمالي العدد', 'value' => $highOilConsumptionDisplay, 'color' => 'text-amber-600', 'tinted' => false, 'params' => []],
                ],
            ],
        ];

        $transportViolationYearCards = [];
        if (count($violationsByYear) > 0) {
            foreach ($violationsByYear as $yearRow) {
                $yearLabel = (string) $yearRow['year'];
                $transportViolationYearCards[] = [
                    'key' => 'transport_violations_'.$yearLabel,
                    'year' => $yearLabel,
                    'title' => 'مخالفات وزارة النقل '.$yearLabel,
                    'route' => 'transport-violations.index',
                    'route_params' => ['year' => $yearLabel],
                    'cells' => [
                        [
                            'label' => 'إجمالي المخالفات',
                            'value' => number_format((int) $yearRow['count']),
                            'color' => 'text-rose-600',
                            'tinted' => false,
                            'params' => ['year' => $yearLabel],
                        ],
                        [
                            'label' => 'قيمة المخالفات (ر.س)',
                            'value' => number_format((float) $yearRow['amount'], 0),
                            'color' => 'text-emerald-600',
                            'tinted' => true,
                            'params' => ['year' => $yearLabel],
                        ],
                    ],
                ];
            }

            $transportViolationYearCards[] = [
                'key' => 'transport_violations_total',
                'year' => 'الإجمالي',
                'is_total' => true,
                'title' => 'إجمالي مخالفات وزارة النقل',
                'route' => 'transport-violations.index',
                'route_params' => [],
                'cells' => [
                    [
                        'label' => 'إجمالي المخالفات',
                        'value' => number_format($violationsTotal),
                        'color' => 'text-rose-600',
                        'tinted' => false,
                        'params' => [],
                    ],
                    [
                        'label' => 'إجمالي القيمة (ر.س)',
                        'value' => number_format($violationsAmount, 0),
                        'color' => 'text-emerald-600',
                        'tinted' => true,
                        'params' => [],
                    ],
                ],
            ];
        } else {
            $transportViolationYearCards[] = [
                'key' => 'transport_violations',
                'year' => '',
                'title' => 'مخالفات وزارة النقل',
                'route' => 'transport-violations.index',
                'route_params' => [],
                'cells' => [
                    ['label' => 'إجمالي المخالفات', 'value' => '0', 'color' => 'text-rose-600', 'tinted' => false, 'params' => []],
                    ['label' => 'قيمة المخالفات (ر.س)', 'value' => '0', 'color' => 'text-emerald-600', 'tinted' => true, 'params' => []],
                ],
            ];
        }

        // Live Workforce & Fleet Summary Strip (above Transport Violations)
        $companyEquipmentTotal = EquipmentDistribution::query()->count();

        $activeDriversBase = Driver::query()->where('staff_category', Driver::CATEGORY_DRIVER);
        $companySponsorDrivers = (clone $activeDriversBase)
            ->where(static function ($q): void {
                $q->where('sponsor', 'like', '%شرك%');
            })
            ->count();
        $totalActiveDrivers = (clone $activeDriversBase)->count();
        $externalLaborDrivers = max(0, $totalActiveDrivers - $companySponsorDrivers);

        $onLeaveDriversCount = Driver::query()
            ->where('staff_category', Driver::CATEGORY_ON_LEAVE_DRIVER)
            ->count();

        $workshopStaffBase = Driver::query()->where('staff_category', Driver::CATEGORY_WORKSHOP_STAFF);
        $workshopStaffTotal = (clone $workshopStaffBase)->count();
        $workshopStaffOnLeave = (clone $workshopStaffBase)
            ->where(static function ($q): void {
                $q->where('status', 'like', '%مجاز%')
                    ->orWhere('status', 'like', '%إجاز%')
                    ->orWhere('status', 'like', '%اجاز%')
                    ->orWhere('notes', 'like', '%مجاز%')
                    ->orWhere('notes', 'like', '%إجاز%')
                    ->orWhere('notes', 'like', '%اجاز%');
            })
            ->count();
        $workshopStaffOnDuty = max(0, $workshopStaffTotal - $workshopStaffOnLeave);

        $driverNeedEquation = app(DriverService::class)->driverNeedEquation();

        $workforceFleetStrip = [
            [
                'label' => 'إجمالي معدات الشركة',
                'value' => number_format($companyEquipmentTotal),
                'color' => 'text-slate-950',
                'route' => 'equipment-distributions.index',
                'params' => [],
            ],
            [
                'label' => 'إجمالي السائقين على رأس العمل كفالة الشركة',
                'value' => number_format($companySponsorDrivers),
                'color' => 'text-blue-700',
                'route' => 'drivers.index',
                'params' => ['view' => 'table', 'sponsorship_type' => 'company'],
            ],
            [
                'label' => 'إجمالي السائقين على رأس العمل عمالة خارجية',
                'value' => number_format($externalLaborDrivers),
                'color' => 'text-purple-700',
                'route' => 'drivers.index',
                'params' => ['view' => 'table', 'sponsorship_type' => 'external'],
            ],
            [
                'label' => 'معادلة احتياج السائقين',
                'value' => number_format((float) ($driverNeedEquation['overall_coverage_rate'] ?? 0), 1).'%',
                'featured' => true,
                'color' => 'text-indigo-900',
                'route' => 'drivers.index',
                'params' => ['view' => 'driver_need_equation'],
            ],
            [
                'label' => 'سائقين مجازين',
                'value' => number_format($onLeaveDriversCount),
                'color' => 'text-rose-600',
                'route' => 'drivers.index',
                'params' => ['view' => 'on_leave_drivers'],
            ],
            [
                'label' => 'عمالة الورش على رأس العمل',
                'value' => number_format($workshopStaffOnDuty),
                'color' => 'text-emerald-700',
                'route' => 'drivers.index',
                'params' => ['view' => 'workshop_staff', 'duty_state' => 'on_duty'],
            ],
            [
                'label' => 'عمالة الورش مجازين',
                'value' => number_format($workshopStaffOnLeave),
                'color' => 'text-amber-600',
                'route' => 'drivers.index',
                'params' => ['view' => 'workshop_staff', 'duty_state' => 'on_leave'],
            ],
        ];

        $regulatoryCombinedStrip = [
            [
                'key' => 'periodic_inspection',
                'title' => 'موقف الفحص الدوري للمعدات',
                'badge' => 'فحص دوري',
                'cols' => 3,
                'bar' => 'bg-rose-600',
                'border' => 'border-rose-700',
                'header' => 'bg-rose-950 text-white',
                'color' => 'text-rose-600',
                'sub_boxes' => [
                    [
                        'label' => 'إجمالي المعدات مستحقة الفحص',
                        'value' => number_format($periodicInspectionTotal),
                        'tone' => 'neutral',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'فحص دوري',
                        ],
                    ],
                    [
                        'label' => 'فحص منتهي',
                        'value' => number_format($expiredPeriodicInspections),
                        'tone' => 'danger',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'فحص دوري',
                            'compliance_status' => ComplianceStatus::Expired->value,
                        ],
                    ],
                    [
                        'label' => 'باقي أقل من 30 يوم للانتهاء',
                        'value' => number_format($expiringSoonPeriodicInspections),
                        'tone' => 'warning',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'فحص دوري',
                            'compliance_status' => ComplianceStatus::ExpiringSoon->value,
                        ],
                    ],
                ],
            ],
            [
                'key' => 'car_periodic_inspection',
                'title' => 'موقف الفحص الدوري للسيارات والباصات',
                'badge' => 'فحص دوري',
                'cols' => 3,
                'bar' => 'bg-sky-600',
                'border' => 'border-sky-700',
                'header' => 'bg-sky-950 text-white',
                'color' => 'text-sky-700',
                'sub_boxes' => [
                    [
                        'label' => 'الإجمالي',
                        'value' => number_format($carInspectionTotal),
                        'tone' => 'neutral',
                        'route' => 'car-regulatory-documents.index',
                        'params' => ['document_type' => CarRegulatoryDocument::TYPE_INSPECTION],
                    ],
                    [
                        'label' => 'فحص منتهي',
                        'value' => number_format($carInspectionExpired),
                        'tone' => 'danger',
                        'route' => 'car-regulatory-documents.index',
                        'params' => [
                            'document_type' => CarRegulatoryDocument::TYPE_INSPECTION,
                            'expiry_status' => 'expired',
                        ],
                    ],
                    [
                        'label' => 'باقي أقل من 30 يوم للانتهاء',
                        'value' => number_format($carInspectionExpiringSoon),
                        'tone' => 'warning',
                        'route' => 'car-regulatory-documents.index',
                        'params' => [
                            'document_type' => CarRegulatoryDocument::TYPE_INSPECTION,
                            'expiry_status' => 'expiring_soon',
                        ],
                    ],
                ],
            ],
            [
                'key' => 'registrations',
                'title' => 'موقف استمارات المعدات',
                'badge' => 'استمارات',
                'cols' => 3,
                'bar' => 'bg-purple-600',
                'border' => 'border-purple-700',
                'header' => 'bg-purple-950 text-white',
                'color' => 'text-purple-700',
                'sub_boxes' => [
                    [
                        'label' => 'إجمالي المعدات المستحقة',
                        'value' => number_format($registrationsTotal),
                        'tone' => 'neutral',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'استمارة',
                        ],
                    ],
                    [
                        'label' => 'استمارات منتهية',
                        'value' => number_format($expiredRegistrations),
                        'tone' => 'danger',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'استمارة',
                            'compliance_status' => ComplianceStatus::Expired->value,
                        ],
                    ],
                    [
                        'label' => 'متبقي أقل من 30 يوم للانتهاء',
                        'value' => number_format($expiringSoonRegistrations),
                        'tone' => 'warning',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'استمارة',
                            'compliance_status' => ComplianceStatus::ExpiringSoon->value,
                        ],
                    ],
                ],
            ],
            [
                'key' => 'car_registrations',
                'title' => 'موقف استمارات السيارات الصغيرة والباصات',
                'badge' => 'استمارات',
                'cols' => 3,
                'bar' => 'bg-sky-600',
                'border' => 'border-sky-700',
                'header' => 'bg-sky-950 text-white',
                'color' => 'text-sky-700',
                'sub_boxes' => [
                    [
                        'label' => 'الإجمالي',
                        'value' => number_format($carRegistrationTotal),
                        'tone' => 'neutral',
                        'route' => 'car-regulatory-documents.index',
                        'params' => ['document_type' => CarRegulatoryDocument::TYPE_REGISTRATION],
                    ],
                    [
                        'label' => 'استمارات منتهية',
                        'value' => number_format($carRegistrationExpired),
                        'tone' => 'danger',
                        'route' => 'car-regulatory-documents.index',
                        'params' => [
                            'document_type' => CarRegulatoryDocument::TYPE_REGISTRATION,
                            'expiry_status' => 'expired',
                        ],
                    ],
                    [
                        'label' => 'متبقي أقل من 30 يوم للانتهاء',
                        'value' => number_format($carRegistrationExpiringSoon),
                        'tone' => 'warning',
                        'route' => 'car-regulatory-documents.index',
                        'params' => [
                            'document_type' => CarRegulatoryDocument::TYPE_REGISTRATION,
                            'expiry_status' => 'expiring_soon',
                        ],
                    ],
                ],
            ],
            [
                'key' => 'operating_cards',
                'title' => 'موقف كروت تشغيل المعدات',
                'badge' => 'كروت تشغيل',
                'cols' => 3,
                'bar' => 'bg-amber-500',
                'border' => 'border-amber-600',
                'header' => 'bg-amber-900 text-white',
                'color' => 'text-amber-600',
                'sub_boxes' => [
                    [
                        'label' => 'إجمالي المعدات المستحقة',
                        'value' => number_format($operatingCardsTotal),
                        'tone' => 'neutral',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'كرت تشغيل',
                        ],
                    ],
                    [
                        'label' => 'كروت تشغيل منتهية',
                        'value' => number_format($expiredOperatingCards),
                        'tone' => 'danger',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'كرت تشغيل',
                            'compliance_status' => ComplianceStatus::Expired->value,
                        ],
                    ],
                    [
                        'label' => 'باقي أقل من 30 يوم للانتهاء',
                        'value' => number_format($expiringSoonOperatingCards),
                        'tone' => 'warning',
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'كرت تشغيل',
                            'compliance_status' => ComplianceStatus::ExpiringSoon->value,
                        ],
                    ],
                ],
            ],
            [
                'key' => 'insurances',
                'title' => 'تأمين منتهي',
                'bar' => 'bg-blue-600',
                'border' => 'border-blue-700',
                'header' => 'bg-blue-950 text-white',
                'color' => 'text-blue-700',
                'sub_boxes' => [
                    [
                        'label' => 'معدات',
                        'value' => number_format($expiredInsurances),
                        'route' => 'regulatory-documents.index',
                        'params' => [
                            'document_type' => 'تأمين',
                            'compliance_status' => ComplianceStatus::Expired->value,
                        ],
                    ],
                    [
                        'label' => 'سيارات وباصات',
                        'value' => number_format($carRegExpiredInsurances),
                        'route' => 'car-regulatory-documents.index',
                        'params' => ['document_type' => CarRegulatoryDocument::TYPE_INSURANCE],
                    ],
                ],
            ],
        ];

        // Canonical broken equipment types summary (cross-referenced with EquipmentDistribution)
        $distTypeByCode = [];
        foreach (EquipmentDistribution::query()->get(['equipment_code', 'equipment_type']) as $distRow) {
            $normCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $distRow->equipment_code)) ?? '');
            $typeLabel = trim((string) ($distRow->equipment_type ?? ''));
            if ($normCode !== '' && $typeLabel !== '') {
                $distTypeByCode[$normCode] = $typeLabel;
            }
        }

        $brokenTypeCounts = [];
        foreach (EquipmentBreakdown::query()->get(['equipment_code', 'equipment_name']) as $brkRow) {
            $normCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $brkRow->equipment_code)) ?? '');
            $canonicalType = $distTypeByCode[$normCode] ?? trim((string) ($brkRow->equipment_name ?? ''));
            if ($canonicalType === '') {
                $canonicalType = 'غير محدد';
            }
            $brokenTypeCounts[$canonicalType] = ($brokenTypeCounts[$canonicalType] ?? 0) + 1;
        }
        arsort($brokenTypeCounts);

        $brokenEquipmentTypeItems = [];
        foreach ($brokenTypeCounts as $typeName => $typeCount) {
            $brokenEquipmentTypeItems[] = [
                'type' => $typeName,
                'count' => (int) $typeCount,
                'route' => 'equipment-breakdowns.index',
                'params' => ['equipment_type' => $typeName],
            ];
        }

        return [
            'generated_at' => now()->format('Y-m-d H:i'),
            'kpis' => [
                'total_active_deviations' => $totalActiveDeviations,
                'total_critical_alerts' => $totalCriticalAlerts,
                'estimated_financial_exposure' => round($activeBreakdownCost + $regulatoryRenewalCost, 2),
                'spare_parts_delays' => $sparePartsDelays,
                'total_idle_driver_days' => $totalIdleDriverDays,
            ],
            'modules' => $modules,
            'executive_cards' => $executiveCards,
            'workforce_fleet_strip' => $workforceFleetStrip,
            'broken_equipment_types' => [
                'total' => array_sum($brokenTypeCounts),
                'types_count' => count($brokenEquipmentTypeItems),
                'items' => $brokenEquipmentTypeItems,
            ],
            'regulatory_combined_strip' => $regulatoryCombinedStrip,
            'transport_violation_year_cards' => $transportViolationYearCards,
            'financial_support_summary' => $financialSupportSummary,
            'charts' => [
                'by_module' => [
                    'labels' => array_column($modules, 'short_title'),
                    'active' => array_column($modules, 'active_count'),
                    'critical' => array_column($modules, 'critical_count'),
                ],
                'breakdowns_by_category' => $this->buildBreakdownsByCategoryChart(),
                'by_severity' => [
                    'labels' => ['حرج', 'متوسط', 'بسيط'],
                    'counts' => [$totalCriticalAlerts, $totalMediumAlerts, $totalMinorAlerts],
                    'colors' => ['#e11d48', '#f59e0b', '#0284c7'],
                ],
            ],
            'critical_feed' => $this->buildCriticalFeed(),
            'navigation_extras' => [
                'transport_violations' => [
                    'active' => $violationsTotal,
                    'critical' => $violationsPending,
                    'title' => 'مخالفات وزارة النقل',
                    'route' => 'transport-violations.index',
                    'route_params' => [],
                ],
                'spare_part_transfers' => [
                    'active' => $sparePartTransfersTotal,
                    'critical' => $sparePartTransfersUnknown,
                    'title' => 'نقل قطع غيار بدون تعميد الإدارة',
                    'route' => 'spare-part-transfers.index',
                    'route_params' => [],
                ],
                'car_breakdowns' => [
                    'active' => $carBreakdownsTotal,
                    'critical' => $carBreakdownsMajor,
                    'title' => 'السيارات المتعطلة بالورش',
                    'route' => 'car-breakdowns.index',
                    'route_params' => [],
                ],
                'idle_project_equipment' => [
                    'active' => $idleProjectEquipmentTotal,
                    'critical' => $idleProjectEquipmentHigh,
                    'title' => 'معدات بدون عمل فعلي بالمشاريع',
                    'route' => 'idle-project-equipment.index',
                    'route_params' => [],
                ],
                'financial_support' => [
                    'active' => $financialSupportTotal,
                    'critical' => $financialSupportUnderRepair,
                    'title' => 'الدعم المالي',
                    'route' => 'financial-support.index',
                    'route_params' => [],
                ],
                'maintenance_deviations' => [
                    'active' => $maintenanceSummary['total_days'],
                    'critical' => 0,
                    'title' => 'انحراف الصيانات',
                    'route' => 'maintenance-deviations.index',
                    'route_params' => [],
                ],
                'rental_equipment' => [
                    'active' => $rentalEquipmentTotal,
                    'critical' => 0,
                    'title' => 'معدات الإيجار',
                    'route' => 'rental-equipment.index',
                    'route_params' => [],
                ],
                'registration_amendments' => [
                    'active' => $registrationAmendmentsTotal,
                    'critical' => 0,
                    'title' => 'معدات تعديل استمارة',
                    'route' => 'registration-amendments.index',
                    'route_params' => [],
                ],
                'car_regulatory_documents' => [
                    'active' => $carRegTotal,
                    'critical' => $carRegTotal,
                    'title' => 'الأوراق النظامية للسيارات',
                    'route' => 'car-regulatory-documents.index',
                    'route_params' => [],
                ],
                'equipment_repairs' => [
                    'active' => EquipmentRepair::query()->count(),
                    'critical' => 0,
                    'title' => 'إصلاح المعدات والسيارات',
                    'route' => 'equipment-repairs.index',
                    'route_params' => [],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, string>  $routeParams
     * @return array{
     *     key: string,
     *     title: string,
     *     short_title: string,
     *     subtitle: string,
     *     route: string,
     *     route_params: array<string, string>,
     *     active_count: int,
     *     critical_count: int,
     *     total_count: int,
     *     status_level: string,
     *     status_label: string,
     *     critical_label: string,
     *     accent: string
     * }
     */
    protected function makeModuleCard(
        string $key,
        string $title,
        string $shortTitle,
        string $subtitle,
        string $route,
        array $routeParams,
        int $activeCount,
        int $criticalCount,
        int $totalCount,
        string $criticalLabel,
        string $accent,
    ): array {
        if ($criticalCount > 0) {
            $statusLevel = 'critical';
            $statusLabel = 'يتطلب تدخل عاجل';
        } elseif ($activeCount > 0) {
            $statusLevel = 'warning';
            $statusLabel = 'قيد المتابعة';
        } else {
            $statusLevel = 'healthy';
            $statusLabel = 'مستقر';
        }

        return [
            'key' => $key,
            'title' => $title,
            'short_title' => $shortTitle,
            'subtitle' => $subtitle,
            'route' => $route,
            'route_params' => $routeParams,
            'active_count' => $activeCount,
            'critical_count' => $criticalCount,
            'total_count' => $totalCount,
            'status_level' => $statusLevel,
            'status_label' => $statusLabel,
            'critical_label' => $criticalLabel,
            'accent' => $accent,
        ];
    }

    /**
     * @return array{labels: list<string>, counts: list<int>, colors: list<string>}
     */
    protected function buildBreakdownsByCategoryChart(): array
    {
        $countsByCategory = EquipmentBreakdown::query()
            ->active()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $labels = [];
        $counts = [];
        $colors = [];

        foreach (BreakdownCategory::cases() as $category) {
            $labels[] = $category->label();
            $counts[] = (int) ($countsByCategory[$category->value] ?? 0);
            $colors[] = $category->chartColor();
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
            'colors' => $colors,
        ];
    }

    /**
     * Aggregate top 10 highest-priority critical deviations across all 5 modules.
     *
     * @return list<array{
     *     module_key: string,
     *     module_label: string,
     *     identifier: string,
     *     title: string,
     *     detail: string,
     *     severity_label: string,
     *     severity_level: string,
     *     metric_label: string,
     *     priority_score: int,
     *     route: string,
     *     route_params: array<string, string>
     * }>
     */
    protected function buildCriticalFeed(): array
    {
        $items = [];

        // Critical equipment breakdowns
        EquipmentBreakdown::query()
            ->critical()
            ->orderBy('breakdown_date')
            ->limit(6)
            ->get()
            ->each(function (EquipmentBreakdown $breakdown) use (&$items): void {
                $downtime = $breakdown->downtime_days;
                $partsTag = $breakdown->spare_parts_delay ? ' • تأخر قطع غيار' : '';

                $items[] = [
                    'module_key' => 'equipment_breakdowns',
                    'module_label' => 'معدات متعطلة بالورش',
                    'identifier' => $breakdown->equipment_code ?: '—',
                    'title' => sprintf('عطل %s (%s)', $breakdown->category?->label() ?? '—', $breakdown->repair_status?->label() ?? '—'),
                    'detail' => ($breakdown->notes ?: 'عطل حرج يوقف تشغيل المعدة').$partsTag,
                    'severity_label' => $breakdown->severity?->label() ?? 'حرج',
                    'severity_level' => 'critical',
                    'metric_label' => sprintf('متوقفة منذ %d يوم', $downtime),
                    'priority_score' => 100 + $downtime + ($breakdown->spare_parts_delay ? 15 : 0),
                    'route' => 'equipment-breakdowns.index',
                    'route_params' => array_filter([
                        'search' => $breakdown->equipment_code,
                        'severity' => $breakdown->severity?->value,
                    ]),
                ];
            });

        // Expired & missing regulatory documents
        RegulatoryDocument::query()
            ->critical()
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 0 ELSE 1 END, expiry_date ASC')
            ->limit(6)
            ->get()
            ->each(function (RegulatoryDocument $document) use (&$items): void {
                $daysRemaining = $document->days_remaining;
                $isMissing = $document->compliance_status === ComplianceStatus::Missing;
                $overdueDays = $daysRemaining !== null ? abs(min(0, $daysRemaining)) : 30;

                $items[] = [
                    'module_key' => 'regulatory_documents',
                    'module_label' => 'الأوراق النظامية',
                    'identifier' => $document->entity_identifier ?: '—',
                    'title' => sprintf('%s — %s (%s)', $document->document_type ?: 'وثيقة', $document->compliance_status->label(), $document->entity_type?->label() ?? '—'),
                    'detail' => $document->document_number
                        ? sprintf('رقم الوثيقة: %s', $document->document_number)
                        : ($document->notes ?: 'وثيقة نظامية غير متوفرة أو منتهية الصلاحية'),
                    'severity_label' => 'حرج',
                    'severity_level' => 'critical',
                    'metric_label' => $isMissing
                        ? 'وثيقة مفقودة'
                        : sprintf('منتهية منذ %d يوم', $overdueDays),
                    'priority_score' => ($isMissing ? 110 : 95) + $overdueDays,
                    'route' => 'regulatory-documents.index',
                    'route_params' => array_filter([
                        'search' => $document->entity_identifier,
                        'compliance_status' => $document->compliance_status->value,
                    ]),
                ];
            });

        // Delayed or overdue ownership transfers
        OwnershipTransfer::query()
            ->critical()
            ->orderBy('expected_date')
            ->limit(6)
            ->get()
            ->each(function (OwnershipTransfer $transfer) use (&$items): void {
                $delayDays = $transfer->delay_days;

                $items[] = [
                    'module_key' => 'ownership_transfers',
                    'module_label' => 'نقل ملكيات المعدات',
                    'identifier' => $transfer->equipment_code ?: '—',
                    'title' => sprintf('%s (%s ← %s)', $transfer->equipment_type ?: 'معدة', $transfer->target_owner ?: '—', $transfer->current_owner ?: '—'),
                    'detail' => $transfer->blocker_reason ?: 'تجاوز الموعد المتوقع لإتمام نقل الملكية',
                    'severity_label' => $transfer->status === OwnershipTransferStatus::Delayed ? 'حرج' : 'متوسط',
                    'severity_level' => 'critical',
                    'metric_label' => sprintf('متأخر %d يوم', $delayDays),
                    'priority_score' => 85 + $delayDays,
                    'route' => 'ownership-transfers.index',
                    'route_params' => array_filter([
                        'search' => $transfer->equipment_code,
                        'status' => $transfer->status->value,
                    ]),
                ];
            });

        // Long-idle drivers waiting on breakdowns
        BreakdownDriverStoppage::query()
            ->critical()
            ->orderBy('stoppage_start_date')
            ->limit(6)
            ->get()
            ->each(function (BreakdownDriverStoppage $stoppage) use (&$items): void {
                $idleDays = $stoppage->idle_days;

                $items[] = [
                    'module_key' => 'breakdown_driver_stoppages',
                    'module_label' => 'سائقين متوقفين على أعطال',
                    'identifier' => $stoppage->employee_id ?: '—',
                    'title' => sprintf('%s — المعدة %s', $stoppage->driver_name ?: 'سائق', $stoppage->equipment_code ?: '—'),
                    'detail' => $stoppage->notes ?: sprintf('الحالة: %s', $stoppage->status->label()),
                    'severity_label' => 'حرج',
                    'severity_level' => 'critical',
                    'metric_label' => sprintf('متوقف %d يوم', $idleDays),
                    'priority_score' => 80 + $idleDays,
                    'route' => 'breakdown-stoppages.index',
                    'route_params' => array_filter([
                        'search' => $stoppage->employee_id,
                        'status' => $stoppage->status->value,
                    ]),
                ];
            });

        // Unassigned drivers idle >= 14 days or expired license
        UnassignedDriver::query()
            ->critical()
            ->orderBy('unassigned_since')
            ->limit(6)
            ->get()
            ->each(function (UnassignedDriver $driver) use (&$items): void {
                $idleDays = $driver->idle_duration_days;
                $licenseWarning = $driver->is_license_expired ? 'رخصة منتهية الصلاحية' : sprintf('خمول %d يوم', $idleDays);

                $items[] = [
                    'module_key' => 'unassigned_drivers',
                    'module_label' => 'سائقين بدون معدات',
                    'identifier' => $driver->employee_id ?: '—',
                    'title' => sprintf('%s (%s)', $driver->driver_name ?: 'سائق', $driver->license_type ?: '—'),
                    'detail' => $driver->notes ?: sprintf('حالة السائق: %s', $driver->status->label()),
                    'severity_label' => 'حرج',
                    'severity_level' => 'critical',
                    'metric_label' => $licenseWarning,
                    'priority_score' => 75 + $idleDays + ($driver->is_license_expired ? 20 : 0),
                    'route' => 'unassigned-drivers.index',
                    'route_params' => array_filter([
                        'search' => $driver->employee_id,
                        'status' => $driver->status->value,
                    ]),
                ];
            });

        usort(
            $items,
            static fn (array $first, array $second): int => $second['priority_score'] <=> $first['priority_score'],
        );

        return array_slice($items, 0, 10);
    }
}
