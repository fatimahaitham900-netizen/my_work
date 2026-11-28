@php
    $summaryData = $analysis['summary'] ?? [];
    $severity = $analysis['severity'] ?? [];
    $tiers = $analysis['tiers'] ?? [];
    $extremes = $analysis['extremes'] ?? [];
    $worstDays = $analysis['worst_days'] ?? [];
    $rootCauses = $analysis['root_causes'] ?? [];
    $remediationPlan = $analysis['remediation_plan'] ?? [];
@endphp

<div class="space-y-6">
    {{-- 1. Executive Diagnostic Banner --}}
    <section class="rounded-2xl border-2 {{ $severity['banner_class'] ?? 'border-slate-300 bg-white' }} p-5 shadow-xs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg sm:text-xl font-black text-slate-950">التشخيص التنفيذي لانحراف الصيانة</h2>
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-black {{ $severity['badge_class'] ?? 'bg-slate-100 text-slate-800 border-slate-300' }}">
                        {{ $severity['label'] ?? 'قيد التحليل' }}
                    </span>
                </div>
                <p class="text-sm font-bold text-slate-700 leading-relaxed">
                    {{ $severity['description'] ?? '' }}
                </p>
            </div>
            <div class="grid grid-cols-3 gap-2 shrink-0 text-center">
                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-2xs">
                    <p class="text-[11px] font-bold text-slate-500">أيام عمل فعّالة</p>
                    <p class="mt-0.5 text-xl font-black text-slate-950 tabular-nums">{{ $summaryData['active_days'] ?? 0 }}</p>
                </div>
                <div class="rounded-xl border border-amber-200 bg-white px-3 py-2 shadow-2xs">
                    <p class="text-[11px] font-bold text-amber-700">مسؤول مجاز</p>
                    <p class="mt-0.5 text-xl font-black text-amber-800 tabular-nums">{{ $summaryData['on_leave_days'] ?? 0 }}</p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-white px-3 py-2 shadow-2xs">
                    <p class="text-[11px] font-bold text-rose-700">فجوة المستهدف</p>
                    <p class="mt-0.5 text-xl font-black text-rose-700 tabular-nums">{{ $summaryData['preventive_gap_to_target'] ?? 0 }}%</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Compliance vs Target Visual Comparison + Deviation Distribution --}}
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-base font-black text-slate-950">مقارنة الالتزام الفعلي بالمستهدف ({{ $summaryData['target_compliance_rate'] ?? 95 }}%)</h3>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-700">المعيار التنفيذي</span>
            </div>

            {{-- Daily bar --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-xs sm:text-sm font-black">
                    <span class="text-slate-800">الصيانة اليومية (العادية)</span>
                    <span class="text-emerald-700 tabular-nums">{{ $summaryData['daily_maintenance_rate'] ?? 0 }}% التزام / {{ $summaryData['daily_deviation_rate'] ?? 0 }}% انحراف</span>
                </div>
                <div class="h-4 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ min(100, (int) ($summaryData['daily_maintenance_rate'] ?? 0)) }}%"></div>
                </div>
            </div>

            {{-- Preventive bar --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-xs sm:text-sm font-black">
                    <span class="text-slate-800">الصيانة الوقائية (المجدولة)</span>
                    <span class="text-rose-700 tabular-nums">{{ $summaryData['preventive_maintenance_rate'] ?? 0 }}% التزام / {{ $summaryData['preventive_deviation_rate'] ?? 0 }}% انحراف</span>
                </div>
                <div class="h-4 w-full overflow-hidden rounded-full bg-rose-100">
                    <div class="h-full rounded-full bg-rose-600 transition-all" style="width: {{ min(100, (int) ($summaryData['preventive_maintenance_rate'] ?? 0)) }}%"></div>
                </div>
            </div>

            {{-- Extremes --}}
            <div class="grid grid-cols-2 gap-3 pt-2">
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3">
                    <p class="text-[11px] font-bold text-rose-700">أعلى يوم انحراف وقائي</p>
                    @if (! empty($extremes['worst_day']))
                        <p class="mt-1 text-lg font-black text-rose-900 tabular-nums">
                            يوم {{ $extremes['worst_day']['day_number'] }} — {{ $extremes['worst_day']['preventive_deviation_rate'] }}%
                        </p>
                    @else
                        <p class="mt-1 text-sm font-bold text-slate-500">—</p>
                    @endif
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
                    <p class="text-[11px] font-bold text-emerald-700">أفضل يوم التزام وقائي</p>
                    @if (! empty($extremes['best_day']))
                        <p class="mt-1 text-lg font-black text-emerald-900 tabular-nums">
                            يوم {{ $extremes['best_day']['day_number'] }} — {{ $extremes['best_day']['preventive_maintenance_rate'] }}%
                        </p>
                    @else
                        <p class="mt-1 text-sm font-bold text-slate-500">—</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Distribution by Deviation Tier --}}
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-base font-black text-slate-950">تصنيف أيام العمل حسب حدة الانحراف الوقائي</h3>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-700">{{ $summaryData['active_days'] ?? 0 }} يوم</span>
            </div>

            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-2xl border-2 border-rose-300 bg-rose-50 p-4">
                    <p class="text-xs font-black text-rose-800">انحراف حرج</p>
                    <p class="text-[11px] font-bold text-rose-600 mt-0.5">(25% فأكثر)</p>
                    <p class="mt-2 text-3xl font-black text-rose-900 tabular-nums">{{ $tiers['high_deviation'] ?? 0 }}</p>
                    <p class="text-[11px] font-bold text-rose-700 mt-1">يوم</p>
                </div>
                <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-4">
                    <p class="text-xs font-black text-amber-800">انحراف متوسط</p>
                    <p class="text-[11px] font-bold text-amber-700 mt-0.5">(10% – 24%)</p>
                    <p class="mt-2 text-3xl font-black text-amber-900 tabular-nums">{{ $tiers['moderate_deviation'] ?? 0 }}</p>
                    <p class="text-[11px] font-bold text-amber-700 mt-1">يوم</p>
                </div>
                <div class="rounded-2xl border-2 border-emerald-300 bg-emerald-50 p-4">
                    <p class="text-xs font-black text-emerald-800">منضبط</p>
                    <p class="text-[11px] font-bold text-emerald-700 mt-0.5">(أقل من 10%)</p>
                    <p class="mt-2 text-3xl font-black text-emerald-900 tabular-nums">{{ $tiers['compliant'] ?? 0 }}</p>
                    <p class="text-[11px] font-bold text-emerald-700 mt-1">يوم</p>
                </div>
            </div>

            <p class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-700 leading-relaxed">
                الهدف التنفيذي هو نقل كافة الأيام من المنطقة الحمراء (≥ 25%) إلى المنطقة الخضراء (&lt; 10%) عبر ضبط جدول الصيانة الوقائية وتأمين البديل المعتمد أثناء الإجازات.
            </p>
        </div>
    </section>

    {{-- 3. Root Causes Analysis --}}
    <section class="rounded-2xl border-2 border-slate-900 bg-white p-5 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h3 class="text-base sm:text-lg font-black text-slate-950">الأسباب الجذرية المرصودة لانحراف الصيانة</h3>
            <span class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-black text-rose-700 border border-rose-200">{{ count($rootCauses) }} محاور رئيسية</span>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @foreach ($rootCauses as $index => $cause)
                @php
                    $toneClasses = match ($cause['tone'] ?? 'slate') {
                        'rose' => 'border-rose-200 bg-rose-50/50',
                        'amber' => 'border-amber-200 bg-amber-50/50',
                        'sky' => 'border-sky-200 bg-sky-50/50',
                        default => 'border-slate-200 bg-slate-50/50',
                    };
                    $badgeClasses = match ($cause['tone'] ?? 'slate') {
                        'rose' => 'bg-rose-100 text-rose-800',
                        'amber' => 'bg-amber-100 text-amber-900',
                        'sky' => 'bg-sky-100 text-sky-800',
                        default => 'bg-slate-200 text-slate-800',
                    };
                @endphp
                <div class="rounded-2xl border-2 {{ $toneClasses }} p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-950 text-xs font-black text-white">{{ $index + 1 }}</span>
                            <h4 class="text-sm sm:text-base font-black text-slate-950">{{ $cause['title'] }}</h4>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-black {{ $badgeClasses }}">{{ $cause['metric'] }}</span>
                    </div>
                    <p class="text-xs sm:text-sm font-semibold text-slate-700 leading-relaxed">{{ $cause['detail'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 4. Top Highest-Deviation Days Table --}}
    @if ($worstDays !== [])
        <section class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-xs">
            <div class="border-b-2 border-slate-900 bg-slate-100 px-5 py-3.5 flex items-center justify-between">
                <h3 class="text-base font-black text-slate-950">أعلى الأيام انحرافاً في الصيانة الوقائية (للمراجعة الفورية)</h3>
                <span class="text-xs font-bold text-slate-600">مرتبة تنازلياً من الأعلى انحرافاً</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-center text-sm">
                    <thead>
                        <tr class="border-b-2 border-slate-900 bg-slate-950 text-white">
                            <th class="border-e-2 border-slate-700 px-3 py-3 text-xs font-black">التاريخ (اليوم)</th>
                            <th class="border-e-2 border-slate-700 px-4 py-3 text-xs font-black">الصيانة اليومية</th>
                            <th class="border-e-2 border-slate-700 px-4 py-3 text-xs font-black">الصيانة الوقائية</th>
                            <th class="border-e-2 border-slate-700 px-4 py-3 text-xs font-black">انحراف اليومية</th>
                            <th class="border-e-2 border-slate-700 px-4 py-3 text-xs font-black">انحراف الوقائية</th>
                            <th class="px-4 py-3 text-xs font-black">التقييم</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($worstDays as $day)
                            <tr class="border-b-2 border-slate-300 odd:bg-white even:bg-slate-50/70">
                                <td class="border-e-2 border-slate-300 px-3 py-2.5 font-black text-slate-950 tabular-nums">يوم {{ $day['day_number'] }}</td>
                                <td class="border-e-2 border-slate-300 px-4 py-2.5 font-black text-emerald-800 tabular-nums">{{ $day['daily_maintenance_rate'] }}%</td>
                                <td class="border-e-2 border-slate-300 px-4 py-2.5 font-black text-sky-900 tabular-nums">{{ $day['preventive_maintenance_rate'] }}%</td>
                                <td class="border-e-2 border-slate-300 px-4 py-2.5 font-black text-blue-800 tabular-nums">{{ $day['daily_deviation_rate'] }}%</td>
                                <td class="border-e-2 border-slate-300 px-4 py-2.5 font-black text-rose-700 tabular-nums">{{ $day['preventive_deviation_rate'] }}%</td>
                                <td class="px-4 py-2.5">
                                    @if ($day['preventive_deviation_rate'] >= 25)
                                        <span class="inline-flex rounded-full border border-rose-300 bg-rose-100 px-2.5 py-0.5 text-xs font-black text-rose-800">انحراف مرتفع</span>
                                    @elseif ($day['preventive_deviation_rate'] >= 10)
                                        <span class="inline-flex rounded-full border border-amber-300 bg-amber-100 px-2.5 py-0.5 text-xs font-black text-amber-900">انحراف متوسط</span>
                                    @else
                                        <span class="inline-flex rounded-full border border-emerald-300 bg-emerald-100 px-2.5 py-0.5 text-xs font-black text-emerald-800">ممتاز</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- 5. Actionable Remediation Plan Matrix --}}
    <section class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-xs">
        <div class="border-b-2 border-slate-900 bg-emerald-950 px-5 py-4 text-white flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base sm:text-lg font-black">خطة وطرق معالجة انحراف الصيانة</h3>
                <p class="text-xs font-semibold text-emerald-200">إجراءات تنفيذية عملية لخفض الانحراف الوقائي ورفع جاهزية المعدات</p>
            </div>
            <span class="inline-flex w-fit rounded-xl bg-white/15 px-3 py-1.5 text-xs font-black text-white">5 إجراءات علاجية معتمدة</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-start text-sm">
                <thead>
                    <tr class="border-b-2 border-slate-900 bg-slate-100 text-slate-950">
                        <th class="border-e-2 border-slate-300 px-3 py-3 text-center text-xs font-black">الأولوية</th>
                        <th class="border-e-2 border-slate-300 px-4 py-3 text-xs font-black">محور المعالجة</th>
                        <th class="border-e-2 border-slate-300 px-4 py-3 text-xs font-black">المشكلة المرصودة</th>
                        <th class="border-e-2 border-slate-300 px-4 py-3 text-xs font-black">طريقة المعالجة والإجراء المقترح</th>
                        <th class="border-e-2 border-slate-300 px-4 py-3 text-center text-xs font-black">الجهة المسؤولة</th>
                        <th class="px-4 py-3 text-xs font-black">الأثر المستهدف</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($remediationPlan as $step)
                        <tr class="border-b-2 border-slate-300 odd:bg-white even:bg-slate-50/60 align-top">
                            <td class="whitespace-nowrap border-e-2 border-slate-300 px-3 py-3.5 text-center">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-black {{ $step['priority_class'] }}">
                                    {{ $step['priority'] }}
                                </span>
                            </td>
                            <td class="border-e-2 border-slate-300 px-4 py-3.5 font-black text-slate-950 min-w-[160px]">
                                {{ $step['axis'] }}
                            </td>
                            <td class="border-e-2 border-slate-300 px-4 py-3.5 text-xs sm:text-sm font-semibold text-slate-700 min-w-[200px] leading-relaxed">
                                {{ $step['diagnosis'] }}
                            </td>
                            <td class="border-e-2 border-slate-300 px-4 py-3.5 text-xs sm:text-sm font-bold text-slate-900 min-w-[260px] leading-relaxed">
                                {{ $step['action'] }}
                            </td>
                            <td class="whitespace-nowrap border-e-2 border-slate-300 px-4 py-3.5 text-center text-xs font-black text-slate-800">
                                {{ $step['owner'] }}
                            </td>
                            <td class="px-4 py-3.5 text-xs sm:text-sm font-black text-emerald-800 min-w-[180px] leading-relaxed">
                                {{ $step['target'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>

