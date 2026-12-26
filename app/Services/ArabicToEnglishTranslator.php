<?php

declare(strict_types=1);

namespace App\Services;

class ArabicToEnglishTranslator
{
    /** @var array<string, string>|null */
    private static ?array $sortedDictionary = null;

    /**
     * Translate rendered HTML from Arabic to English safely:
     * - Leaves <script>, <style>, <textarea>, and non-display HTML attributes untouched
     * - Translates text nodes and display attributes (placeholder, title, aria-label)
     */
    public function translateHtml(string $html): string
    {
        if ($html === '') {
            return $html;
        }

        // Preserve <script>, <style>, and <textarea> blocks completely untouched
        $preserved = [];
        $html = preg_replace_callback(
            '/<(script|style|textarea)\b[^>]*>.*?<\/\1>/is',
            static function (array $m) use (&$preserved): string {
                $token = '___EXEC_PRESERVE_'.count($preserved).'___';
                $preserved[$token] = $m[0];

                return $token;
            },
            $html
        ) ?? $html;

        // Split by HTML tags so we process text nodes and safe tag attributes separately
        $parts = preg_split('/(<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return strtr($html, $preserved);
        }

        foreach ($parts as $idx => $part) {
            if ($part === '') {
                continue;
            }

            if ($part[0] === '<') {
                // Only translate user-facing display attributes inside tags
                $parts[$idx] = preg_replace_callback(
                    '/\b(placeholder|title|aria-label)=(["\'])(.*?)\2/su',
                    fn (array $m): string => $m[1].'='.$m[2].$this->translateText($m[3]).$m[2],
                    $part
                ) ?? $part;
            } else {
                // Skip pure whitespace or ASCII-only text nodes for speed
                if (preg_match('/\p{Arabic}/u', $part) === 1) {
                    $parts[$idx] = $this->translateText($part);
                }
            }
        }

        $translated = implode('', $parts);

        return count($preserved) > 0 ? strtr($translated, $preserved) : $translated;
    }

    public function translateText(string $text): string
    {
        if ($text === '' || preg_match('/\p{Arabic}/u', $text) !== 1) {
            return $text;
        }

        // Exact standalone single-character or short name headers (never corrupt longer Arabic names!)
        $trimmed = trim($text);
        if ($trimmed === 'م') {
            return '#';
        }
        if ($trimmed === 'علي') {
            return 'Ali';
        }
        if ($trimmed === 'هيثم') {
            return 'Haithem';
        }
        if ($trimmed === 'ع') {
            return 'A';
        }
        if ($trimmed === 'ه') {
            return 'H';
        }

        // Dynamic pattern translations first
        $text = preg_replace('/شهر\s*(\d+)/u', 'Month $1', $text) ?? $text;
        $text = preg_replace('/(\d+)\s*يوم/u', '$1 Days', $text) ?? $text;
        $text = preg_replace('/(\d+)\s*سجل/u', '$1 Records', $text) ?? $text;
        $text = preg_replace('/(\d+)\s*معدة/u', '$1 Equipment', $text) ?? $text;
        $text = preg_replace('/(\d+)\s*سائق/u', '$1 Drivers', $text) ?? $text;
        $text = preg_replace('/نسبة الجاهزية\s*(\d+%)/u', 'Readiness $1', $text) ?? $text;
        $text = preg_replace('/جاهزية:\s*(\d+%)/u', 'Readiness: $1', $text) ?? $text;
        $text = preg_replace('/عاملة:\s*(\d+)/u', 'Active: $1', $text) ?? $text;
        $text = preg_replace('/بالورشة:\s*(\d+)/u', 'Workshop: $1', $text) ?? $text;
        $text = preg_replace('/سائقين:\s*(\d+)/u', 'Drivers: $1', $text) ?? $text;
        $text = preg_replace('/من يوم\s*(\d+)\s*إلى\s*(\d+)/u', 'Day $1 to $2', $text) ?? $text;
        $text = preg_replace('/من يوم\s*(\d+)\s*الى\s*(\d+)/u', 'Day $1 to $2', $text) ?? $text;

        return strtr($text, $this->dictionary());
    }

