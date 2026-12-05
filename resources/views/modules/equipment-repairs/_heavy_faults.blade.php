@php
    $rows = $heavyFaults['rows'] ?? [];
    $summary = $heavyFaults['summary'] ?? [
        'units_count' => 0,
        'records_count' => 0,
        'months' => [],
        'month_counts' => [],
    ];
    $months = $summary['months'] ?? [];
    $activeFilters = array_filter($filters ?? [], static fn (mixed $v): bool => $v !== null && $v !== '');
@endphp

<div class="space-y-5 p-4 sm:p-6">
    {{-- Summary KPIs --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-4 text-center shadow-xs">
            <p class="text-xs font-black text-slate-600">إجمالي المعدات والسيارات</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-slate-950 tabular-nums">{{ number_format((int) $summary['units_count']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-indigo-700 bg-indigo-50/75 p-4 text-center shadow-xs">
            <p class="text-xs font-black text-indigo-900">إجمالي الأعمال الثقيلة والعمرات</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-indigo-800 tabular-nums">{{ number_format((int) $summary['records_count']) }}</p>
        </div>
        @foreach ($months as $month)
            @php
                $mm = substr((string) $month, 5, 2);
                $cardStyle = match ($mm) {
                    '09' => 'border-emerald-700 bg-emerald-50/75 text-emerald-800',
                    '10' => 'border-amber-600 bg-amber-50/75 text-amber-800',
                    '11' => 'border-sky-700 bg-sky-50/75 text-sky-800',
                    default => 'border-slate-600 bg-slate-50 text-slate-800',
                };
            @endphp
            <div class="rounded-2xl border-2 p-4 text-center shadow-xs {{ $cardStyle }}">
                <p class="text-xs font-black">أعمال {{ \App\Models\EquipmentRepair::monthLabel($month) }}</p>
                <p class="mt-1 text-2xl sm:text-3xl font-black tabular-nums">{{ number_format((int) ($summary['month_counts'][$month] ?? 0)) }}</p>
            </div>
        @endforeach
    </div>

    {{-- Heavy Overhauls Table --}}
    <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-lg font-black">
                    إصلاح الأعطال الثقيلة — العمرات وتوضيب المكائن والجيرات
                </h3>
                <p class="mt-0.5 text-xs font-bold text-slate-300">
                    مرتبة زمنياً حسب تسلسل الأشهر المسجلة مع إظهار كود المعدة والنوع والفرع وملخص الأعمال المسجلة
                </p>
            </div>
            @if (auth()->user()?->canUsePageAction('equipment_repairs', 'export'))
            <a
                href="{{ route('equipment-repairs.export', array_merge($activeFilters, ['view' => 'heavy_faults'])) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-black text-white hover:bg-emerald-500 transition shrink-0"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>تصدير Excel</span>
            </a>
            @endif
        </div>

        <div class="max-h-[72vh] overflow-auto">
            <table class="min-w-full border-collapse text-sm">
                <thead class="sticky top-0 z-10 bg-slate-900 text-xs font-black text-white">
                    <tr>
                        <th scope="col" class="w-12 border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">كود المعدة</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">النوع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الفرع</th>
                        <th scope="col" class="min-w-80 border-b-2 border-slate-700 px-4 py-3.5 text-start">ملخص الأعمال المسجلة (مرتبة زمنياً حسب الأشهر)</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-200">
                    @forelse ($rows as $row)
                        <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-indigo-50/40 transition-colors">
                            <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-800 tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                                <a
                                    href="{{ route('equipment-repairs.index', ['view' => 'list', 'equipment_code' => $row['equipment_code']]) }}"
                                    class="inline-block rounded-lg bg-slate-900 px-3 py-1 font-mono text-xs font-black text-white hover:bg-indigo-700 transition"
                                    dir="ltr"
                                >
                                    {{ $row['equipment_code'] }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center text-xs font-extrabold text-slate-800">
                                {{ $row['vehicle_type'] }}
                            </td>
                            <td class="border-e border-slate-200 px-4 py-3 text-center">
                                <span class="inline-flex items-center rounded-full bg-sky-100 px-3 py-1 text-xs font-black text-sky-950 ring-1 ring-inset ring-sky-600/25">
                                    {{ $row['branch'] }}
                                </span>
                                <p class="mt-1 text-[10px] font-semibold text-slate-500">{{ $row['site_location'] }}</p>
                            </td>
                            <td class="min-w-80 max-w-2xl px-4 py-3 text-start">
                                <ul class="divide-y divide-slate-100 text-xs font-bold text-slate-900">
                                    @foreach ($row['works'] as $work)
                                        @php
                                            $mm = substr((string) ($work['report_month'] ?? ''), 5, 2);
                                            $monthPill = match ($mm) {
                                                '09' => 'bg-emerald-100 text-emerald-950 ring-1 ring-inset ring-emerald-600/25',
                                                '10' => 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-600/25',
                                                '11' => 'bg-sky-100 text-sky-950 ring-1 ring-inset ring-sky-600/25',
                                                '12' => 'bg-indigo-100 text-indigo-950 ring-1 ring-inset ring-indigo-600/25',
                                                default => 'bg-slate-100 text-slate-900 ring-1 ring-inset ring-slate-400/25',
                                            };
                                        @endphp
                                        <li class="flex flex-wrap items-start gap-2 py-1.5 first:pt-0 last:pb-0 leading-relaxed">
                                            <span class="shrink-0 rounded px-2 py-0.5 text-[10px] font-black tabular-nums {{ $monthPill }}">
                                                {{ $work['month_label'] }}@if ($work['date'] !== '—') • {{ $work['date'] }}@endif
                                            </span>
                                            <span class="shrink-0 rounded bg-rose-50 px-2 py-0.5 text-[10px] font-black text-rose-800 ring-1 ring-inset ring-rose-600/20">
                                                {{ $work['category'] }}
                                            </span>
                                            <span class="flex-1 min-w-52">{{ $work['report'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-sm font-bold text-slate-500">لا توجد أعمال عمرات أو أعطال ثقيلة مطابقة للفلتر الحالي</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
