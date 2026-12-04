<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasExtraColumns;
use App\Traits\Auditable;
use Database\Factories\AccidentClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'record_type',
    'vehicle_code',
    'user_code',
    'plate_number',
    'accident_date',
    'accident_location',
    'branch',
    'record_holder',
    'driver_name',
    'employee_id',
    'najm_report_number',
    'claim_number',
    'insurance_company',
    'fault_percentage',
    'estimated_cost',
    'compensation_amount',
    'claim_status',
    'notes',
])]
class AccidentClaim extends Model
{
    /** @use HasFactory<AccidentClaimFactory> */
    use Auditable, HasExtraColumns, HasFactory, SoftDeletes;

    public const TYPE_ACCIDENT = 'accident';

    public const TYPE_CAR_ACCIDENT = 'car_accident';

    public const TYPE_EQUIPMENT_ACCIDENT = 'equipment_accident';

    public const TYPE_INVESTIGATION = 'investigation';

    public const TYPE_INSURANCE_CLAIM = 'insurance_claim';

    /**
     * Ordered primary tabs displayed in the module UI.
     *
     * @return list<string>
     */
    public static function tabKeys(): array
    {
        return [
            self::TYPE_CAR_ACCIDENT,
            self::TYPE_EQUIPMENT_ACCIDENT,
            self::TYPE_INVESTIGATION,
            self::TYPE_INSURANCE_CLAIM,
        ];
    }

    /**
     * All accepted record_type values including legacy 'accident'.
     *
     * @return list<string>
     */
    public static function allowedRecordTypes(): array
    {
        return [
            self::TYPE_CAR_ACCIDENT,
            self::TYPE_EQUIPMENT_ACCIDENT,
            self::TYPE_INVESTIGATION,
            self::TYPE_INSURANCE_CLAIM,
            self::TYPE_ACCIDENT,
        ];
    }

    /**
     * Incident & investigation types (non-insurance tabs).
     *
     * @return list<string>
     */
    public static function incidentTypes(): array
    {
        return [
            self::TYPE_CAR_ACCIDENT,
            self::TYPE_EQUIPMENT_ACCIDENT,
            self::TYPE_INVESTIGATION,
            self::TYPE_ACCIDENT,
        ];
    }

