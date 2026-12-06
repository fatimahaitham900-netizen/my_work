@php
    $pKpis = $preventiveKpis ?? ['total' => 0, 'repeated_equipment' => 0, 'days_count' => 0, 'unique_equipment' => 0];
    $pOptions = $preventiveOptions ?? ['branches' => [], 'equipment_types' => [], 'report_dates' => []];
    $pCum = $preventiveCumulative ?? ['month_label' => now()->format('m/Y'), 'days' => range(1, 31), 'rows' => [], 'day_totals' => [], 'grand_total' => 0];
    $repeatMap = $preventiveRepeatCounts ?? [];
    $activeFilters = array_filter([
        'search' => $filters['search'] ?? '',
        'branch' => $filters['branch'] ?? '',
        'equipment_type' => $filters['equipment_type'] ?? '',
        'report_date' => $filters['report_date'] ?? '',
        'repeated_only' => $filters['repeated_only'] ?? '',
    ], static fn (mixed $v): bool => $v !== null && $v !== '');
@endphp

<div x-data="{ showImportModal: false, showCreateModal: false, showPurgeModal: false, displayMode: 'list' }" class="space-y-5">
    {{-- KPI Strip for انحراف الصيانة الوقائية --}}
    <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-4 text-center shadow-xs">
            <p class="text-xs font-black text-slate-600">إجمالي السجلات المتراكمة</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-slate-950 tabular-nums">{{ number_format((int) $pKpis['total']) }}</p>
        </div>
        <a
            href="{{ route('maintenance-deviations.index', ['view' => 'preventive', 'repeated_only' => ($filters['repeated_only'] ?? '') === '1' ? '' : '1']) }}"
            class="rounded-2xl border-2 border-rose-600 bg-rose-50/75 p-4 text-center shadow-xs hover:bg-rose-100/80 transition"
        >
            <p class="text-xs font-black text-rose-900">معدات متكررة في التقارير (2× فأكثر)</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-rose-700 tabular-nums">{{ number_format((int) $pKpis['repeated_equipment']) }}</p>
        </a>
        <div class="rounded-2xl border-2 border-sky-700 bg-sky-50/70 p-4 text-center shadow-xs">
            <p class="text-xs font-black text-sky-900">عدد التقارير / الأيام</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-sky-800 tabular-nums">{{ number_format((int) $pKpis['days_count']) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-emerald-700 bg-emerald-50/70 p-4 text-center shadow-xs">
            <p class="text-xs font-black text-emerald-900">عدد المعدات الفريدة</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-emerald-800 tabular-nums">{{ number_format((int) $pKpis['unique_equipment']) }}</p>
        </div>
    </section>

    {{-- Toolbar & Filters --}}
    <form method="GET" action="{{ route('maintenance-deviations.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs space-y-3">
        <input type="hidden" name="view" value="preventive">

        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2">
                @can('create', \App\Models\MaintenanceDeviation::class)
                    <button
                        type="button"
                        @click="showImportModal = true"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2 text-xs font-black text-rose-900 hover:bg-rose-600 hover:text-white transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>استيراد يومي تراكمي (CSV/Excel)</span>
                    </button>

                    <button
                        type="button"
                        @click="showCreateModal = true"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-950 px-3.5 py-2 text-xs font-black text-white hover:bg-slate-800 transition cursor-pointer"
                    >
                        <span>+ إضافة سجل وقائي</span>
                    </button>
                @endcan

                <a
                    :href="displayMode === 'cumulative' ? @js(route('maintenance-deviations.preventive.export', array_merge($activeFilters, ['mode' => 'cumulative']))) : @js(route('maintenance-deviations.preventive.export', $activeFilters))"
                    href="{{ route('maintenance-deviations.preventive.export', $activeFilters) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-black text-emerald-900 hover:bg-emerald-600 hover:text-white transition"
                >
                    <span>تصدير Excel</span>
                </a>

                @can('delete-deviations')
                    <button
                        type="button"
                        @click="showPurgeModal = true"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-black text-rose-800 hover:bg-rose-600 hover:text-white transition cursor-pointer"
                    >
                        <span>حذف جميع البيانات</span>
                    </button>
                @endcan
            </div>

            <div class="flex flex-1 min-w-60 max-w-md items-center gap-2">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="ابحث بالكود، نوع المعدة، الفرع، الأصناف، أو الملاحظات..."
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white focus:outline-none"
                >
                <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-black text-white hover:bg-slate-800 transition cursor-pointer">بحث</button>
                @if ($activeFilters !== [])
                    <a href="{{ route('maintenance-deviations.index', ['view' => 'preventive']) }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">إعادة ضبط</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الفرع</label>
                <select name="branch" onchange="this.form.submit()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الفروع</option>
                    @foreach ($pOptions['branches'] as $branch)
                        <option value="{{ $branch }}" @selected(($filters['branch'] ?? '') === $branch)>{{ $branch }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">نوع المعدة</label>
                <select name="equipment_type" onchange="this.form.submit()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الأنواع</option>
                    @foreach ($pOptions['equipment_types'] as $type)
                        <option value="{{ $type }}" @selected(($filters['equipment_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">تاريخ التقرير</label>
                <select name="report_date" onchange="this.form.submit()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none" dir="ltr">
                    <option value="">جميع التواريخ</option>
                    @foreach ($pOptions['report_dates'] as $dt)
                        <option value="{{ $dt }}" @selected(($filters['report_date'] ?? '') === $dt)>{{ \Illuminate\Support\Carbon::parse($dt)->format('d/m/Y') }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">التكرار في التقارير</label>
                <select name="repeated_only" onchange="this.form.submit()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع المعدات</option>
                    <option value="1" @selected(($filters['repeated_only'] ?? '') === '1')>المعدات المتكررة فقط (مرتين فأكثر)</option>
                </select>
            </div>
        </div>
    </form>

    {{-- Compact Toggle: السجل التفصيلي | تراكمي الصيانة الوقائية (1 - آخر الشهر) --}}
    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            @click="displayMode = 'list'"
            :class="displayMode === 'list' ? 'bg-slate-950 text-white border-slate-950 shadow-xs' : 'bg-white text-slate-800 border-slate-300 hover:bg-slate-50'"
            class="inline-flex items-center gap-1.5 rounded-xl border-2 px-3.5 py-2 text-xs font-black transition cursor-pointer"
        >
            <span>السجل التفصيلي</span>
            <span class="rounded-md bg-white/15 px-1.5 py-0.5 text-[11px] tabular-nums">{{ number_format($preventiveRecords->total()) }}</span>
        </button>
        <button
            type="button"
            @click="displayMode = 'cumulative'"
            :class="displayMode === 'cumulative' ? 'bg-rose-700 text-white border-rose-800 shadow-xs' : 'bg-rose-50 text-rose-950 border-rose-300 hover:bg-rose-100'"
            class="inline-flex items-center gap-1.5 rounded-xl border-2 px-3.5 py-2 text-xs font-black transition cursor-pointer"
        >
            <span>تراكمي الصيانة الوقائية (من يوم 1 إلى {{ count($pCum['days']) }})</span>
            <span class="rounded-md px-1.5 py-0.5 text-[11px] tabular-nums" :class="displayMode === 'cumulative' ? 'bg-white/20 text-white' : 'bg-rose-200/80 text-rose-950'">{{ count($pCum['rows']) }} معدة</span>
        </button>
    </div>

    {{-- Monthly Cumulative Matrix (Days 1..31) --}}
    <div x-show="displayMode === 'cumulative'" x-cloak class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-lg font-black">تراكمي انحراف الصيانة الوقائية — شهر {{ $pCum['month_label'] }} (من يوم 1 إلى {{ count($pCum['days']) }})</h3>
                <p class="mt-0.5 text-xs font-bold text-slate-300">يعرض كل معدة وأيام تكرارها في تقارير الصيانة الوقائية خلال الشهر وإجمالي مرات التكرار</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-xl bg-rose-500/25 px-3 py-1 text-xs font-black text-rose-100 tabular-nums">{{ count($pCum['rows']) }} معدة • {{ number_format((int) $pCum['grand_total']) }} تكرار</span>
                <a
                    href="{{ route('maintenance-deviations.preventive.export', array_merge($activeFilters, ['mode' => 'cumulative'])) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-black text-white hover:bg-emerald-500 transition"
                >
                    <span>تصدير Excel</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto max-h-[72vh]">
            <table class="min-w-full border-collapse text-xs sm:text-sm">
                <thead class="sticky top-0 z-10 bg-slate-900 text-xs font-black text-white">
                    <tr>
                        <th scope="col" class="w-10 border-b-2 border-e border-slate-700 px-2.5 py-3 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3 text-center">الكود</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3 text-center">نوع المعدة</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3 text-center">الفرع</th>
                        @foreach ($pCum['days'] as $dayNum)
                            <th scope="col" class="w-8 border-b-2 border-e border-slate-700 bg-slate-800 px-1.5 py-3 text-center font-mono text-[11px] text-sky-200">{{ $dayNum }}</th>
                        @endforeach
                        <th scope="col" class="whitespace-nowrap border-b-2 border-rose-500 bg-rose-900/70 px-3 py-3 text-center text-rose-100">إجمالي التكرار</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @forelse ($pCum['rows'] as $idx => $cRow)
                        @php
                            $tot = (int) $cRow['total_count'];
                            $totBadge = $tot >= 5 ? 'bg-rose-600 text-white' : ($tot >= 2 ? 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-500/40' : 'bg-sky-100 text-sky-950');
                        @endphp
                        <tr class="border-b border-slate-300 odd:bg-white even:bg-slate-50/85 hover:bg-rose-50/40">
                            <td class="border-e border-slate-300 bg-slate-100/70 px-2.5 py-2.5 text-center font-black tabular-nums">{{ $idx + 1 }}</td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-3 py-2.5 text-center">
                                <span dir="ltr" class="inline-flex rounded-lg bg-slate-900 px-2.5 py-0.5 font-mono text-xs font-black text-white">{{ $cRow['equipment_code'] }}</span>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-3 py-2.5 text-center text-xs font-black text-slate-900">{{ $cRow['equipment_type'] }}</td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-3 py-2.5 text-center text-xs font-bold text-sky-900">{{ $cRow['branch'] }}</td>
                            @foreach ($pCum['days'] as $dayNum)
                                <td class="border-e border-slate-200 px-1 py-2.5 text-center tabular-nums">
                                    @if (isset($cRow['day_marks'][$dayNum]))
                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-rose-100 text-[11px] font-black text-rose-900 ring-1 ring-inset ring-rose-500/40">1</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="whitespace-nowrap bg-rose-50/40 px-3 py-2.5 text-center tabular-nums">
                                <span class="inline-flex min-w-8 items-center justify-center rounded-lg px-2 py-0.5 text-xs font-black {{ $totBadge }}">{{ $tot }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + count($pCum['days']) }}" class="px-6 py-12 text-center text-sm font-bold text-slate-500">لا توجد بيانات متراكمة بعد</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($pCum['rows']) > 0)
                    <tfoot class="sticky bottom-0 bg-slate-950 text-xs font-black text-white">
                        <tr>
                            <td colspan="4" class="border-e border-slate-700 px-3 py-3 text-center">الإجمالي اليومي ({{ count($pCum['rows']) }} معدة)</td>
                            @foreach ($pCum['days'] as $dayNum)
                                @php $dt = (int) ($pCum['day_totals'][$dayNum] ?? 0); @endphp
                                <td class="border-e border-slate-700 bg-slate-900 px-1 py-3 text-center tabular-nums {{ $dt > 0 ? 'text-rose-300' : 'text-slate-600' }}">{{ $dt > 0 ? $dt : '—' }}</td>
                            @endforeach
                            <td class="bg-rose-700 px-3 py-3 text-center tabular-nums">{{ number_format((int) $pCum['grand_total']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Cumulative Preventive Table --}}
    <div x-show="displayMode === 'list'" class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-lg font-black">انحراف الصيانة الوقائية (سجل تراكمي وتتبع التكرار)</h3>
                <p class="mt-0.5 text-xs font-bold text-slate-300">يتم حفظ جميع تقارير خطة الصيانة الوقائية يومياً بشكل تراكمي مع احتساب عدد مرات تكرار كل معدة</p>
            </div>
            <span class="rounded-xl bg-white/15 px-3 py-1 text-xs font-black tabular-nums">{{ number_format($preventiveRecords->total()) }} سجل</span>
        </div>

        <div class="overflow-x-auto max-h-[72vh]">
            <table class="min-w-full border-collapse text-sm">
                <thead class="sticky top-0 z-10 bg-slate-900 text-xs sm:text-[13px] font-black text-white">
                    <tr>
                        <th scope="col" class="w-12 border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3.5 py-3.5 text-center">الفرع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3.5 py-3.5 text-center">نوع المعدة</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3.5 py-3.5 text-center">الكود</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-rose-500 bg-rose-950/70 px-3 py-3.5 text-center text-rose-200">التكرار</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">العداد</th>
                        <th scope="col" class="min-w-72 border-b-2 border-e border-slate-700 px-3.5 py-3.5 text-start">الأصناف (اسم الصنف)</th>
                        <th scope="col" class="min-w-52 border-b-2 border-e border-slate-700 px-3.5 py-3.5 text-start">الملاحظات</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-slate-700 px-3.5 py-3.5 text-center">تاريخ التقرير</th>
                        @can('delete-deviations')
                            <th scope="col" class="w-14 border-b-2 border-s border-slate-700 px-2 py-3.5 text-center">حذف</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @forelse ($preventiveRecords as $item)
                        @php
                            $rowNum = ($preventiveRecords->firstItem() ?? 1) + $loop->index;
                            $normCode = strtoupper(trim((string) ($item->equipment_code ?? '')));
                            $repCount = $normCode !== '' ? (int) ($repeatMap[$normCode] ?? 1) : 1;
                            $repBadge = $repCount >= 3
                                ? 'bg-rose-600 text-white'
                                : ($repCount === 2 ? 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-500/40' : 'bg-slate-100 text-slate-700');
                        @endphp
                        <tr class="border-b border-slate-300 odd:bg-white even:bg-slate-50/85 hover:bg-rose-50/40 transition-colors">
                            <td class="whitespace-nowrap border-e border-slate-300 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-900 tabular-nums">{{ $rowNum }}</td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-3.5 py-3 text-center">
                                @if ($item->branch)
                                    <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-black text-sky-950">{{ $item->branch }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-3.5 py-3 text-center text-xs sm:text-sm font-black text-slate-950">{{ $item->equipment_type ?: '—' }}</td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-3.5 py-3 text-center">
                                <span dir="ltr" class="inline-flex items-center rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white">{{ $item->equipment_code ?: '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 bg-rose-50/30 px-3 py-3 text-center tabular-nums">
                                <span class="inline-flex min-w-9 items-center justify-center rounded-lg px-2 py-0.5 text-xs font-black {{ $repBadge }}">{{ $repCount }}×</span>
                            </td>
                            <td dir="ltr" class="whitespace-nowrap border-e border-slate-300 px-3 py-3 text-center font-mono text-xs font-black text-slate-900 tabular-nums">{{ $item->meter_reading ?: '—' }}</td>
                            <td dir="ltr" class="border-e border-slate-300 px-3.5 py-3 text-left font-mono text-[11px] font-bold text-slate-800 whitespace-pre-line leading-relaxed">{{ $item->items_text ?: '—' }}</td>
                            <td class="border-e border-slate-300 px-3.5 py-3 text-start text-xs font-bold text-slate-800">{{ $item->notes ?: '—' }}</td>
                            <td dir="ltr" class="whitespace-nowrap px-3.5 py-3 text-center font-mono text-xs font-black text-slate-900 tabular-nums">{{ $item->report_date?->format('d/m/Y') ?? '—' }}</td>
                            @can('delete-deviations')
                                <td class="whitespace-nowrap border-s border-slate-300 px-2 py-3 text-center">
                                    <form method="POST" action="{{ route('maintenance-deviations.preventive.destroy', $item) }}" onsubmit="return confirm('هل تريد حذف هذا السجل؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2 py-1 text-xs font-black text-rose-700 hover:bg-rose-600 hover:text-white transition cursor-pointer">حذف</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center">
                                <p class="text-base font-black text-slate-900">لا توجد سجلات لانحراف الصيانة الوقائية بعد</p>
                                <p class="mt-1 text-xs font-bold text-slate-500">اضغط على "استيراد يومي تراكمي" لرفع ملف خطة الصيانة الوقائية اليومي.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-module.pagination :paginator="$preventiveRecords" />
    </div>

    {{-- Cumulative Import Modal --}}
    <div x-show="showImportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div @click.outside="showImportModal = false" class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-slate-950 px-5 py-4 text-white">
                <h3 class="text-base font-black">استيراد يومي تراكمي — انحراف الصيانة الوقائية</h3>
                <button type="button" @click="showImportModal = false" class="text-slate-300 hover:text-white cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('maintenance-deviations.preventive.import') }}" enctype="multipart/form-data" class="space-y-4 p-5">
                @csrf
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-950">
                    هذا الاستيراد <strong>تراكمي</strong>: تُضاف بيانات التقرير اليومي إلى التقارير السابقة دون حذف أي يوم، ويُحتسب تكرار كل معدة تلقائياً.
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-700 mb-1.5">تاريخ التقرير (اختياري — يُقرأ تلقائياً من الملف أو يُستخدم هذا التاريخ)</label>
                    <input type="date" name="report_date" value="{{ now()->subDay()->format('Y-m-d') }}" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-700 mb-1.5">اختر ملف Excel أو CSV</label>
                    <input type="file" name="file" required accept=".xlsx,.xls,.csv,.txt" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-900">
                    <p class="mt-1.5 text-[11px] font-bold text-slate-500">الأعمدة المطلوبة: الفرع، نوع المعدة، الكود، العداد، الأصناف (اسم الصنف)، الملاحظات</p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                    <a href="{{ route('maintenance-deviations.preventive.template') }}" class="text-xs font-black text-indigo-700 hover:underline">تحميل نموذج Excel الجاهز</a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="showImportModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-slate-950 px-5 py-2 text-xs font-black text-white hover:bg-rose-700 transition cursor-pointer">استيراد وإضافة تراكمياً</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Manual Create Modal --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div @click.outside="showCreateModal = false" class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-slate-950 px-5 py-4 text-white">
                <h3 class="text-base font-black">إضافة سجل انحراف صيانة وقائية</h3>
                <button type="button" @click="showCreateModal = false" class="text-slate-300 hover:text-white cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('maintenance-deviations.preventive.store') }}" class="space-y-3 p-5">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">الفرع</label>
                        <input type="text" name="branch" placeholder="فرع احد رفيدة" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">نوع المعدة</label>
                        <input type="text" name="equipment_type" placeholder="جريدرات" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">الكود</label>
                        <input type="text" dir="ltr" name="equipment_code" placeholder="GR_000003" class="block w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">العداد</label>
                        <input type="text" dir="ltr" name="meter_reading" placeholder="5495" class="block w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-xs font-bold">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">تاريخ التقرير</label>
                        <input type="date" name="report_date" value="{{ now()->subDay()->format('Y-m-d') }}" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">الأصناف (اسم الصنف)</label>
                    <textarea rows="3" dir="ltr" name="items_text" placeholder="ENGINE OIL SAE 15W40&#10;Fuel filter ..." class="block w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-xs font-bold"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">الملاحظات</label>
                    <textarea rows="2" name="notes" placeholder="تأخر توريد موازنة زيت الماكينة..." class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreateModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">إلغاء</button>
                    <button type="submit" class="rounded-xl bg-slate-950 px-5 py-2 text-xs font-black text-white hover:bg-emerald-700 transition cursor-pointer">حفظ السجل</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Purge Confirmation Modal --}}
    @can('delete-deviations')
        <div x-show="showPurgeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.outside="showPurgeModal = false" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="bg-rose-700 px-5 py-4 text-white">
                    <h3 class="text-base font-black">تأكيد حذف جميع بيانات انحراف الصيانة الوقائية</h3>
                </div>
                <form method="POST" action="{{ route('maintenance-deviations.preventive.purge-all') }}" class="space-y-4 p-5">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm font-bold text-slate-800">هل أنت متأكد من حذف جميع السجلات التراكمية ({{ number_format((int) $pKpis['total']) }} سجل)؟</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showPurgeModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 cursor-pointer">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-rose-700 px-4 py-2 text-xs font-black text-white hover:bg-rose-800 cursor-pointer">نعم، حذف الكل</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</div>

