<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MaintenanceDeviation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceDeviationService
{
    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<MaintenanceDeviation>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = MaintenanceDeviation::query();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('day_number', 'like', "%{$search}%")
                    ->orWhere('status_note', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $rowType = trim((string) ($filters['row_type'] ?? ''));
        if ($rowType !== '') {
            if ($rowType === 'day_off') {
                $query->whereIn('row_type', ['day_off', 'holiday']);
            } else {
                $query->where('row_type', $rowType);
            }
        }

        return $query->orderBy('day_number')->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, MaintenanceDeviation>
     */
    public function paginate(array $filters, int $perPage = 50): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * Calculate rounded summary percentages matching the official PDF "الإجمالي" row.
     *
     * @return array{
     *     total_days: int,
     *     active_days: int,
     *     daily_maintenance_rate: int,
     *     preventive_maintenance_rate: int,
     *     daily_deviation_rate: int,
     *     preventive_deviation_rate: int
     * }
     */
    public function summaryAverages(): array
    {
        $totalDays = MaintenanceDeviation::query()->count();
        $activeQuery = MaintenanceDeviation::query()->activeDays();
        $activeDays = (clone $activeQuery)->count();

        if ($activeDays === 0) {
            return [
                'total_days' => $totalDays,
                'active_days' => 0,
                'daily_maintenance_rate' => 0,
                'preventive_maintenance_rate' => 0,
                'daily_deviation_rate' => 0,
                'preventive_deviation_rate' => 0,
            ];
        }

        $dailyRate = (int) round((float) (clone $activeQuery)->avg('daily_maintenance_rate'));
        $preventiveRate = (int) round((float) (clone $activeQuery)->avg('preventive_maintenance_rate'));
        $dailyDeviation = (int) round((float) (clone $activeQuery)->avg('daily_deviation_rate'));
        $preventiveDeviation = (int) round((float) (clone $activeQuery)->avg('preventive_deviation_rate'));

        return [
            'total_days' => $totalDays,
            'active_days' => $activeDays,
            'daily_maintenance_rate' => $dailyRate,
            'preventive_maintenance_rate' => $preventiveRate,
            'daily_deviation_rate' => $dailyDeviation,
            'preventive_deviation_rate' => $preventiveDeviation,
        ];
    }

    /**
     * @return array{
     *     total: int,
     *     daily_maintenance_rate: string,
     *     preventive_maintenance_rate: string,
     *     daily_deviation_rate: string,
     *     preventive_deviation_rate: string
     * }
     */
    public function kpis(): array
    {
        $summary = $this->summaryAverages();

        return [
            'total' => $summary['total_days'],
            'daily_maintenance_rate' => $summary['daily_maintenance_rate'].'%',
            'preventive_maintenance_rate' => $summary['preventive_maintenance_rate'].'%',
            'daily_deviation_rate' => $summary['daily_deviation_rate'].'%',
            'preventive_deviation_rate' => $summary['preventive_deviation_rate'].'%',
        ];
    }

    /**
     * Comprehensive executive diagnostic analysis and remediation plan for maintenance deviations.
     *
     * @return array<string, mixed>
     */
    public function analysis(): array
    {
        $summary = $this->summaryAverages();
        $records = MaintenanceDeviation::query()
            ->orderBy('day_number')
            ->orderBy('id')
            ->get();

        $onLeaveDays = 0;
        $dayOffDays = 0;
        $openDays = 0;
        $activeSeries = [];

        foreach ($records as $item) {
            $rawNote = trim((string) ($item->status_note ?? '').' '.(string) ($item->notes ?? ''));
            $extraText = is_array($item->extra_columns)
                ? (string) json_encode($item->extra_columns, JSON_UNESCAPED_UNICODE)
                : (string) ($item->extra_columns ?? '');
            $isLeave = $item->row_type === 'on_leave' || str_contains($rawNote.' '.$extraText, 'مجاز');
            $isOff = in_array($item->row_type, ['day_off', 'holiday'], true);
            $hasRates = $item->daily_maintenance_rate !== null || $item->preventive_maintenance_rate !== null;

            if ($isLeave) {
                $onLeaveDays++;

                continue;
            }

            if ($isOff) {
                $dayOffDays++;

                continue;
            }

            if (! $hasRates) {
                $openDays++;

                continue;
            }

            $daily = (int) round((float) ($item->daily_maintenance_rate ?? 0));
            $preventive = (int) round((float) ($item->preventive_maintenance_rate ?? 0));
            $dailyDev = (int) round((float) ($item->daily_deviation_rate ?? max(0, 100 - $daily)));
            $preventiveDev = (int) round((float) ($item->preventive_deviation_rate ?? max(0, 100 - $preventive)));

            $activeSeries[] = [
                'day_number' => $item->day_number,
                'daily_maintenance_rate' => $daily,
                'preventive_maintenance_rate' => $preventive,
                'daily_deviation_rate' => $dailyDev,
                'preventive_deviation_rate' => $preventiveDev,
                'notes' => $item->notes,
                'severity' => match (true) {
                    $preventiveDev >= 25 => 'critical',
                    $preventiveDev >= 10 => 'warning',
                    default => 'healthy',
                },
            ];
        }

        $activeCollection = collect($activeSeries);
        $highDevCount = $activeCollection->where('preventive_deviation_rate', '>=', 25)->count();
        $moderateDevCount = $activeCollection->filter(static fn (array $row): bool => $row['preventive_deviation_rate'] >= 10 && $row['preventive_deviation_rate'] < 25)->count();
        $compliantCount = $activeCollection->where('preventive_deviation_rate', '<', 10)->count();

        $worstDays = $activeCollection
            ->sortByDesc('preventive_deviation_rate')
            ->take(6)
            ->values()
            ->all();

        $bestDay = $activeCollection->sortByDesc('preventive_maintenance_rate')->first();
        $worstDay = $activeCollection->sortByDesc('preventive_deviation_rate')->first();

        $targetRate = 95;
        $preventiveAvg = $summary['preventive_maintenance_rate'];
        $dailyAvg = $summary['daily_maintenance_rate'];
        $preventiveDevAvg = $summary['preventive_deviation_rate'];
        $dailyDevAvg = $summary['daily_deviation_rate'];

        $severity = match (true) {
            $preventiveDevAvg >= 25 => [
                'level' => 'critical',
                'label' => 'انحراف مرتفع — يتطلب تدخلاً فورياً',
                'description' => "متوسط انحراف الصيانة الوقائية ({$preventiveDevAvg}%) يتجاوز الحد الحرج، مقابل انضباط ممتاز في الصيانة اليومية ({$dailyAvg}%).",
                'badge_class' => 'bg-rose-100 text-rose-800 border-rose-300',
                'banner_class' => 'border-rose-300 bg-rose-50/80',
            ],
            $preventiveDevAvg >= 10 => [
                'level' => 'warning',
                'label' => 'انحراف متوسط — يتطلب متابعة وتصحيحاً',
                'description' => "متوسط انحراف الصيانة الوقائية ({$preventiveDevAvg}%) أعلى من المستهدف المسموح به (5% فأقل)، ويحتاج خطة ضبط مجدولة.",
                'badge_class' => 'bg-amber-100 text-amber-900 border-amber-300',
                'banner_class' => 'border-amber-300 bg-amber-50/80',
            ],
            default => [
                'level' => 'healthy',
                'label' => 'أداء منضبط — ضمن النطاق المستهدف',
                'description' => "مؤشرات الصيانة اليومية ({$dailyAvg}%) والوقائية ({$preventiveAvg}%) ضمن المعدلات المستهدفة بنجاح.",
                'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'banner_class' => 'border-emerald-300 bg-emerald-50/80',
            ],
        };

        $rootCauses = [];

        if ($preventiveDevAvg > $dailyDevAvg) {
            $gap = $dailyAvg - $preventiveAvg;
            $rootCauses[] = [
                'title' => 'فجوة حادة بين الصيانة اليومية والوقائية',
                'metric' => "فارق {$gap}%",
                'detail' => "تبلغ نسبة الالتزام بالصيانة اليومية {$dailyAvg}% بينما تنخفض الصيانة الوقائية إلى {$preventiveAvg}%، مما يدل على تركيز الفرق الميدانية على الأعطال الطارئة وتأجيل الصيانة الوقائية المجدولة.",
                'tone' => 'rose',
            ];
        }

        if ($onLeaveDays > 0) {
            $rootCauses[] = [
                'title' => 'توقف الرصد والمتابعة عند إجازة مسؤول الصيانة',
                'metric' => "{$onLeaveDays} أيام بدون تغطية",
                'detail' => "سُجّل {$onLeaveDays} أيام بحالة «مسؤول الصيانة مجاز» دون وجود بديل معتمد لتنفيذ أو توثيق جدول الصيانة الوقائية، ما يراكم المتأخرات في الأيام التالية.",
                'tone' => 'amber',
            ];
        }

        if ($highDevCount > 0) {
            $worstDayText = $worstDay !== null
                ? "وكان أعلى انحراف في يوم {$worstDay['day_number']} بنسبة {$worstDay['preventive_deviation_rate']}%"
                : '';
            $rootCauses[] = [
                'title' => 'تكرار أيام الانحراف المرتفع (25% فأكثر)',
                'metric' => "{$highDevCount} من ".count($activeSeries).' يوم عمل',
                'detail' => "تجاوز انحراف الصيانة الوقائية حاجز 25% في {$highDevCount} أيام عمل فعلية {$worstDayText}، وهو مؤشر على نقص قطع الغيار الاستهلاكية أو عدم تفريغ المعدات من المواقع للصيانة الدورية.",
                'tone' => 'rose',
            ];
        }

        if ($openDays > 0 || $dayOffDays > 0) {
            $rootCauses[] = [
                'title' => 'فجوات الإدخال والتقارير الدورية',
                'metric' => ($openDays + $dayOffDays).' أيام غير مرصودة / إجازة',
                'detail' => 'تأخر تحديث القراءات اليومية أو غياب خطة تعويضية بعد أيام التوقف يقلل من دقة التنبؤ بالأعطال قبل وقوعها.',
                'tone' => 'sky',
            ];
        }

        $remediationPlan = [
            [
                'priority' => 'عاجل',
                'priority_class' => 'bg-rose-100 text-rose-800 border-rose-300',
                'axis' => 'إغلاق فجوة الصيانة الوقائية',
                'diagnosis' => "انحراف الصيانة الوقائية الحالي ({$preventiveDevAvg}%) يرفع احتمالية الأعطال المفاجئة في الورش.",
                'action' => 'إلزام المواقع بجدول صيانة وقائية أسبوعي مسبق (حسب ساعات التشغيل والعدادات) وتخصيص فريق صيانة وقائية مستقل لا يُسحب للأعطال الطارئة.',
                'owner' => 'مدير الصيانة والورش',
                'target' => 'رفع الوقائية من '.$preventiveAvg.'% إلى ≥ 90% خلال 30 يوماً',
            ],
            [
                'priority' => 'عاجل',
                'priority_class' => 'bg-rose-100 text-rose-800 border-rose-300',
                'axis' => 'خطة البديل المعتمد أثناء الإجازات',
                'diagnosis' => $onLeaveDays > 0
                    ? "توقف الصيانة الوقائية {$onLeaveDays} أيام بسبب «مسؤول الصيانة مجاز»."
                    : 'ضرورة ضمان استمرارية الصيانة الوقائية دون ارتباط بشخص واحد.',
                'action' => 'اعتماد نائب فني مؤهل ومخوّل قبل أي إجازة بـ 72 ساعة مع تسليم جدول المعدات المستحقة للصيانة يومياً في لوحة المتابعة.',
                'owner' => 'إدارة المعدات + الموارد البشرية',
                'target' => 'صفر أيام توقف للرصد بسبب الإجازات',
            ],
            [
                'priority' => 'مرتفع',
                'priority_class' => 'bg-amber-100 text-amber-900 border-amber-300',
                'axis' => 'تأمين قطع الغيار الاستهلاكية مسبقاً',
                'diagnosis' => 'تأخر الفلاتر والزيوت والقطع الاستهلاكية يؤدي لتأجيل الصيانة الوقائية عن موعدها المحدد.',
                'action' => 'تحديد حد أدنى لمخزون الفلاتر والزيوت والأحزمة في كل فرع لمدة 30 يوماً، مع طلب شراء آلي عند وصول الرصيد لحد إعادة الطلب.',
                'owner' => 'المستودعات والمشتريات',
                'target' => 'توافر 100% من قطع الصيانة الدورية قبل موعدها',
            ],
            [
                'priority' => 'مرتفع',
                'priority_class' => 'bg-amber-100 text-amber-900 border-amber-300',
                'axis' => 'التنسيق مع مديري المشاريع لتفريغ المعدات',
                'diagnosis' => 'استمرار تشغيل المعدات بالمواقع دون تسليمها للورشة في موعد الصيانة الوقائية.',
                'action' => 'إصدار إشعار إلزامي لمدير المشروع قبل استحقاق الصيانة بـ 48 ساعة، مع جدولة الصيانة الوقائية في فترات التوقف المسائية أو نهاية الأسبوع.',
                'owner' => 'مديرو المشاريع + مشرفو التشغيل',
                'target' => 'التزام ≥ 95% بتسليم المعدات في الموعد المحدد',
            ],
            [
                'priority' => 'متوسط',
                'priority_class' => 'bg-sky-100 text-sky-800 border-sky-300',
                'axis' => 'المراجعة التنفيذية الأسبوعية ومؤشرات الأداء',
                'diagnosis' => 'غياب التصعيد الفوري عند تجاوز الانحراف اليومي حاجز 15%.',
                'action' => 'تفعيل تنبيه أسبوعي للمكتب التنفيذي بأكثر 5 أيام/فروع انحرافاً وربط تقييم مشرفي الصيانة بتقليص الانحراف الوقائي دون 5%.',
                'owner' => 'المكتب التنفيذي',
                'target' => 'تثبيت انحراف الصيانة الوقائية ≤ 5% واليومية ≤ 2%',
            ],
        ];

        return [
            'summary' => [
                ...$summary,
                'on_leave_days' => $onLeaveDays,
                'day_off_days' => $dayOffDays,
                'open_days' => $openDays,
                'target_compliance_rate' => $targetRate,
                'preventive_gap_to_target' => max(0, $targetRate - $preventiveAvg),
                'daily_gap_to_target' => max(0, $targetRate - $dailyAvg),
            ],
            'severity' => $severity,
            'tiers' => [
                'high_deviation' => $highDevCount,
                'moderate_deviation' => $moderateDevCount,
                'compliant' => $compliantCount,
            ],
            'extremes' => [
                'worst_day' => $worstDay,
                'best_day' => $bestDay,
            ],
            'daily_series' => $activeSeries,
            'worst_days' => $worstDays,
            'root_causes' => $rootCauses,
            'remediation_plan' => $remediationPlan,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): MaintenanceDeviation
    {
        return MaintenanceDeviation::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MaintenanceDeviation $record, array $data): MaintenanceDeviation
    {
        $record->update($data);

        return $record->refresh();
    }

    public function delete(MaintenanceDeviation $record): void
    {
        $record->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters): StreamedResponse
    {
        $records = $this->filteredQuery($filters)->get();

        $headers = [
            'التاريخ',
            'نسبة الصيانة اليومية',
            'نسبة الصيانة الوقائية',
            'نسبة انحراف الصيانة اليومية',
            'نسبة انحراف الصيانة الوقائية',
            'ملاحظات',
        ];

        $rows = $records->map(static function (MaintenanceDeviation $item): array {
            if ($item->row_type === 'on_leave') {
                return [
                    $item->day_number,
                    '',
                    '',
                    '',
                    $item->status_note ?: 'مسؤول الصيانة مجاز',
                    $item->notes,
                ];
            }

            if ($item->row_type === 'day_off') {
                return [
                    $item->day_number,
                    '',
                    '',
                    '',
                    $item->status_note ?: '',
                    $item->notes,
                ];
            }

            return [
                $item->day_number,
                $item->daily_maintenance_rate !== null ? ((int) round((float) $item->daily_maintenance_rate)).'%' : '',
                $item->preventive_maintenance_rate !== null ? ((int) round((float) $item->preventive_maintenance_rate)).'%' : '',
                $item->daily_deviation_rate !== null ? ((int) round((float) $item->daily_deviation_rate)).'%' : '',
                $item->preventive_deviation_rate !== null ? ((int) round((float) $item->preventive_deviation_rate)).'%' : '',
                $item->notes,
            ];
        });

        return $this->csvExportService->stream(
            filename: 'maintenance-deviations-'.now()->format('Y-m-d').'.csv',
            auditableClass: MaintenanceDeviation::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(MaintenanceDeviation $record, bool $canViewAuditLogs): array
    {
        $typeLabel = match ($record->row_type) {
            'on_leave' => 'مسؤول الصيانة مجاز',
            'day_off' => 'يوم توقف / إجازة',
            default => 'يوم عمل مسجّل',
        };

        return [
            'id' => $record->id,
            'title' => sprintf('التاريخ: %s', $record->day_number ?? '—'),
            'subtitle' => $typeLabel,
            'status_label' => $typeLabel,
            'status_badge' => $record->row_type === 'active'
                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'
                : 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/20',
            'fields' => [
                ['label' => 'التاريخ (اليوم)', 'value' => (string) ($record->day_number ?? '—')],
                ['label' => 'نوع اليوم', 'value' => $typeLabel],
                ['label' => 'نسبة الصيانة اليومية', 'value' => $record->daily_maintenance_rate !== null ? ((int) round((float) $record->daily_maintenance_rate)).'%' : '—'],
                ['label' => 'نسبة الصيانة الوقائية', 'value' => $record->preventive_maintenance_rate !== null ? ((int) round((float) $record->preventive_maintenance_rate)).'%' : '—'],
                ['label' => 'نسبة انحراف الصيانة اليومية', 'value' => $record->daily_deviation_rate !== null ? ((int) round((float) $record->daily_deviation_rate)).'%' : '—'],
                ['label' => 'نسبة انحراف الصيانة الوقائية', 'value' => $record->preventive_deviation_rate !== null ? ((int) round((float) $record->preventive_deviation_rate)).'%' : ($record->status_note ?: '—')],
                ['label' => 'ملاحظات', 'value' => $record->notes ?: '—', 'full' => true],
            ],
            'record' => [
                'id' => $record->id,
                'day_number' => $record->day_number !== null ? (string) $record->day_number : '',
                'row_type' => $record->row_type ?: 'active',
                'daily_maintenance_rate' => $record->daily_maintenance_rate !== null ? (string) ((int) round((float) $record->daily_maintenance_rate)) : '99',
                'preventive_maintenance_rate' => $record->preventive_maintenance_rate !== null ? (string) ((int) round((float) $record->preventive_maintenance_rate)) : '70',
                'daily_deviation_rate' => $record->daily_deviation_rate !== null ? (string) ((int) round((float) $record->daily_deviation_rate)) : '1',
                'preventive_deviation_rate' => $record->preventive_deviation_rate !== null ? (string) ((int) round((float) $record->preventive_deviation_rate)) : '30',
                'status_note' => $record->status_note ?? '',
                'notes' => $record->notes ?? '',
            ],
            'can_view_audit_logs' => $canViewAuditLogs,
            'audit_logs' => $canViewAuditLogs ? $this->auditLogPresenter->forModel($record) : [],
        ];
    }
}
