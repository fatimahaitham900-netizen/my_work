@php
    $totals = $technicalReport['totals'] ?? [
        'total_count' => 0,
        'actual_repairs' => 0,
        'admin_entries' => 0,
        'zero_cost_count' => 0,
        'total_cost' => 0,
        'avg_cost' => 0,
        'unique_units' => 0,
        'repeated_units' => 0,
    ];
    $byBranch = $technicalReport['by_branch'] ?? [];
    $byVehicleType = $technicalReport['by_vehicle_type'] ?? [];
    $expensiveRepairs = $technicalReport['expensive_repairs'] ?? [];
    $findings = $technicalReport['findings'] ?? [];
    $activeFilters = array_filter($filters ?? [], static fn (mixed $v): bool => $v !== null && $v !== '');
@endphp

<div class="space-y-6 p-4 sm:p-6">
    @php
        $periodLabel = ! empty($filters['report_month'])
            ? \App\Models\EquipmentRepair::monthLabel((string) $filters['report_month'])
            : 'أكتوبر + نوفمبر 2026';
    @endphp
    {{-- Technical Report Header & Print Action --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-slate-950 bg-slate-950 px-5 py-4 text-white">
        <div>
            <h3 class="text-base sm:text-xl font-black">التقرير الفني الهندسي — أداء الصيانة والإصلاح ({{ $periodLabel }})</h3>
            <p class="mt-0.5 text-xs font-bold text-slate-300">
                تحليل فني ومالي شامل لتوزيع الأعطال حسب الفروع وأنواع المعدات، وأعلى التكاليف، والتوصيات الهندسية
            </p>
        </div>
        <button
            type="button"
            onclick="window.open(@js(route('equipment-repairs.technical-report.print', $activeFilters)), '_blank')"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-xs sm:text-sm font-black text-slate-950 hover:bg-sky-100 transition cursor-pointer shrink-0"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
            </svg>
            <span>طباعة التقرير الفني A4</span>
        </button>
    </div>

    {{-- Executive KPI Cards --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-4 text-center shadow-xs">
            <p class="text-[11px] font-black text-slate-600">إجمالي السجلات</p>
            <p class="mt-1 text-2xl font-black text-slate-950 tabular-nums">{{ number_format((int) $totals['total_count']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-sky-700 bg-sky-50/70 p-4 text-center shadow-xs">
            <p class="text-[11px] font-black text-sky-900">أعطال فعلية</p>
            <p class="mt-1 text-2xl font-black text-sky-700 tabular-nums">{{ number_format((int) $totals['actual_repairs']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-indigo-700 bg-indigo-50/70 p-4 text-center shadow-xs">
            <p class="text-[11px] font-black text-indigo-900">معدات مخدومة</p>
            <p class="mt-1 text-2xl font-black text-indigo-700 tabular-nums">{{ number_format((int) $totals['unique_units']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-rose-600 bg-rose-50/70 p-4 text-center shadow-xs">
            <p class="text-[11px] font-black text-rose-900">معدات متكررة العطل</p>
            <p class="mt-1 text-2xl font-black text-rose-700 tabular-nums">{{ number_format((int) $totals['repeated_units']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-emerald-700 bg-emerald-50/70 p-4 text-center shadow-xs">
            <p class="text-[11px] font-black text-emerald-900">إجمالي التكلفة (ر.س)</p>
            <p class="mt-1 text-2xl font-black text-emerald-700 tabular-nums">{{ number_format((float) $totals['total_cost'], 0) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-amber-600 bg-amber-50/70 p-4 text-center shadow-xs">
            <p class="text-[11px] font-black text-amber-900">متوسط الإصلاح (ر.س)</p>
            <p class="mt-1 text-2xl font-black text-amber-700 tabular-nums">{{ number_format((float) $totals['avg_cost'], 0) }}</p>
        </div>
    </div>

    {{-- Engineering Findings & Recommendations --}}
    @if (count($findings) > 0)
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-5 shadow-xs space-y-3">
            <h4 class="text-base font-black text-slate-950">الاستنتاجات والتوصيات الفنية للإدارة العليا</h4>
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                @foreach ($findings as $finding)
                    @php
                        $cardColors = match ($finding['severity'] ?? 'slate') {
                            'rose' => 'border-rose-300 bg-rose-50/70 text-rose-950',
                            'amber' => 'border-amber-300 bg-amber-50/70 text-amber-950',
                            'indigo' => 'border-indigo-300 bg-indigo-50/70 text-indigo-950',
                            default => 'border-slate-300 bg-slate-50 text-slate-900',
                        };
                    @endphp
                    <div class="rounded-xl border-2 p-4 {{ $cardColors }}">
                        <p class="text-sm font-black">{{ $finding['title'] }}</p>
                        <p class="mt-1.5 text-xs font-bold leading-relaxed opacity-90">{{ $finding['detail'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Side-by-Side Breakdown: By Branch & By Vehicle Type --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- By Branch --}}
        <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
            <div class="bg-slate-900 px-5 py-3 text-white">
                <h4 class="text-sm sm:text-base font-black">توزيع الإصلاحات والتكلفة حسب الفرع</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-xs sm:text-sm">
                    <thead class="bg-slate-100 text-slate-900 font-black">
                        <tr>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">الفرع</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">البلاغات</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">المعدات</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">التكلفة (ر.س)</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">النسبة</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">أبرز عطل</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($byBranch as $row)
                            <tr class="even:bg-slate-50/80 hover:bg-sky-50/50">
                                <td class="px-3 py-2.5 font-black text-slate-950">
                                    <a href="{{ route('equipment-repairs.index', ['view' => 'list', 'branch' => $row['branch']]) }}" class="hover:text-indigo-700 hover:underline">
                                        {{ $row['branch'] }}
                                    </a>
                                </td>
                                <td class="px-3 py-2.5 text-center font-black tabular-nums">{{ number_format((int) $row['count']) }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-slate-700 tabular-nums">{{ number_format((int) $row['unique_units']) }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-emerald-800 tabular-nums">{{ number_format((float) $row['total_cost'], 0) }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-slate-700 tabular-nums">{{ number_format((float) $row['cost_pct'], 1) }}%</td>
                                <td class="px-3 py-2.5 text-xs font-bold text-slate-700">{{ $row['top_fault'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- By Vehicle Type --}}
        <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
            <div class="bg-slate-900 px-5 py-3 text-white">
                <h4 class="text-sm sm:text-base font-black">توزيع الأعطال والتكلفة حسب نوع المعدة والسيارة</h4>
            </div>
            <div class="max-h-[48vh] overflow-auto">
                <table class="min-w-full border-collapse text-xs sm:text-sm">
                    <thead class="sticky top-0 bg-slate-100 text-slate-900 font-black">
                        <tr>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">النوع</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">البلاغات</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">الوحدات</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">التكلفة (ر.س)</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">النسبة</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">أبرز عطل</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($byVehicleType as $row)
                            <tr class="even:bg-slate-50/80 hover:bg-indigo-50/50">
                                <td class="px-3 py-2.5 font-black text-slate-950">{{ $row['vehicle_type'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black tabular-nums">{{ number_format((int) $row['count']) }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-slate-700 tabular-nums">{{ number_format((int) $row['unique_units']) }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-emerald-800 tabular-nums">{{ number_format((float) $row['total_cost'], 0) }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-slate-700 tabular-nums">{{ number_format((float) $row['cost_pct'], 1) }}%</td>
                                <td class="px-3 py-2.5 text-xs font-bold text-slate-700">{{ $row['top_fault'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Top 15 Expensive Repairs --}}
    <div class="overflow-hidden rounded-2xl border-2 border-amber-700 bg-white shadow-sm">
        <div class="bg-amber-950 px-5 py-3 text-white">
            <h4 class="text-sm sm:text-base font-black">أعلى 15 عملية إصلاح تكلفة خلال الفترة (مراجعة التكاليف المرتفعة)</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-xs sm:text-sm">
                <thead class="bg-amber-50 text-amber-950 font-black">
                    <tr>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-center">م</th>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-center">الكود والنوع</th>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-center">الفرع</th>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-center">تاريخ البلاغ</th>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-center">التكلفة</th>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-center">التصنيف</th>
                        <th class="border-b-2 border-amber-200 px-3 py-2.5 text-start">تقرير الإصلاح</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($expensiveRepairs as $rep)
                        <tr class="even:bg-slate-50/75">
                            <td class="px-3 py-2.5 text-center font-black tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <span dir="ltr" class="font-mono font-black text-slate-900">{{ $rep['equipment_code'] }}</span>
                                <span class="block text-[10px] font-bold text-slate-500">{{ $rep['vehicle_type'] }}</span>
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold text-slate-800">{{ $rep['branch'] }}</td>
                            <td class="px-3 py-2.5 text-center font-bold text-slate-700 tabular-nums">{{ $rep['reported_at'] }}</td>
                            <td class="px-3 py-2.5 text-center font-black text-rose-700 tabular-nums">{{ number_format((float) $rep['repair_cost'], 0) }} ر.س</td>
                            <td class="px-3 py-2.5 text-center text-xs font-black text-indigo-800">{{ $rep['fault_category'] }}</td>
                            <td class="px-3 py-2.5 text-start font-bold text-slate-800">{{ $rep['repair_report'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

