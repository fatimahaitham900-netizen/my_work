<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Canonical registry of all navigable application pages and their sidebar metadata.
 * Acts as the single source of truth for sidebar links and per-user page access checklists.
 */
final class SystemPages
{
    /**
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     route: string,
     *     pattern: string,
     *     category: string,
     *     icon: string
     * }>
     */
    public static function all(): array
    {
        return [
            'dashboard' => [
                'key' => 'dashboard',
                'label' => 'لوحة المؤشرات الرئيسية',
                'route' => 'dashboard',
                'pattern' => 'dashboard',
                'category' => 'رئيسي',
                'icon' => 'dashboard',
            ],
            'ownership_transfers' => [
                'key' => 'ownership_transfers',
                'label' => 'نقل ملكيات المعدات',
                'route' => 'ownership-transfers.index',
                'pattern' => 'ownership-transfers.*',
                'category' => 'التقارير',
                'icon' => 'transfer',
            ],
            'breakdown_driver_stoppages' => [
                'key' => 'breakdown_driver_stoppages',
                'label' => 'سائقين متوقفين على أعطال',
                'route' => 'breakdown-stoppages.index',
                'pattern' => 'breakdown-stoppages.*',
                'category' => 'التقارير',
                'icon' => 'stoppage',
            ],
            'unassigned_drivers' => [
                'key' => 'unassigned_drivers',
                'label' => 'سائقين بدون معدات',
                'route' => 'unassigned-drivers.index',
                'pattern' => 'unassigned-drivers.*',
                'category' => 'التقارير',
                'icon' => 'unassigned',
            ],
            'equipment_breakdowns' => [
                'key' => 'equipment_breakdowns',
                'label' => 'معدات متعطلة بالورش',
                'route' => 'equipment-breakdowns.index',
                'pattern' => 'equipment-breakdowns.*',
                'category' => 'التقارير',
                'icon' => 'breakdown',
            ],
            'regulatory_documents' => [
                'key' => 'regulatory_documents',
                'label' => 'الأوراق النظامية',
                'route' => 'regulatory-documents.index',
                'pattern' => 'regulatory-documents.*',
                'category' => 'التقارير',
                'icon' => 'document',
            ],
            'car_regulatory_documents' => [
                'key' => 'car_regulatory_documents',
                'label' => 'الأوراق النظامية للسيارات',
                'route' => 'car-regulatory-documents.index',
                'pattern' => 'car-regulatory-documents.*',
                'category' => 'التقارير',
                'icon' => 'document',
            ],
            'transport_violations' => [
                'key' => 'transport_violations',
                'label' => 'مخالفات وزارة النقل',
                'route' => 'transport-violations.index',
                'pattern' => 'transport-violations.*',
                'category' => 'التقارير',
                'icon' => 'violation',
            ],
            'spare_part_transfers' => [
                'key' => 'spare_part_transfers',
                'label' => 'نقل قطع غيار بدون تعميد الإدارة',
                'route' => 'spare-part-transfers.index',
                'pattern' => 'spare-part-transfers.*',
                'category' => 'التقارير',
                'icon' => 'spare-parts',
            ],
            'car_breakdowns' => [
                'key' => 'car_breakdowns',
                'label' => 'السيارات المتعطلة بالورش',
                'route' => 'car-breakdowns.index',
                'pattern' => 'car-breakdowns.*',
                'category' => 'التقارير',
                'icon' => 'car-breakdown',
            ],
            'idle_project_equipment' => [
                'key' => 'idle_project_equipment',
                'label' => 'معدات بدون عمل فعلي بالمشاريع',
                'route' => 'idle-project-equipment.index',
                'pattern' => 'idle-project-equipment.*',
                'category' => 'التقارير',
                'icon' => 'idle-equipment',
            ],
            'financial_support' => [
                'key' => 'financial_support',
                'label' => 'الدعم المالي',
                'route' => 'financial-support.index',
                'pattern' => 'financial-support.*',
                'category' => 'التقارير',
                'icon' => 'financial-support',
            ],
            'maintenance_deviations' => [
                'key' => 'maintenance_deviations',
                'label' => 'انحراف الصيانات',
                'route' => 'maintenance-deviations.index',
                'pattern' => 'maintenance-deviations.*',
                'category' => 'التقارير',
                'icon' => 'maintenance-deviation',
            ],
            'rental_equipment' => [
                'key' => 'rental_equipment',
                'label' => 'معدات الإيجار',
                'route' => 'rental-equipment.index',
                'pattern' => 'rental-equipment.*',
                'category' => 'التقارير',
                'icon' => 'rental-equipment',
            ],
            'registration_amendments' => [
                'key' => 'registration_amendments',
                'label' => 'معدات تعديل استمارة',
                'route' => 'registration-amendments.index',
                'pattern' => 'registration-amendments.*',
                'category' => 'التقارير',
                'icon' => 'registration-amendment',
            ],
            'equipment_distributions' => [
                'key' => 'equipment_distributions',
                'label' => 'توزيعة المعدات',
                'route' => 'equipment-distributions.index',
                'pattern' => 'equipment-distributions.*',
                'category' => 'التقارير',
                'icon' => 'equipment-distribution',
            ],
            'drivers' => [
                'key' => 'drivers',
                'label' => 'السائقين والورش',
                'route' => 'drivers.index',
                'pattern' => 'drivers.*',
                'category' => 'التقارير',
                'icon' => 'drivers',
            ],
            'accident_claims' => [
                'key' => 'accident_claims',
                'label' => 'الحوادث ومطالبة التأمين',
                'route' => 'accident-claims.index',
                'pattern' => 'accident-claims.*',
                'category' => 'التقارير',
                'icon' => 'accident-claims',
            ],
            'equipment_repairs' => [
                'key' => 'equipment_repairs',
                'label' => 'إصلاح المعدات والسيارات',
                'route' => 'equipment-repairs.index',
                'pattern' => 'equipment-repairs.*',
                'category' => 'التقارير',
                'icon' => 'repair',
            ],
            'heavy_overhauls' => [
                'key' => 'heavy_overhauls',
                'label' => 'عمرات المكائن والجيرات',
                'route' => 'heavy-overhauls.index',
                'pattern' => 'heavy-overhauls.*',
                'category' => 'التقارير',
                'icon' => 'overhaul',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     route: string,
     *     pattern: string,
     *     category: string,
     *     icon: string
     * }>
     */
    public static function reportPages(): array
    {
        return array_values(array_filter(
            self::all(),
            static fn (array $page): bool => $page['key'] !== 'dashboard',
        ));
    }
}