    /**
     * @return array<string, string>
     */
    private function dictionary(): array
    {
        if (self::$sortedDictionary !== null) {
            return self::$sortedDictionary;
        }

        $map = [
            // Brand, Header & Global Shell
            'نظام متابعة انحرافات إدارة المعدات' => 'Equipment Management Deviations Tracking System',
            'متابعة انحرافات المعدات' => 'Equipment Deviations Tracker',
            'نظام متابعة إدارة المعدات' => 'Equipment Management Tracking System',
            'متابعة مؤشرات إدارة المعدات' => 'Equipment Management KPIs Tracking',
            'نظرة شاملة ومحدثة على انحرافات المعدات، السائقين، والأوراق النظامية' => 'Comprehensive overview of equipment deviations, drivers, and regulatory documents',
            'مؤشرات المكتب التنفيذي' => 'Executive Office KPIs',
            'مؤشرات إدارة المعدات' => 'Equipment Management KPIs',
            'كل البيانات محدثة إلى يوم' => 'All data updated through',
            'شركة المسار الحديث' => 'Al-Masar Al-Hadeth Co. Ltd',
            'المكتب التنفيذي' => 'Executive Office',
            'هيثم نبيل' => 'Haithem Nabil',
            'طي القائمة الجانبية' => 'Collapse Sidebar',
            'إظهار القائمة الجانبية' => 'Show Sidebar',
            'طي القائمة' => 'Collapse',
            'القائمة الرئيسية' => 'MAIN MENU',
            'إدارة النظام' => 'SYSTEM ADMIN',
            'إدارة المستخدمين' => 'User Management',
            'تسجيل الخروج' => 'Sign Out',
            'تسجيل الدخول إلى لوحة المؤشرات' => 'Sign In to Dashboard',
            'تسجيل الدخول' => 'Sign In',
            'أدخل اسم المستخدم وكلمة المرور للوصول إلى لوحة المؤشرات' => 'Enter your username and password to access the KPI dashboard',
            'اسم المستخدم أو البريد الإلكتروني' => 'Username or Email',
            'كلمة المرور' => 'Password',
            'تذكر الجلسة على هذا الجهاز' => 'Remember this session',
            'متابعة شاملة للمعدات والسائقين والورش والأوراق النظامية والانحرافات والدعم المالي' => 'Comprehensive tracking for equipment, drivers, workshops, regulatory documents, deviations, and financial support',
            'إدارة المعدات — المكتب التنفيذي' => 'Equipment Department — Executive Office',
            'مدير النظام' => 'System Admin',
            'اللغة' => 'Language',
            'العربية' => 'Arabic',

            // Sidebar & Page Names
            'لوحة المؤشرات الرئيسية' => 'Executive Dashboard',
            'العودة للوحة المؤشرات' => 'Back to Dashboard',
            'لوحة المؤشرات' => 'Dashboard',
            'التقرير البياني التنفيذي للانحرافات والأداء' => 'Executive Deviations & Performance Charts Report',
            'التقرير البياني للانحرافات' => 'Deviations Analytics',
            'الرسوم البيانية' => 'Charts & Analytics',
            'طباعة التقرير' => 'Print Report',
            'معدات شركة بادون للتعدين' => 'Badoun Mining Equipment',
            'السائقين والمعدات' => 'Drivers & Equipment',
            'الورش' => 'Workshops',
            'التقارير' => 'Reports',
            'معدات متعطلة بالورش' => 'Broken Equipment in Workshops',
            'السيارات المتعطلة بالورش' => 'Broken Vehicles in Workshops',
            'نقل قطع غيار بدون تعميد الإدارة' => 'Unauthorized Spare Part Transfers',
            'إصلاح المعدات والسيارات' => 'Equipment & Vehicle Repairs',
            'سائقين متوقفين على أعطال' => 'Drivers Stopped on Breakdowns',
            'سائقين بدون معدات' => 'Unassigned Drivers',
            'معدات بدون عمل فعلي بالمشاريع' => 'Idle Project Equipment',
            'توزيعة المعدات' => 'Equipment Distribution',
            'السائقين والورش' => 'Drivers & Workshop Staff',
            'نقل ملكيات المعدات' => 'Equipment Ownership Transfers',
            'الأوراق النظامية للسيارات' => 'Vehicle Regulatory Documents',
            'الأوراق النظامية' => 'Regulatory Documents',
            'مخالفات وزارة النقل' => 'Ministry of Transport Violations',
            'الدعم المالي' => 'Financial Support',
            'انحراف الصيانات' => 'Maintenance Deviations',
            'معدات الإيجار' => 'Rental Equipment',
            'معدات تعديل استمارة' => 'Registration Amendments',
            'الحوادث ومطالبة التأمين' => 'Accidents & Insurance Claims',

            // Dashboard Section Banners
            'الموقف العام للمعدات والسائقين وموظفي الورش' => 'General Status of Equipment, Drivers & Workshop Staff',
            'موقف الأوراق النظامية للمعدات والسيارات' => 'Regulatory Documents Status (Equipment & Vehicles)',
            'موقف السائقين المتوقفين' => 'Stopped Drivers Status',
            'موقف الأعطال بالورش' => 'Workshop Breakdowns Status',
            'أنواع المعدات المتعطلة بالورش' => 'Broken Equipment Types in Workshops',
            'إخفاء' => 'Hide',
            'إظهار' => 'Show',
            'الصيانات • نقل الملكية • معدات بدون عمل • تعديل الاستمارات' => 'Maintenance • Ownership Transfers • Idle Equipment • Registration Amendments',
            'الإيجارات • الصيانات • نقل الملكية • معدات بدون عمل • تعديل الاستمارات' => 'Rentals • Maintenance • Ownership Transfers • Idle Equipment • Registration Amendments',
            'الحوادث والتحقيقات • نقل قطع الغيار • استهلاك الديزل • تزويد الزيوت' => 'Accidents & Investigations • Spare Parts • Diesel Control • High Oil Consumption',
            'موقف الدعم المالي للمعدات 2026' => 'Equipment Financial Support Status 2026',

            // Dashboard KPI Boxes
            'إجمالي معدات الشركة' => 'Total Company Equipment',
            'إجمالي السائقين على رأس العمل كفالة الشركة' => 'Active Drivers (Company Sponsorship)',
            'إجمالي السائقين على رأس العمل عمالة خارجية' => 'Active Drivers (External Labor)',
            'معادلة احتياج السائقين' => 'Driver Need Equation',
            'حصر شامل لأسطول ومعدات الشركة مصنفة حسب النوع مع بيان حالة توفر السائقين والشواغر' => 'Comprehensive company fleet inventory by type showing driver availability and vacancies',
            'إجمالي المعدات من هذا النوع' => 'Total Equipment of Type',
            'إجمالي المعدات لها سائق' => 'Equipment With Driver',
            'المعدات التي ليس لها سائق' => 'Equipment Without Driver',
            'معدات بدون سائق جاهزة' => 'Ready Equipment Without Driver',
            'معدات بدون سائق متعطلة' => 'Broken Equipment Without Driver',
            'نسبة توفر السائقين' => 'Driver Coverage Rate',
            'نسبة توفر السائقين الإجمالية' => 'Overall Driver Coverage Rate',
            'شاغر:' => 'Vacant:',
            'سائقين مجازين' => 'Drivers on Leave',
            'عمالة الورش على رأس العمل' => 'Active Workshop Staff',
            'عمالة الورش مجازين' => 'Workshop Staff on Leave',
            'فحص دوري منتهي' => 'Expired Periodic Inspection',
            'موقف استمارات السيارات الصغيرة والباصات' => 'Small Cars & Buses Registration Status',
            'موقف انتهاء استمارات السيارات والباصات' => 'Cars & Buses Registration Expiry Status',
            'استمارات منتهية' => 'Expired Registrations',
            'كروت تشغيل معدات وسائقين منتهية' => 'Expired Operating & Driver Cards',
            'كروت تشغيل منتهية' => 'Expired Operating Cards',
            'تأمين منتهي' => 'Expired Insurance',
            'سيارات وباصات' => 'Cars & Buses',
            'كرت سائق' => 'Driver Card',
            'إجمالي السائقين المتوقفين على أعطال المعدات' => 'Drivers Stopped on Equipment Breakdowns',
            'إجمالي السائقين المتوقفين بدون معدات' => 'Unassigned Stopped Drivers',
            'معدات متعطلة' => 'Broken Equipment',
            'سيارات متعطلة' => 'Broken Cars',
            'باصات متعطلة' => 'Broken Buses',
            'إجمالي معدات الإيجار بالمشاريع' => 'Total Project Rental Equipment',
            'إجمالي معدات الإيجار' => 'Total Rental Equipment',
            'إجمالي مبالغ الإيجار' => 'Total Rental Amount',
            'الصيانة العادية' => 'Daily Maintenance',
            'الصيانة الوقائية' => 'Preventive Maintenance',
            'معدات تحتاج إلى نقل ملكية' => 'Equipment Requiring Ownership Transfer',
            'معدات تحتاج إلى تعديل استمارة' => 'Equipment Requiring Registration Amendment',
            'حوادث وتحقيقات لم تغلق' => 'Unclosed Accidents & Investigations',
            'حوادث سيارات' => 'Car Accidents',
            'حوادث معدات' => 'Equipment Accidents',
            'تحقيقات' => 'Investigations',
            'معدلات استهلاك الديزل والرقابة على الصرف' => 'Diesel Consumption & Dispensing Control',
            'تزويد زيوت للمعدات الذي صرفها عالي' => 'High Oil Consumption Equipment',
            'إجمالي العدد' => 'Total Count',
            'إجمالي المخالفات' => 'Total Violations',
            'قيمة المخالفات (ر.س)' => 'Violations Amount (SAR)',
            'إجمالي القيمة (ر.س)' => 'Total Amount (SAR)',
            'دعم إصلاحات معدات' => 'Equipment Repair Support',
            'لم يتم التحويل' => 'Not Transferred',
            'إجمالي المعدات' => 'Total Equipment',
            'تم الإصلاح' => 'Repaired',
            'متبقي تحت الإصلاح' => 'Remaining Under Repair',
            'لا يوجد' => 'None',

            // Badoun Mining Page
            'الوحدات الإنتاجية (الكسارات والخلاطات) — اضغط على أي وحدة لعرضها منفصلة' => 'Production Units (Crushers & Mixers) — Click any unit to filter',
            'الوحدات الإنتاجية' => 'Production Units',
            'الوحدة الإنتاجية' => 'Production Unit',
            'كسارات وخلاطات' => 'Crushers & Mixers',
            'معدات عاملة' => 'Active Equipment',
            'متعطلة بالورش' => 'In Workshop',
            'سائقين مرتبطين' => 'Assigned Drivers',
            'مرتبطين بالمعدات' => 'Linked to Equipment',
            'تصفية العاملة' => 'Filter Active',
            'تصفية الأعطال' => 'Filter Breakdowns',
            'تصفية بدون سائق' => 'Filter No Driver',
            'جاهزية التشغيل' => 'Operational Readiness',
            'عرض جميع الوحدات' => 'Show All Units',
            'جميع الوحدات' => 'All Units',
            'الورش والأعطال' => 'Workshops & Breakdowns',
            'حالة التشغيل' => 'Operating Status',
            'الرقم الوظيفي' => 'Employee ID',
            'موقف الورش' => 'Workshop Status',
            'أيام التوقف' => 'Downtime Days',
            'بدون سائق مرتبط' => 'No Assigned Driver',
            'بدون سائق' => 'No Driver',
            'متعطلة بالورشة' => 'In Workshop',
            'متعطلة في الورشة' => 'In Workshop',
            'تم تشغيلها ساعة أو أكثر' => 'Operated 1h+',
            'متوقفة بدون سائق' => 'Stopped (No Driver)',
            'متوقفة بدون عمل' => 'Stopped (Idle)',
            'متوقفة لأسباب اخرى' => 'Stopped (Other)',
            'متوقفة لأسباب أخرى' => 'Stopped (Other)',
            'سليمة' => 'Healthy',
            'وحدة إنتاج' => 'Production Unit',
            'كسارة وخلاطة' => 'Crusher & Mixer',
            'كسارة' => 'Crusher',
            'خلاطة' => 'Mixer',

            // Production Unit Names
            'وحدات انتاج مكة' => 'Makkah Production Units',
            'وحدات انتاج المدينة' => 'Madinah Production Units',
            'وحدات انتاج نجران' => 'Najran Production Units',
            'كسارة الضيقة' => 'Al-Daiqah Crusher',
            'كسارة الكدمي' => 'Al-Kadami Crusher',
            'كسارة الشفا' => 'Al-Shifa Crusher',
            'خلاطة اسفلت الجنادرية' => 'Al-Janadriyah Asphalt Plant',
            'كسارة تبوك' => 'Tabuk Crusher',
            'كساره الحقو' => 'Al-Haqu Crusher',
            'كسارة الحقو' => 'Al-Haqu Crusher',

            // Common Module Labels, Filters, Buttons & Table Headers
            'استيراد وإسقاط (Excel/CSV)' => 'Import & Replace (Excel/CSV)',
            'استيراد يومي تراكمي (Excel/CSV)' => 'Daily Cumulative Import (Excel/CSV)',
            'تصدير Excel' => 'Export Excel',
            'حذف جميع البيانات' => 'Delete All Data',
            'إضافة سجل جديد' => 'Add New Record',
            'إضافة يوم جديد' => 'Add New Day',
            'إعادة ضبط الفلاتر' => 'Reset Filters',
            'إعادة عرض جميع الوحدات الإنتاجية' => 'Reset & Show All Units',
            'بحث سريع' => 'Quick Search',
            'ابحث بكود المعدة، النوع، اسم السائق، العطل، أو الورشة...' => 'Search by code, type, driver, fault, or workshop...',
            'جميع الفروع' => 'All Branches',
            'جميع الحالات' => 'All Statuses',
            'جميع الأنواع' => 'All Types',
            'جميع المواقع' => 'All Sites',
            'جميع التواريخ' => 'All Dates',
            'جميع الأيام' => 'All Days',
            'كود المعدة' => 'Equipment Code',
            'نوع المعدة' => 'Equipment Type',
            'حالة المعدة' => 'Equipment Status',
            'حالة الامتثال' => 'Compliance Status',
            'اسم السائق' => 'Driver Name',
            'السائقين' => 'Drivers',
            'السائق' => 'Driver',
            'المعدات' => 'Equipment',
            'معدات' => 'Equipment',
            'سيارات' => 'Cars',
            'باصات' => 'Buses',
            'القائمة' => 'Menu',
            'الفرع' => 'Branch',
            'الموقع' => 'Site',
            'الشهر' => 'Month',
            'التاريخ' => 'Date',
            'العهد' => 'Custody',
            'عهد' => 'Custody',
            'الإجمالي' => 'Total',
            'ملاحظات' => 'Notes',
            'ملاحظة' => 'Note',
            'تعديل' => 'Edit',
            'حفظ' => 'Save',
            'إلغاء' => 'Cancel',
            'حذف' => 'Delete',
            'بحث' => 'Search',
            'مسح' => 'Clear',
            'عاملة' => 'Active',
            'بالورشة' => 'Workshop',
            'متوقفة / أخرى' => 'Idle / Other',
            'سائق' => 'Driver',
            'معدة' => 'Unit',
            'خارجي' => 'External',
            'إجازة' => 'Leave',
            'فني' => 'Tech',
            'منتهي' => 'Expired',
            'ساري' => 'Valid',
            'قارب على الانتهاء' => 'Expiring Soon',
            'على رأس العمل' => 'On Duty',
            'كفالة شركة' => 'Company',
            'كفاله شركة' => 'Company',
            'كفاله شركه' => 'Company',
            'دعم مالي' => 'Financial Support',
            'جاري الكشف' => 'Under Inspection',
            'بانتظار قطع' => 'Awaiting Parts',
            'تم الإصلاح' => 'Repaired',
            'عرض القائمة' => 'View List',
            'عرض السجل' => 'View Record',
            'عرض التفاصيل' => 'View Details',
            'انحراف الصيانة اليومية' => 'Daily Maintenance Deviation',
            'انحراف الصيانة الوقائية' => 'Preventive Maintenance Deviation',
            'جدول انحراف الصيانات' => 'Maintenance Deviation Table',
            'الفحص الدوري المنتهي' => 'Expired Periodic Inspection',
            'كروت التشغيل المنتهية' => 'Expired Operating Cards',
            'الاستمارات المنتهية' => 'Expired Registrations',
            'التأمين المنتهي' => 'Expired Insurance',
            'ملخص حسب نوع المعدة' => 'Summary by Equipment Type',
            'جدول توزيعة المعدات' => 'Equipment Distribution Table',
            'ملخص حسب النوع' => 'Summary by Type',
            'ملخص حسب الموقع' => 'Summary by Site',
            'إجمالي المعدات والسائقين' => 'Total Equipment & Drivers',
            'كادر الورش' => 'Workshop Staff',
            'السائقين المجازين' => 'Drivers on Leave',
            'جدول السائقين' => 'Drivers Table',
            'ملخص السائقين' => 'Drivers Summary',

            // Weekdays
            'السبت' => 'Saturday',
            'الأحد' => 'Sunday',
            'الاثنين' => 'Monday',
            'الإثنين' => 'Monday',
            'الثلاثاء' => 'Tuesday',
            'الأربعاء' => 'Wednesday',
            'الخميس' => 'Thursday',
            'الجمعة' => 'Friday',

            // Common Branches
            'الرياض' => 'Riyadh',
            'المدينة المنورة' => 'Madinah',
            'المدينة' => 'Madinah',
            'مكة المكرمة' => 'Makkah',
            'مكة' => 'Makkah',
            'نجران' => 'Najran',
            'جازان' => 'Jazan',
            'تبوك' => 'Tabuk',
            'ابها' => 'Abha',
            'أبها' => 'Abha',
            'جدة' => 'Jeddah',
            'حائل' => 'Hail',
            'الجوف' => 'Al-Jouf',
            'ينبع' => 'Yanbu',
            'بلاحمر' => 'Bilahmar',

            // Common Equipment Types
            'مولدات كهرباء' => 'Generators',
            'مكسر خرسانة' => 'Concrete Mixers',
            'مضخات خرسانة' => 'Concrete Pumps',
            'تريلا صندوق' => 'Box Trailers',
            'تريلا مياه' => 'Water Tankers',
            'تريلا بتلومين' => 'Bitumen Tankers',
            'باك هو لودر' => 'Backhoe Loaders',
            'رافعة شوكية' => 'Forklifts',
            'رصاصات ترابية' => 'Soil Compactors',
            'كمبروسرات' => 'Compressors',
            'بلدوزرات' => 'Bulldozers',
            'بوكلينات' => 'Excavators',
            'حفارات' => 'Excavators',
            'شيولات' => 'Wheel Loaders',
            'قلابات' => 'Dump Trucks',
            'دينات' => 'Light Trucks',
            'فرادات' => 'Asphalt Pavers',
            'مكسر' => 'Mixer',
            'مولد' => 'Generator',
            'فرع ' => 'Branch: ',
        ];

        // Sort longest Arabic keys first so multi-word phrases always match before sub-words
        uksort($map, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        self::$sortedDictionary = $map;

        return self::$sortedDictionary;
    }
}
