@php
    $categories = $recurringFaults['categories'] ?? [];
    $repeatedEquipmentMonths = $recurringFaults['repeated_equipment_months'] ?? [];
    $repeatedSameFault = $recurringFaults['repeated_equipment_categories'] ?? [];
    $totalRepairs = (int) ($recurringFaults['total_repairs'] ?? 0);
    $activeFilters = array_filter($filters ?? [], static fn (mixed $v): bool => $v !== null && $v !== '');
    $eqOctTotal = array_sum(array_column($repeatedEquipmentMonths, 'oct_count'));
    $eqNovTotal = array_sum(array_column($repeatedEquipmentMonths, 'nov_count'));
    $eqAllTotal = array_sum(array_column($repeatedEquipmentMonths, 'total_count'));
    $catOctTotal = array_sum(array_column($categories, 'oct_count'));
    $catNovTotal = array_sum(array_column($categories, 'nov_count'));
@endphp

<div class="space-y-6 p-4 sm:p-6">
    {{-- 1. Equipment & Workshop Monthly Comparison (Month 10 vs Month 11) --}}
    <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-lg font-black">
                    تكرار إصلاح المعدات والسيارات حسب الورشة — مقارنة شهر 10 وشهر 11 ({{ count($repeatedEquipmentMonths) }} معدة متكررة)
                </h3>
                <p class="mt-0.5 text-xs font-bold text-slate-300">
                    يعرض كود المعدة والورشة/الموقع وعدد مرات إصلاحها في شهر أكتوبر (10) وشهر نوفمبر (11)
                </p>
            </div>
            <a
                href="{{ route('equipment-repairs.export', array_merge($activeFilters, ['view' => 'recurring_faults', 'section' => 'equipment'])) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-black text-white hover:bg-emerald-500 transition shrink-0"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>تصدير Excel</span>
            </a>
        </div>

        <div class="max-h-[60vh] overflow-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead class="sticky top-0 z-10 bg-slate-900 text-xs font-black text-white">
                    <tr>
                        <th scope="col" class="w-12 border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">كود المعدة والنوع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">الورشة / الموقع والفرع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-amber-500 bg-amber-950/60 px-4 py-3.5 text-center text-amber-200">مرات الإصلاح (شهر 10)</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-sky-500 bg-sky-950/60 px-4 py-3.5 text-center text-sky-200">مرات الإصلاح (شهر 11)</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-rose-500 bg-rose-950/60 px-4 py-3.5 text-center text-rose-200">الإجمالي</th>
                        <th scope="col" class="min-w-60 border-b-2 border-slate-700 px-4 py-3.5 text-start">أبرز الأعطال المتكررة</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-200">
                    @forelse ($repeatedEquipmentMonths as $item)
                        <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-indigo-50/45 transition-colors">
                            <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-800 tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                                <a
                                    href="{{ route('equipment-repairs.index', ['view' => 'list', 'equipment_code' => $item['equipment_code']]) }}"
                                    class="inline-block rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white hover:bg-indigo-700 transition"
                                    dir="ltr"
                                >
                                    {{ $item['equipment_code'] }}
                                </a>
                                <span class="block text-[10px] font-bold text-slate-500 mt-0.5">{{ $item['vehicle_type'] }}</span>
                            </td>
                            <td class="border-e border-slate-200 px-4 py-3 text-start">
                                <p class="text-xs font-black text-slate-900">{{ $item['workshop'] }}</p>
                                <p class="mt-0.5 text-[11px] font-bold text-slate-500">{{ $item['branch'] }}</p>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-amber-50/35 px-4 py-3 text-center tabular-nums">
                                <span class="inline-flex min-w-9 items-center justify-center rounded-lg px-2.5 py-1 text-xs font-black {{ $item['oct_count'] > 0 ? 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-600/30' : 'bg-slate-100 text-slate-400' }}">
                                    {{ $item['oct_count'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-sky-50/35 px-4 py-3 text-center tabular-nums">
                                <span class="inline-flex min-w-9 items-center justify-center rounded-lg px-2.5 py-1 text-xs font-black {{ $item['nov_count'] > 0 ? 'bg-sky-100 text-sky-950 ring-1 ring-inset ring-sky-600/30' : 'bg-slate-100 text-slate-400' }}">
                                    {{ $item['nov_count'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-rose-50/35 px-4 py-3 text-center tabular-nums">
                                <span class="inline-flex min-w-10 items-center justify-center rounded-lg px-2.5 py-1 text-xs font-black {{ $item['total_count'] >= 4 ? 'bg-rose-600 text-white' : 'bg-slate-900 text-white' }}">
                                    {{ $item['total_count'] }}×
                                </span>
                            </td>
                            <td class="min-w-60 px-4 py-3 text-start text-xs font-bold text-slate-700">
                                {{ $item['top_faults'] ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm font-bold text-slate-500">لا توجد معدات متكررة الأعطال ضمن الفلتر الحالي</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($repeatedEquipmentMonths) > 0)
                    <tfoot class="sticky bottom-0 bg-slate-950 text-sm font-black text-white">
                        <tr>
                            <td colspan="3" class="border-e border-slate-700 px-4 py-3 text-center">إجمالي بلاغات المعدات المتكررة</td>
                            <td class="border-e border-slate-700 bg-amber-900/70 px-4 py-3 text-center tabular-nums">{{ number_format($eqOctTotal) }}</td>
                            <td class="border-e border-slate-700 bg-sky-900/70 px-4 py-3 text-center tabular-nums">{{ number_format($eqNovTotal) }}</td>
                            <td class="border-e border-slate-700 bg-rose-900/70 px-4 py-3 text-center tabular-nums">{{ number_format($eqAllTotal) }}</td>
                            <td class="px-4 py-3 text-center">—</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- 2. Recurring Fault Categories Distribution --}}
    <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-lg font-black">
                    تحليل الأعطال المتكررة حسب التصنيف الفني ({{ count($categories) }} تصنيف)
                </h3>
                <p class="mt-0.5 text-xs font-bold text-slate-300">
                    اضغط على أي تصنيف لعرض جميع سجلات الإصلاح التابعة له
                </p>
            </div>
            <a
                href="{{ route('equipment-repairs.export', array_merge($activeFilters, ['view' => 'recurring_faults', 'section' => 'categories'])) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-black text-white hover:bg-emerald-500 transition shrink-0"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>تصدير Excel</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead class="bg-slate-900 text-xs font-black text-white">
                    <tr>
                        <th scope="col" class="w-12 border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">تصنيف العطل</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">عدد البلاغات</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-amber-500 bg-amber-950/60 px-4 py-3.5 text-center text-amber-200">شهر 10</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-sky-500 bg-sky-950/60 px-4 py-3.5 text-center text-sky-200">شهر 11</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">النسبة %</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">المعدات المتأثرة</th>
                        <th scope="col" class="min-w-56 border-b-2 border-slate-700 px-4 py-3.5 text-start">أبرز الفروع والمعدات المتأثرة</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-200">
                    @foreach ($categories as $cat)
                        <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-amber-50/45 transition-colors">
                            <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-800 tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-start">
                                <a
                                    href="{{ route('equipment-repairs.index', ['view' => 'list', 'fault_category' => $cat['category']]) }}"
                                    class="text-sm font-black text-slate-950 hover:text-indigo-700 hover:underline"
                                >
                                    {{ $cat['category'] }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center tabular-nums">
                                <span class="inline-flex min-w-10 items-center justify-center rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-black text-white">
                                    {{ number_format((int) $cat['count']) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-amber-50/35 px-4 py-3 text-center text-xs font-black text-amber-900 tabular-nums">
                                {{ number_format((int) ($cat['oct_count'] ?? 0)) }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-sky-50/35 px-4 py-3 text-center text-xs font-black text-sky-900 tabular-nums">
                                {{ number_format((int) ($cat['nov_count'] ?? 0)) }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center tabular-nums">
                                <div class="flex flex-col items-center gap-1 min-w-20">
                                    <span class="text-xs font-black text-slate-900">{{ number_format((float) $cat['count_pct'], 1) }}%</span>
                                    <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $cat['is_admin'] ? 'bg-slate-500' : 'bg-amber-500' }}" style="width: {{ min(100, $cat['count_pct']) }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center text-sm font-black text-indigo-800 tabular-nums">
                                {{ number_format((int) $cat['unique_units']) }}
                            </td>
                            <td class="min-w-56 px-4 py-3 text-start text-xs font-bold text-slate-700">
                                @if (! empty($cat['top_branches']))
                                    <p class="text-slate-900">{{ implode(' • ', $cat['top_branches']) }}</p>
                                @endif
                                @if (! empty($cat['top_units']))
                                    <p class="mt-0.5 font-mono text-[11px] text-indigo-700" dir="ltr">{{ implode(', ', $cat['top_units']) }}</p>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-950 text-sm font-black text-white">
                    <tr>
                        <td colspan="2" class="border-e border-slate-700 px-4 py-3.5 text-center">الإجمالي العام</td>
                        <td class="border-e border-slate-700 px-4 py-3.5 text-center tabular-nums">{{ number_format($totalRepairs) }}</td>
                        <td class="border-e border-slate-700 bg-amber-900/70 px-4 py-3.5 text-center tabular-nums">{{ number_format($catOctTotal) }}</td>
                        <td class="border-e border-slate-700 bg-sky-900/70 px-4 py-3.5 text-center tabular-nums">{{ number_format($catNovTotal) }}</td>
                        <td class="border-e border-slate-700 px-4 py-3.5 text-center tabular-nums">100%</td>
                        <td class="border-e border-slate-700 px-4 py-3.5 text-center">—</td>
                        <td class="px-4 py-3.5 text-center">—</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- 3. Repeated Same-Fault on Same Equipment --}}
    <div class="overflow-hidden rounded-2xl border-2 border-rose-800 bg-white shadow-sm">
        <div class="bg-rose-950 px-5 py-3.5 text-white">
            <h3 class="text-base sm:text-lg font-black">
                معدات وسيارات تكرر فيها نفس نوع العطل مرتين فأكثر ({{ count($repeatedSameFault) }} حالة)
            </h3>
            <p class="mt-0.5 text-xs font-bold text-rose-200">
                حالات تستدعي الفحص الجذري لأن نفس العطل تكرر على نفس المعدة مع تفصيل الورشة وعدد مرات التكرار في شهر 10 وشهر 11
            </p>
        </div>

        <div class="max-h-[55vh] overflow-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead class="sticky top-0 z-10 bg-slate-900 text-xs font-black text-white">
                    <tr>
                        <th scope="col" class="w-12 border-b-2 border-e border-slate-700 px-3 py-3 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3 text-center">الكود والنوع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3 text-start">الورشة والفرع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3 text-center">العطل المتكرر</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-amber-500 bg-amber-950/60 px-3 py-3 text-center text-amber-200">شهر 10</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-sky-500 bg-sky-950/60 px-3 py-3 text-center text-sky-200">شهر 11</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3 text-center">التكرار</th>
                        <th scope="col" class="min-w-64 border-b-2 border-slate-700 px-4 py-3 text-start">تفاصيل البلاغات المتكررة</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-200">
                    @forelse ($repeatedSameFault as $item)
                        <tr class="odd:bg-white even:bg-rose-50/35 hover:bg-rose-50/70 transition-colors">
                            <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-2.5 text-center text-xs font-black tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-2.5 text-center">
                                <a
                                    href="{{ route('equipment-repairs.index', ['view' => 'list', 'equipment_code' => $item['equipment_code']]) }}"
                                    class="inline-block rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white hover:bg-indigo-700"
                                    dir="ltr"
                                >
                                    {{ $item['equipment_code'] }}
                                </a>
                                <span class="block text-[10px] font-bold text-slate-500 mt-0.5">{{ $item['vehicle_type'] }}</span>
                            </td>
                            <td class="border-e border-slate-200 px-4 py-2.5 text-start">
                                <p class="text-xs font-black text-slate-900">{{ $item['workshop'] }}</p>
                                <p class="mt-0.5 text-[10px] font-bold text-slate-500">{{ $item['branch'] }}</p>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-2.5 text-center">
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-black text-amber-950">
                                    {{ $item['fault_category'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-amber-50/35 px-3 py-2.5 text-center text-xs font-black text-amber-900 tabular-nums">
                                {{ $item['oct_count'] }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-sky-50/35 px-3 py-2.5 text-center text-xs font-black text-sky-900 tabular-nums">
                                {{ $item['nov_count'] }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-2.5 text-center tabular-nums">
                                <span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-black text-white">
                                    {{ $item['occurrences'] }}×
                                </span>
                            </td>
                            <td class="min-w-64 px-4 py-2.5 text-start text-xs font-bold text-slate-700">
                                {{ $item['details'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-sm font-bold text-slate-500">لا توجد حالات تكرار لنفس العطل ضمن الفلتر الحالي</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

