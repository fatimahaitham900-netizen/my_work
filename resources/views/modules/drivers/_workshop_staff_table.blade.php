@php
    $exactHeaders = \App\Support\ExtraColumns::exactHeaders($records);
    $totalSalaryDisplay = number_format((float) ($filteredSalaryTotal ?? 0), 0).' ر.س';
    $wsSummary = $workshopSummary ?? [
        'grand_total' => 0,
        'total_salary' => 0,
        'branches' => [],
        'branch_totals' => [],
        'branch_salaries' => [],
        'matrix_rows' => [],
        'by_branch' => [],
        'by_job' => [],
    ];
    $wsBranches = $wsSummary['branches'] ?? [];
    $wsMatrixRows = $wsSummary['matrix_rows'] ?? [];
    $wsByBranch = $wsSummary['by_branch'] ?? [];
    $wsByJob = $wsSummary['by_job'] ?? [];
@endphp

<div x-data="{ subView: 'all' }" class="space-y-5 p-4 sm:p-5">
    {{-- KPI Summary Strip for كادر الورش --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border-2 border-slate-900 bg-white p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-slate-600">إجمالي كادر الورش</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-slate-950 tabular-nums">{{ number_format((int) ($kpis['workshop_staff_total'] ?? $records->total())) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-emerald-700 bg-emerald-50/70 p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-emerald-900">النشطون</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-emerald-700 tabular-nums">{{ number_format((int) ($kpis['workshop_staff_active'] ?? 0)) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-amber-600 bg-amber-50/70 p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-amber-900">عدد الورش / الفروع</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-amber-700 tabular-nums">{{ number_format((int) ($kpis['workshop_branches_count'] ?? count($wsBranches))) }}</p>
        </div>
        <div class="rounded-2xl border-2 border-sky-700 bg-sky-50/70 p-3.5 text-center shadow-xs">
            <p class="text-xs font-black text-sky-900">إجمالي الرواتب (ر.س)</p>
            <p class="mt-1 text-2xl sm:text-3xl font-black text-sky-800 tabular-nums">{{ number_format((float) ($filteredSalaryTotal ?? 0), 0) }}</p>
        </div>
    </div>

    {{-- Sub-View Switcher inside كادر الورش --}}
    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            @click="subView = 'all'"
            :class="subView === 'all' ? 'bg-slate-950 text-white border-slate-950 shadow-sm' : 'bg-white text-slate-800 border-slate-300 hover:bg-slate-50'"
            class="rounded-xl border-2 px-4 py-2 text-xs sm:text-sm font-black transition cursor-pointer"
        >
            عرض الكل (التوزيع + الجدول)
        </button>
        <button
            type="button"
            @click="subView = 'breakdown'"
            :class="subView === 'breakdown' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-amber-50 text-amber-950 border-amber-300 hover:bg-amber-100'"
            class="rounded-xl border-2 px-4 py-2 text-xs sm:text-sm font-black transition cursor-pointer"
        >
            الكادر حسب المهنة والورشة / الفرع ({{ count($wsByJob) }} مهنة × {{ count($wsBranches) }} ورشة)
        </button>
        <button
            type="button"
            @click="subView = 'table'"
            :class="subView === 'table' ? 'bg-emerald-700 text-white border-emerald-800 shadow-sm' : 'bg-emerald-50 text-emerald-950 border-emerald-300 hover:bg-emerald-100'"
            class="rounded-xl border-2 px-4 py-2 text-xs sm:text-sm font-black transition cursor-pointer"
        >
            جدول كادر الورش التفصيلي ({{ number_format($records->total()) }})
        </button>
    </div>

    {{-- SECTION A: الكادر حسب المهنة والورشة / الفرع --}}
    @if ($wsSummary['grand_total'] > 0)
        <div x-show="subView === 'all' || subView === 'breakdown'" class="space-y-5">
            {{-- 1. Cross-Tab Matrix: المهنة × الورشة / الفرع --}}
            <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
                <div class="bg-slate-950 px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 text-white">
                    <h3 class="text-base sm:text-lg font-black">توزيع كادر الورش حسب المهنة × الورشة / الفرع</h3>
                    <span class="rounded-lg bg-amber-500/20 px-3 py-1 text-xs font-black text-amber-200">
                        {{ count($wsMatrixRows) }} مهنة • {{ count($wsBranches) }} ورشة / فرع • {{ number_format($wsSummary['grand_total']) }} فني
                    </span>
                </div>
                <div class="max-h-[65vh] overflow-auto bg-white">
                    <table class="executive-excel-table min-w-max w-full text-sm">
                        <thead class="sticky top-0 z-20 bg-slate-900 text-xs sm:text-sm font-black text-white">
                            <tr>
                                <th scope="col" class="sticky top-0 z-20 w-12 bg-slate-950 px-3 py-3.5 text-center">م</th>
                                <th scope="col" class="sticky top-0 z-20 bg-slate-950 px-4 py-3.5 text-start">المهنة</th>
                                @foreach ($wsBranches as $br)
                                    <th scope="col" class="sticky top-0 z-20 bg-slate-900 px-3.5 py-3.5 text-center whitespace-nowrap">{{ $br }}</th>
                                @endforeach
                                <th scope="col" class="sticky top-0 z-20 bg-amber-900 px-3.5 py-3.5 text-center text-amber-100 whitespace-nowrap">الإجمالي</th>
                                <th scope="col" class="sticky top-0 z-20 bg-emerald-900 px-4 py-3.5 text-center text-emerald-100 whitespace-nowrap">إجمالي الرواتب (ر.س)</th>
                                <th scope="col" class="sticky top-0 z-20 bg-sky-900 px-3 py-3.5 text-center text-sky-100 whitespace-nowrap">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($wsMatrixRows as $idx => $row)
                                <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-amber-50/60 transition-colors">
                                    <td class="bg-slate-100 px-3 py-3 text-center font-black text-slate-950 tabular-nums">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3 text-start font-black text-slate-950 whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="filters.job_title = @js($row['job_title']); applyFilters();"
                                            class="hover:text-amber-700 hover:underline transition cursor-pointer"
                                        >
                                            {{ $row['job_title'] }}
                                        </button>
                                    </td>
                                    @foreach ($wsBranches as $br)
                                        @php $cellCount = (int) ($row['counts'][$br] ?? 0); @endphp
                                        <td class="px-3.5 py-3 text-center tabular-nums {{ $cellCount > 0 ? 'bg-sky-50/60 font-black text-slate-950' : 'text-slate-300 font-bold' }}">
                                            @if ($cellCount > 0)
                                                <button
                                                    type="button"
                                                    @click="filters.job_title = @js($row['job_title']); filters.branch = @js($br); applyFilters();"
                                                    class="inline-flex min-w-8 items-center justify-center rounded-lg bg-sky-100 px-2.5 py-0.5 text-sm font-black text-sky-950 ring-1 ring-inset ring-sky-600/30 hover:bg-sky-700 hover:text-white transition cursor-pointer"
                                                >
                                                    {{ $cellCount }}
                                                </button>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="bg-amber-50/80 px-3.5 py-3 text-center font-black text-amber-950 tabular-nums">{{ number_format($row['total']) }}</td>
                                    <td class="bg-emerald-50/70 px-4 py-3 text-center font-black text-emerald-950 tabular-nums">{{ number_format($row['salary'], 0) }}</td>
                                    <td class="px-3 py-3 text-center font-extrabold text-sky-900 tabular-nums">{{ $row['percentage'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="sticky bottom-0 z-10 bg-slate-950 text-sm font-black text-white">
                            <tr>
                                <td colspan="2" class="bg-slate-950 px-4 py-3.5 text-center">الإجمالي العام</td>
                                @foreach ($wsBranches as $br)
                                    <td class="bg-slate-900 px-3.5 py-3.5 text-center text-sky-300 tabular-nums">
                                        {{ number_format((int) ($wsSummary['branch_totals'][$br] ?? 0)) }}
                                    </td>
                                @endforeach
                                <td class="bg-amber-700 px-3.5 py-3.5 text-center text-white tabular-nums">{{ number_format($wsSummary['grand_total']) }}</td>
                                <td class="bg-emerald-800 px-4 py-3.5 text-center text-white tabular-nums">{{ number_format((float) $wsSummary['total_salary'], 0) }}</td>
                                <td class="bg-sky-800 px-3 py-3.5 text-center text-white tabular-nums">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- 2. Side-by-Side Summaries: حسب الورشة / الفرع  |  حسب المهنة --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {{-- حسب الورشة / الفرع --}}
                <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
                    <div class="bg-amber-700 px-4 py-3 text-white flex items-center justify-between">
                        <h4 class="text-sm sm:text-base font-black">الكادر حسب الورشة / الفرع</h4>
                        <span class="rounded-lg bg-white/15 px-2.5 py-0.5 text-xs font-black">{{ count($wsByBranch) }} ورشة / فرع</span>
                    </div>
                    <div class="max-h-[420px] overflow-auto">
                        <table class="executive-excel-table w-full text-sm">
                            <thead class="sticky top-0 z-10 bg-slate-900 text-xs font-black text-white">
                                <tr>
                                    <th class="w-10 bg-slate-950 px-2.5 py-3 text-center">م</th>
                                    <th class="bg-slate-950 px-3.5 py-3 text-start">الورشة / الفرع</th>
                                    <th class="bg-slate-900 px-3 py-3 text-center">العدد</th>
                                    <th class="bg-emerald-900 px-3 py-3 text-center text-emerald-100">النشطون</th>
                                    <th class="bg-slate-900 px-3.5 py-3 text-center">الرواتب (ر.س)</th>
                                    <th class="bg-slate-900 px-3 py-3 text-center">النسبة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($wsByBranch as $i => $bRow)
                                    <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-amber-50/60">
                                        <td class="bg-slate-100 px-2.5 py-2.5 text-center font-black tabular-nums">{{ $i + 1 }}</td>
                                        <td class="px-3.5 py-2.5 text-start font-black text-slate-950">
                                            <button
                                                type="button"
                                                @click="filters.branch = @js($bRow['branch']); applyFilters();"
                                                class="hover:text-amber-700 hover:underline transition cursor-pointer"
                                            >
                                                {{ $bRow['branch'] }}
                                            </button>
                                        </td>
                                        <td class="bg-amber-50/70 px-3 py-2.5 text-center font-black text-amber-950 tabular-nums">{{ number_format($bRow['count']) }}</td>
                                        <td class="bg-emerald-50/70 px-3 py-2.5 text-center font-black text-emerald-800 tabular-nums">{{ number_format($bRow['active_count']) }}</td>
                                        <td class="px-3.5 py-2.5 text-center font-black text-slate-900 tabular-nums">{{ number_format($bRow['salary'], 0) }}</td>
                                        <td class="px-3 py-2.5 text-center font-extrabold text-sky-800 tabular-nums">{{ $bRow['percentage'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- حسب المهنة --}}
                <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
                    <div class="bg-slate-900 px-4 py-3 text-white flex items-center justify-between">
                        <h4 class="text-sm sm:text-base font-black">الكادر حسب المهنة</h4>
                        <span class="rounded-lg bg-white/15 px-2.5 py-0.5 text-xs font-black">{{ count($wsByJob) }} مهنة</span>
                    </div>
                    <div class="max-h-[420px] overflow-auto">
                        <table class="executive-excel-table w-full text-sm">
                            <thead class="sticky top-0 z-10 bg-slate-900 text-xs font-black text-white">
                                <tr>
                                    <th class="w-10 bg-slate-950 px-2.5 py-3 text-center">م</th>
                                    <th class="bg-slate-950 px-3.5 py-3 text-start">المهنة</th>
                                    <th class="bg-slate-900 px-3 py-3 text-center">العدد</th>
                                    <th class="bg-emerald-900 px-3.5 py-3 text-center text-emerald-100">الرواتب (ر.س)</th>
                                    <th class="bg-slate-900 px-3 py-3 text-center">النسبة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($wsByJob as $i => $jRow)
                                    <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-sky-50/60">
                                        <td class="bg-slate-100 px-2.5 py-2.5 text-center font-black tabular-nums">{{ $i + 1 }}</td>
                                        <td class="px-3.5 py-2.5 text-start font-black text-slate-950">
                                            <button
                                                type="button"
                                                @click="filters.job_title = @js($jRow['job_title']); applyFilters();"
                                                class="hover:text-sky-700 hover:underline transition cursor-pointer"
                                            >
                                                {{ $jRow['job_title'] }}
                                            </button>
                                        </td>
                                        <td class="bg-sky-50/70 px-3 py-2.5 text-center font-black text-sky-950 tabular-nums">{{ number_format($jRow['count']) }}</td>
                                        <td class="bg-emerald-50/70 px-3.5 py-2.5 text-center font-black text-emerald-950 tabular-nums">{{ number_format($jRow['salary'], 0) }}</td>
                                        <td class="px-3 py-2.5 text-center font-extrabold text-slate-800 tabular-nums">{{ $jRow['percentage'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION B: جدول كادر الورش التفصيلي --}}
    <div x-show="subView === 'all' || subView === 'table'" class="overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm">
        <div class="bg-slate-950 px-5 py-3 text-center text-base sm:text-lg font-black text-white">
            جدول كادر الورش (الإجمالي: {{ number_format($records->total()) }})
        </div>

        @if ($exactHeaders !== [])
            <x-module.exact-table
                :records="$records"
                :headers="$exactHeaders"
                empty-message="لا يوجد موظفون مسجلون في كادر الورش حالياً"
                footer-total-label="إجمالي الرواتب"
                :footer-total-value="$totalSalaryDisplay"
            />
        @else
            <div class="max-h-[74vh] overflow-auto">
                <table class="executive-excel-table min-w-max w-full text-sm">
                    <thead class="sticky top-0 z-20 bg-slate-900 text-xs sm:text-sm font-black text-white shadow-sm">
                        <tr>
                            <th scope="col" class="sticky top-0 z-20 w-14 whitespace-nowrap bg-slate-950 px-3 py-3.5 text-center">م</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الاسم</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الرقم الوظيفي</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الجنسية</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">المهنة</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-emerald-900 px-4 py-3.5 text-center text-emerald-100">الراتب الإجمالي</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الفرع / الورشة</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        @forelse ($records as $item)
                            @php
                                $rowNumber = ($records->firstItem() ?? 1) + $loop->index;
                                $statusText = trim((string) ($item->status ?? '')) ?: 'نشط';
                                $isActive = str_contains($statusText, 'نشط');
                            @endphp
                            <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-amber-50/70 transition-colors">
                                <td class="whitespace-nowrap bg-slate-100 px-3 py-3 text-center text-sm font-black text-slate-950 tabular-nums">
                                    {{ $rowNumber }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center text-sm font-black text-slate-950">
                                    {{ $item->driver_name ?: '—' }}
                                </td>
                                <td dir="ltr" class="whitespace-nowrap px-4 py-3 text-center text-sm font-black text-slate-900 tabular-nums">
                                    {{ $item->employee_id ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center text-sm font-bold text-slate-800">
                                    {{ $item->nationality ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center text-sm font-bold text-slate-900">
                                    {{ $item->job_title ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap bg-emerald-50/60 px-4 py-3 text-center text-sm font-black text-emerald-950 tabular-nums">
                                    {{ number_format((float) $item->salary, 0) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    @if ($item->branch)
                                        <span class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-xs sm:text-sm font-extrabold text-sky-900 ring-1 ring-inset ring-sky-600/25">
                                            {{ $item->branch }}
                                        </span>
                                    @else
                                        <span class="font-bold text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-black {{ $isActive ? 'bg-emerald-100 text-emerald-900 ring-1 ring-inset ring-emerald-600/30' : 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/30' }}">
                                        {{ $statusText }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center">
                                    <p class="text-base font-black text-slate-900">لا يوجد موظفون مسجلون في كادر الورش حالياً</p>
                                    <p class="mt-1 text-xs font-bold text-slate-500">يمكنك استيراد ملف Excel/CSV لكادر الورش أو إضافة موظف جديد من الأعلى.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($records->total() > 0)
                        <tfoot class="sticky bottom-0 z-10 bg-slate-950 text-sm font-black text-white">
                            <tr>
                                <td colspan="5" class="px-4 py-3.5 text-center">إجمالي رواتب كادر الورش</td>
                                <td class="whitespace-nowrap bg-emerald-800 px-4 py-3.5 text-center text-base tabular-nums">
                                    {{ number_format((float) ($filteredSalaryTotal ?? 0), 0) }} ر.س
                                </td>
                                <td colspan="2" class="px-4 py-3.5 text-center">
                                    {{ number_format($records->total()) }} موظف
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <x-module.pagination :paginator="$records" />
        @endif
    </div>
</div>
