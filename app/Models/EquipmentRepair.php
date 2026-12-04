<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasExtraColumns;
use App\Traits\Auditable;
use Database\Factories\EquipmentRepairFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'row_no',
    'branch',
    'site_location',
    'equipment_code',
    'reported_at',
    'report_month',
    'repair_cost',
    'fault_category',
    'repair_report',
])]
class EquipmentRepair extends Model
{
    /** @use HasFactory<EquipmentRepairFactory> */
    use Auditable, HasExtraColumns, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_no' => 'integer',
            'reported_at' => 'datetime',
            'repair_cost' => 'decimal:2',
        ];
    }

    /**
     * Automatically categorize a technical repair description for analytics and recurring-fault reporting.
     */
    public static function classifyFault(?string $report): string
    {
        $text = mb_strtolower(trim((string) $report), 'UTF-8');
        if ($text === '') {
            return 'غير محدد';
        }

        if ($text === 'test' || self::containsAny($text, ['تم البيع', 'تشليح', 'داخل بالخطا', 'دخول خاطئ', 'لغرض النقل', 'بغرض النقل', 'نقل لورشة', 'نقل الي نجران', 'نقل إلى نجران', 'اخراج من اجل', 'خروج بغرض', 'خروج من الورشه', 'خروج لغرض', 'اخراج مؤقت'])) {
            return 'إجراءات نقل / بيع / إدخال';
        }

        if (self::containsAny($text, ['فحص دوري', 'فحص دووري', 'فحص دوووري', 'فحص دور ي', 'الفحص الدوري', 'التجهيز الشامل للفحص'])) {
            return 'فحص دوري وتجهيز';
        }

        if (self::containsAny($text, ['بنشر', 'بنشري', 'بنشرة', 'كفر', 'كفرات', 'رقعة', 'رقعه', 'رقغعة', 'تلركيب رقعة', 'جنط'])) {
            return 'إطارات وبنشر';
        }

        if (self::containsAny($text, ['هيدروليك', 'هدروليك', 'هيدروليكي', 'دقاق', 'داقاق', 'يدقاق', 'بستم', 'بساتم', 'باكت', 'طلمبة هيدروليك', 'طلمبه هيدروليك', 'بلف الموزع', 'بلف الرفع', 'لي هدروليك', 'لي هيدروليك', 'لي الهدروليك', 'كبس لي', 'كبس وتغير اللي', 'كبس اللي', 'لاي باكت', 'لاي هيدروليك', 'لايات', 'اورنجات'])) {
            return 'هيدروليك وليات ومعدات حفر';
        }

        if (self::containsAny($text, ['كهرب', 'ظفير', 'ضفير', 'دفيرة', 'دينمو', 'سلف', 'كتاوت', 'فيوز', 'سويتش', 'حساس', 'شاشة', 'انوار', 'النوار', 'الاتوار', 'نوار', 'سطبات', 'سيفتي', 'سفتي', 'كمبيوتر', 'كارته', 'سلونويد', 'قاطع', 'بوري', 'مساحات', 'ساعة الحرا', 'اشتراك'])) {
            return 'كهرباء وضفيرة وحساسات';
        }

        if (self::containsAny($text, ['فرامل', 'قماش', 'قماشات', 'ديسك', 'ديسكات', 'هوب', 'كلتش', 'كلاتش', 'بوستر', 'بريك', 'هاندبريك', 'كمبروسور', 'كمبريسور', 'كمبورسر', 'تهريب هواء', 'تهريبات هواء', 'تهربات هوا', 'تهريب هوا', 'تهريب هواء', 'لي هواء', 'بلف هواء', 'بلف الهوء', 'دائرة الهواء', 'دورت الهوا', 'خزان الهواء', 'بلون الهواء', 'عطاس', 'بالون'])) {
            return 'فرامل وكلتش ودائرة الهواء';
        }

        if (self::containsAny($text, ['جير', 'قير', 'pto'])) {
            return 'جير ونقل حركة';
        }

        if (self::containsAny($text, ['ماكين', 'مكين', 'محرك', 'عمره', 'عمرة', 'توظيب', 'بخاخ', 'طلمب', 'طرمب', 'تربو', 'رادي', 'ردي', 'ردياتير', 'اديتر', 'كولر', 'مروحة', 'سير', 'سيور', 'كربيتر', 'كربتر', 'كويل', 'بواجي', 'جاسكت', 'جاكست', 'كارتير', 'ديزل', 'موتور ماء', 'اكسلريتير', 'بلف ماء', 'ماء غسيل'])) {
            return 'محرك وتبريد ووقود';
        }

        if (self::containsAny($text, ['لحام', 'صاج', 'صندوق', 'باب', 'كابين', 'حواجز', 'مقص', 'دركسون', 'دريكسون', 'دريكسيون', 'دريكسون', 'اذرع', 'مساعد', 'عكوس', 'سوست', 'بوش', 'نحاسات', 'ترس', 'جلب', 'جلبه', 'خوابير', 'خابور', 'جنزير', 'بلتات', 'مسامير', 'ميزان', 'وزن', 'كرسي', 'عامود', 'قرنة', 'مخرطه', 'مخرطة', 'شنيور', 'موتور درام', 'رمان', 'درام', 'رفارف', 'علامة تويوتا'])) {
            return 'ميكانيكا وهيكل ولحام';
        }

        return 'أعطال وصيانات أخرى';
    }

    /**
     * Map equipment/vehicle code prefix to readable Arabic vehicle/equipment type.
     */
    public static function inferVehicleType(?string $code): string
    {
        $normalized = strtoupper(trim((string) $code));
        if ($normalized === '') {
            return 'غير محدد';
        }

        if (preg_match('/^([A-Z]+)/', $normalized, $matches) !== 1) {
            return 'غير محدد';
        }

        return match ($matches[1]) {
            'TR', 'TRT' => 'تريلا / رأس تريلا',
            'TRL' => 'تريلا سطحة / لوابد',
            'DT' => 'قلاب',
            'DTT' => 'قلاب ثقيل',
            'WL' => 'شيول',
            'WLT' => 'شيول ثقيل',
            'EX', 'EXT' => 'حفار',
            'C' => 'سيارة / بيك أب / صالون',
            'BUS' => 'باص',
            'GR', 'GRT' => 'جريدر',
            'BU', 'BUT' => 'بلدوزر',
            'BL' => 'لودر / بوب كات',
            'BK', 'BKT' => 'مكنسة',
            'WT', 'WTT' => 'تنكر ماء',
            'GN', 'GNT' => 'مولد كهرباء',
            'CR' => 'كرين / رافعة',
            'AR' => 'دكاكة أسفلت',
            'AP' => 'فرادة أسفلت',
            'LT' => 'لوابد / شاحنة خفيفة',
            'TE', 'MT' => 'مقطورة / معدة موقع',
            'SC', 'SCT' => 'سكريبر',
            'FK' => 'رافعة شوكية',
            'CP', 'CPP' => 'كمبروسور هواء',
            'LTN', 'LTT', 'LHT', 'CT' => 'شاحنة نقل / تريلا',
            'RD' => 'حفارة آبار / روتاري',
            'LH' => 'رأس قاطرة',
            'JH', 'AC' => 'معدة ثقيلة / ضاغط',
            'BX' => 'معدة صندوق',
            'TA', 'TC' => 'صهريج / مقطورة',
            'RH' => 'دكاك يدوي',
            'DI', 'TQ', 'TQT' => 'معدة خفيفة / ديزل',
            default => $matches[1],
        };
    }

    public static function monthLabel(?string $reportMonth): string
    {
        return match (trim((string) $reportMonth)) {
            '2026-10' => 'أكتوبر 2026',
            '2026-11' => 'نوفمبر 2026',
            '2026-12' => 'ديسمبر 2026',
            '' => 'غير محدد',
            default => (string) $reportMonth,
        };
    }

    /**
     * @param  list<string>  $needles
     */
    private static function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
