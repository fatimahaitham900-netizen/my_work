<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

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
            'badoun_mining' => [
                'key' => 'badoun_mining',
                'label' => 'معدات شركة بادون للتعدين',
                'route' => 'badoun-mining.index',
                'pattern' => 'badoun-mining.*',
                'category' => 'رئيسي',
                'icon' => 'mining',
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
                'category' => 'السائقين والمعدات',
                'icon' => 'stoppage',
            ],
            'unassigned_drivers' => [
                'key' => 'unassigned_drivers',
                'label' => 'سائقين بدون معدات',
                'route' => 'unassigned-drivers.index',
                'pattern' => 'unassigned-drivers.*',
                'category' => 'السائقين والمعدات',
                'icon' => 'unassigned',
            ],
            'equipment_breakdowns' => [
                'key' => 'equipment_breakdowns',
                'label' => 'معدات متعطلة بالورش',
                'route' => 'equipment-breakdowns.index',
                'pattern' => 'equipment-breakdowns.*',
                'category' => 'الورش',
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
                'category' => 'الورش',
                'icon' => 'spare-parts',
            ],
            'car_breakdowns' => [
                'key' => 'car_breakdowns',
                'label' => 'السيارات المتعطلة بالورش',
                'route' => 'car-breakdowns.index',
                'pattern' => 'car-breakdowns.*',
                'category' => 'الورش',
                'icon' => 'car-breakdown',
            ],
            'idle_project_equipment' => [
                'key' => 'idle_project_equipment',
                'label' => 'معدات بدون عمل فعلي بالمشاريع',
                'route' => 'idle-project-equipment.index',
                'pattern' => 'idle-project-equipment.*',
                'category' => 'السائقين والمعدات',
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
                'category' => 'السائقين والمعدات',
                'icon' => 'equipment-distribution',
            ],
            'drivers' => [
                'key' => 'drivers',
                'label' => 'السائقين والورش',
                'route' => 'drivers.index',
                'pattern' => 'drivers.*',
                'category' => 'السائقين والمعدات',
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
                'category' => 'الورش',
                'icon' => 'repair',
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
     * Action permissions available on every page (toolbar / data operations).
     *
     * @return array<string, string>
     */
    public static function actions(): array
    {
        return [
            'import' => 'استيراد البيانات',
            'delete' => 'حذف البيانات',
            'add' => 'إضافة سجل',
            'export' => 'تصدير Excel',
        ];
    }

    /**
     * Summary card ("المربعات") labels shown at the top of each page.
     * Pages without a card strip simply have an empty list and only expose action permissions.
     *
     * @return array<string, list<string>>
     */
    public static function cards(): array
    {
        return [
            'dashboard' => [
                'إجمالي معدات الشركة',
                'إجمالي السائقين على رأس العمل كفالة الشركة',
                'إجمالي السائقين على رأس العمل عمالة خارجية',
                'معادلة احتياج السائقين',
                'سائقين مجازين',
                'عمالة الورش على رأس العمل',
                'عمالة الورش مجازين',
            ],
            'badoun_mining' => [],
            'ownership_transfers' => [],
            'breakdown_driver_stoppages' => [],
            'unassigned_drivers' => [],
            'equipment_breakdowns' => [
                'العرض التفصيلي',
                'عرض حسب الموقف (الموقف × الورش)',
                'عرض حسب نوع المعدة (المعدة × الورش)',
                'الأعطال والسائقين (معدات بسائق)',
            ],
            'regulatory_documents' => [
                'الفحص الدوري المنتهي',
                'كروت التشغيل المنتهية',
                'الاستمارات المنتهية',
                'التأمين المنتهي',
                'جميع الأوراق النظامية',
                'ملخص حسب نوع المعدة',
            ],
            'car_regulatory_documents' => [
                'الفحص الدوري المنتهي',
                'الاستمارات المنتهية',
                'التأمين المنتهي',
                'جميع أوراق السيارات',
            ],
            'transport_violations' => [
                'إجمالي المخالفات',
                'إجمالي مبالغ المخالفات (ر.س)',
                'اعتراضات قيد الانتظار',
                'مرفوضة / لم تُقدّم في موعدها',
            ],
            'spare_part_transfers' => [
                'إجمالي عمليات النقل',
                'مصدر غير معروف (انحراف)',
                'معدات مستفيدة',
                'عمليات بملاحظات',
            ],
            'car_breakdowns' => [],
            'idle_project_equipment' => [],
            'financial_support' => [
                'إجمالي بنود الكشف',
                'إجمالي المبالغ (ر.س)',
                'لم يتم الإصلاح / متعطل',
                'لم يتم التحويل',
            ],
            'maintenance_deviations' => [
                'متوسط نسبة الصيانة اليومية',
                'متوسط نسبة الصيانة الوقائية',
                'نسبة انحراف الصيانة العادية (اليومية)',
                'نسبة انحراف الصيانة الوقائية',
            ],
            'rental_equipment' => [
                'جدول معدات الإيجار',
                'تحليل بدائل الإيجار',
            ],
            'registration_amendments' => [],
            'equipment_distributions' => [
                'جدول توزيعة المعدات',
                'ملخص حسب النوع',
                'ملخص حسب الموقع',
                'إجمالي المعدات والسائقين',
            ],
            'drivers' => [
                'جدول السائقين',
                'معادلة احتياج السائقين',
                'ملخص السائقين',
                'ملخص السائقين حسب نوع المعدة',
                'كادر الورش',
                'السائقين المجازين',
            ],
            'accident_claims' => [
                'حوادث سيارات',
                'حوادث معدات',
                'تحقيقات',
                'مطالبات التأمين',
            ],
            'equipment_repairs' => [
                'سجل الإصلاحات الكامل',
                'المعدات الأكثر عطلاً',
                'الأعطال المتكررة',
                'التقارير الفنية',
                'إصلاح الأعطال الثقيلة',
            ],
        ];
    }

    /**
     * Every permission value that can be granted for a page: its cards (card_1..card_n) plus the actions.
     *
     * @return list<string>
     */
    public static function permissionValues(string $pageKey): array
    {
        $values = [];

        foreach (array_keys(self::cards()[$pageKey] ?? []) as $index) {
            $values[] = 'card_'.($index + 1);
        }

        return array_merge($values, array_keys(self::actions()));
    }

    /**
     * Default (fully granted) permission values for a page, used when nothing was customized yet.
     *
     * @return list<string>
     */
    public static function defaultPermissionValues(string $pageKey): array
    {
        return self::permissionValues($pageKey);
    }

    /**
     * Resolve the registry key of the page currently being rendered from its route name.
     */
    public static function keyForRoute(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        foreach (self::all() as $key => $page) {
            if (Str::is($page['pattern'], $routeName)) {
                return $key;
            }
        }

        return null;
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
        return self::pagesByCategory('التقارير');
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
    public static function workshopPages(): array
    {
        return self::pagesByCategory('الورش');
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
    public static function driversAndEquipmentPages(): array
    {
        return self::pagesByCategory('السائقين والمعدات');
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
    private static function pagesByCategory(string $category): array
    {
        return array_values(array_filter(
            self::all(),
            static fn (array $page): bool => $page['category'] === $category,
        ));
    }

    /**
     * Filter an incoming `page_permissions` payload down to valid page keys and permission values.
     *
     * A page whose submitted values cover every possible permission is dropped from the result so
     * it stays at the default (fully granted) state — that way cards added to the page later are
     * granted automatically instead of being silently hidden by a stale explicit list.
     *
     * @param  array<array-key, mixed>|null  $payload
     * @return array<string, list<string>>
     */
    public static function sanitizePermissions(?array $payload): array
    {
        $clean = [];

        if (! is_array($payload)) {
            return $clean;
        }

        foreach ($payload as $pageKey => $values) {
            $pageKey = (string) $pageKey;

            if (! in_array($pageKey, self::keys(), true) || ! is_array($values)) {
                continue;
            }

            $all = self::permissionValues($pageKey);

            $valid = array_intersect(
                array_map(static fn ($value): string => (string) $value, $values),
                $all,
            );
            $valid = array_values(array_unique($valid));
            sort($valid);

            $sortedAll = $all;
            sort($sortedAll);

            if ($valid === $sortedAll) {
                continue;
            }

            $clean[$pageKey] = $valid;
        }

        return $clean;
    }
}
