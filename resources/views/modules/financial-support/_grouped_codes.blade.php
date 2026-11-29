@php
    $rows = $groupedCodes['rows'] ?? [];
    $totals = $groupedCodes['totals'] ?? [
        'months' => [8 => 0, 9 => 0, 10 => 0, 11 => 0],
        'grand_total' => 0,
        'unique_codes_count' => 0,
        'recurring_codes_count' => 0,
        'total_transfers_count' => 0,
    ];
    $orderedMonths = $groupedCodes['months'] ?? [8, 9, 10, 11];
@endphp

<div class="space-y-4 p-4 sm:p-5">
    {{-- Executive KPI Strip --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border-2 border-indigo-900 bg-indigo-50/70 p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-indigo-900">إجمالي الأكواد الفريدة</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-indigo-950 tabular-nums">{{ number_format((int) $totals['unique_codes_count']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-rose-700 bg-rose-50/70 p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-rose-800">أكواد متكررة الصرف</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-rose-700 tabular-nums">{{ number_format((int) $totals['recurring_codes_count']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-slate-600">إجمالي التحويلات (8 – 12)</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-slate-950 tabular-nums">{{ number_format((int) $totals['total_transfers_count']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-emerald-700 bg-emerald-50/70 p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-emerald-900">إجمالي المبالغ (ر.س)</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-emerald-800 tabular-nums">{{ number_format((float) $totals['grand_total'], 0) }}</p>
        </div>
    </div>

    {{-- Grouped Codes Table: Months 8 -> 12 --}}
    <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
        <div class="bg-indigo-950 px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 text-white">
            <h3 class="text-base sm:text-lg font-black">تجميع الأكواد المتشابهة ومبالغ الدعم المالي بالترتيب (شهر 8 إلى شهر 12)</h3>
            <span class="rounded-lg bg-white/15 px-3 py-1 text-xs font-black text-indigo-100">مرتبة من الأعلى إجمالياً إلى الأقل</span>
        </div>

        <div class="max-h-[72vh] overflow-auto bg-white">
            <table class="executive-excel-table min-w-max w-full text-sm">
                <thead class="sticky top-0 z-20 bg-slate-950 text-xs sm:text-sm font-black text-white">
                    <tr>
                        <th scope="col" class="sticky top-0 z-20 w-12 bg-slate-950 px-3 py-3.5 text-center">م</th>
                        <th scope="col" class="sticky top-0 z-20 bg-slate-950 px-4 py-3.5 text-center whitespace-nowrap">كود المعدة</th>
                        <th scope="col" class="sticky top-0 z-20 bg-slate-950 px-4 py-3.5 text-center whitespace-nowrap">نوع المعدة</th>
                        <th scope="col" class="sticky top-0 z-20 bg-slate-950 px-4 py-3.5 text-center whitespace-nowrap">الفرع</th>
                        <th scope="col" class="sticky top-0 z-20 bg-amber-900 px-3 py-3.5 text-center text-amber-100 whitespace-nowrap">عدد المرات</th>
                        @foreach ($orderedMonths as $m)
                            <th scope="col" class="sticky top-0 z-20 bg-slate-900 px-4 py-3.5 text-center whitespace-nowrap">
                                <a
                                    href="{{ route('financial-support.index', ['month' => $m]) }}"
                                    title="الانتقال إلى كشف شهر {{ $m }}"
                                    class="hover:text-sky-300 hover:underline transition"
                                >
                                    شهر {{ $m }}
                                </a>
                            </th>
                        @endforeach
                        <th scope="col" class="sticky top-0 z-20 bg-emerald-900 px-4 py-3.5 text-center text-emerald-100 whitespace-nowrap">الإجمالي (ر.س)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $idx => $row)
                        <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-indigo-50/50 transition-colors">
                            <td class="bg-slate-100 px-3 py-3 text-center font-black text-slate-950 tabular-nums">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if ($row['raw_code'] !== '')
                                    <a
                                        href="{{ route('financial-support.index', ['month' => 'all', 'search' => $row['raw_code']]) }}"
                                        title="عرض جميع تحويلات هذا الكود"
                                        class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs sm:text-sm font-black text-slate-950 ring-1 ring-inset ring-slate-300 hover:bg-indigo-700 hover:text-white transition"
                                        dir="ltr"
                                    >
                                        {{ $row['equipment_code'] }}
                                    </a>
                                @else
                                    <span class="font-bold text-slate-400">بدون كود</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-extrabold text-slate-900 whitespace-nowrap">{{ $row['equipment_type'] }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if ($row['branch'] !== '—')
                                    <span class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-xs sm:text-sm font-extrabold text-sky-900 ring-1 ring-inset ring-sky-600/25">
                                        {{ $row['branch'] }}
                                    </span>
                                @else
                                    <span class="font-bold text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap tabular-nums">
                                <span class="inline-flex items-center justify-center rounded-full px-2.5 py-0.5 text-xs sm:text-sm font-black {{ $row['is_recurring'] ? 'bg-rose-100 text-rose-800 ring-1 ring-inset ring-rose-600/35' : 'bg-slate-100 text-slate-800 ring-1 ring-inset ring-slate-300' }}">
                                    {{ $row['transfers_count'] }}
                                </span>
                            </td>
                            @foreach ($orderedMonths as $m)
                                @php $mVal = (float) ($row['months'][$m] ?? 0); @endphp
                                <td class="px-4 py-3 text-center whitespace-nowrap tabular-nums {{ $mVal > 0 ? 'font-black text-slate-950 bg-sky-50/40' : 'text-slate-300 font-bold' }}">
                                    @if ($mVal > 0)
                                        <a
                                            href="{{ route('financial-support.index', array_filter(['month' => $m, 'search' => $row['raw_code'] !== '' ? $row['raw_code'] : null])) }}"
                                            title="الانتقال إلى مبلغ {{ $row['equipment_code'] }} في شهر {{ $m }}"
                                            class="inline-flex items-center justify-center rounded-lg px-2.5 py-0.5 text-sm font-black text-blue-800 hover:bg-blue-700 hover:text-white transition"
                                        >
                                            {{ number_format($mVal, 0) }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endforeach
                            <td class="bg-emerald-50/80 px-4 py-3 text-center whitespace-nowrap text-base font-black text-emerald-950 tabular-nums">
                                {{ number_format((float) $row['total_amount'], 0) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center">
                                <p class="text-base font-black text-slate-900">لا توجد تحويلات مسجّلة في الشهور من 8 إلى 11</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (! empty($rows))
                    <tfoot class="sticky bottom-0 z-10 bg-slate-950 text-sm sm:text-base font-black text-white">
                        <tr>
                            <td colspan="4" class="bg-slate-950 px-4 py-3.5 text-center">الإجمالي العام ({{ number_format((int) $totals['unique_codes_count']) }} كود)</td>
                            <td class="bg-amber-800 px-3 py-3.5 text-center text-white tabular-nums">{{ number_format((int) $totals['total_transfers_count']) }}</td>
                            @foreach ($orderedMonths as $m)
                                <td class="bg-slate-900 px-4 py-3.5 text-center text-sky-300 tabular-nums">
                                    <a
                                        href="{{ route('financial-support.index', ['month' => $m]) }}"
                                        title="الانتقال إلى كشف شهر {{ $m }}"
                                        class="hover:text-white hover:underline transition"
                                    >
                                        {{ number_format((float) ($totals['months'][$m] ?? 0), 0) }}
                                    </a>
                                </td>
                            @endforeach
                            <td class="bg-emerald-800 px-4 py-3.5 text-center text-white tabular-nums">
                                {{ number_format((float) $totals['grand_total'], 0) }} ر.س
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