    /**
     * Display metadata for each tab in /accident-claims.
     *
     * @return array<string, array<string, string>>
     */
    public static function tabMetadata(?string $type = null): array
    {
        $map = [
            self::TYPE_CAR_ACCIDENT => [
                'key' => self::TYPE_CAR_ACCIDENT,
                'title' => 'حوادث سيارات',
                'subtitle' => 'كشف حوادث السيارات (كود المستخدم، الفرع، السجل، حالة الإغلاق، الملاحظات)',
                'count_label' => 'حادث',
                'search_placeholder' => 'ابحث بكود المستخدم، كود السيارة، اللوحة، السائق، الفرع، السجل، أو الملاحظات...',
                'create_label' => 'إضافة حادث سيارة',
                'create_title' => 'إضافة سجل حادث سيارة',
                'edit_title' => 'تعديل سجل حادث سيارة',
                'table_title' => 'جدول سجل حوادث السيارات',
                'table_subtitle' => 'متابعة حوادث السيارات المسجلة ومربوطة تلقائياً بمربع السيارات بالصفحة الرئيسية',
                'empty_title' => 'سجل حوادث السيارات نظيف ولا توجد حوادث مسجلة',
                'empty_subtitle' => 'يمكنك إضافة حادث سيارة جديد أو استيراد ملف Excel/CSV من الأعلى.',
                'import_title' => 'استيراد ملف حوادث السيارات',
                'purge_label' => 'حوادث السيارات',
                'theme' => 'rose',
            ],
            self::TYPE_EQUIPMENT_ACCIDENT => [
                'key' => self::TYPE_EQUIPMENT_ACCIDENT,
                'title' => 'حوادث معدات',
                'subtitle' => 'كشف حوادث المعدات (كود المستخدم، الفرع، السجل، حالة الإغلاق، الملاحظات)',
                'count_label' => 'حادث',
                'search_placeholder' => 'ابحث بكود المستخدم، كود المعدة، السائق، الفرع، السجل، أو الملاحظات...',
                'create_label' => 'إضافة حادث معدة',
                'create_title' => 'إضافة سجل حادث معدة',
                'edit_title' => 'تعديل سجل حادث معدة',
                'table_title' => 'جدول سجل حوادث المعدات',
                'table_subtitle' => 'متابعة حوادث المعدات المسجلة ومربوطة تلقائياً بمربع المعدات بالصفحة الرئيسية',
                'empty_title' => 'سجل حوادث المعدات نظيف ولا توجد حوادث مسجلة',
                'empty_subtitle' => 'يمكنك إضافة حادث معدة جديد أو استيراد ملف Excel/CSV من الأعلى.',
                'import_title' => 'استيراد ملف حوادث المعدات',
                'purge_label' => 'حوادث المعدات',
                'theme' => 'amber',
            ],
            self::TYPE_INVESTIGATION => [
                'key' => self::TYPE_INVESTIGATION,
                'title' => 'تحقيقات',
                'subtitle' => 'سجل التحقيقات المفتوحة والمنتهية (كود المستخدم، الفرع، السجل، حالة الإغلاق، الملاحظات)',
                'count_label' => 'تحقيق',
                'search_placeholder' => 'ابحث بكود المستخدم، السائق، رقم الملف، الفرع، السجل، أو الملاحظات...',
                'create_label' => 'إضافة تحقيق',
                'create_title' => 'إضافة سجل تحقيق',
                'edit_title' => 'تعديل سجل التحقيق',
                'table_title' => 'جدول سجل التحقيقات',
                'table_subtitle' => 'متابعة التحقيقات الجارية والمربوطة تلقائياً بمربع التحقيقات بالصفحة الرئيسية',
                'empty_title' => 'سجل التحقيقات نظيف ولا توجد تحقيقات مسجلة',
                'empty_subtitle' => 'يمكنك إضافة تحقيق جديد أو استيراد ملف Excel/CSV من الأعلى.',
                'import_title' => 'استيراد ملف التحقيقات',
                'purge_label' => 'التحقيقات',
                'theme' => 'indigo',
            ],
            self::TYPE_INSURANCE_CLAIM => [
                'key' => self::TYPE_INSURANCE_CLAIM,
                'title' => 'مطالبات التأمين',
                'subtitle' => 'متابعة تقارير نجم، نسب المسؤولية، والتعويضات',
                'count_label' => 'مطالبة',
                'search_placeholder' => 'ابحث بكود المركبة، اللوحة، السائق، رقم تقرير نجم، رقم المطالبة، شركة التأمين، أو الفرع...',
                'create_label' => 'تسجيل مطالبة تأمين',
                'create_title' => 'تسجيل مطالبة تأمين',
                'edit_title' => 'تعديل مطالبة التأمين',
                'table_title' => 'جدول سجل المطالبات التأمينية',
                'table_subtitle' => 'متابعة الحوادث المرورية، تقارير نجم، ونسب المسؤولية ومطالبات التعويض',
                'empty_title' => 'لا توجد مطالبات تأمين مسجلة حالياً',
                'empty_subtitle' => 'يمكنك إضافة مطالبة جديدة أو استيراد ملف Excel/CSV من الأعلى.',
                'import_title' => 'استيراد ملف مطالبات التأمين',
                'purge_label' => 'مطالبات التأمين',
                'theme' => 'slate',
            ],
        ];

        $map[self::TYPE_ACCIDENT] = $map[self::TYPE_CAR_ACCIDENT];

        if ($type !== null) {
            return $map[$type] ?? $map[self::TYPE_CAR_ACCIDENT];
        }

        return $map;
    }

    /**
     * Scope records that are still open / unclosed ("لم تغلق").
     */
    public function scopeUnclosed($query)
    {
        return $query->where(function ($outer): void {
            $outer->whereNull('claim_status')
                ->orWhereRaw("TRIM(claim_status) = ''")
                ->orWhere(function ($sub): void {
                    $sub->where('claim_status', 'not like', '%مغلق%')
                        ->where('claim_status', 'not like', '%تم الإغلاق%')
                        ->where('claim_status', 'not like', '%تم الاغلاق%')
                        ->where('claim_status', 'not like', '%تم التعويض%');
                });
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accident_date' => 'date',
            'fault_percentage' => 'integer',
            'estimated_cost' => 'decimal:2',
            'compensation_amount' => 'decimal:2',
        ];
    }
}
