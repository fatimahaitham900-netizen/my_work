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

<div
    x-data="{
        subView: window.__wsStaffTargetView || 'breakdown',
        drillWorkshop(opts = {}) {
            window.__wsStaffTargetView = 'table';
            this.subView = 'table';
            filters.job_title = opts.job_title ?? '';
            filters.branch = opts.branch ?? '';
            filters.duty_state = opts.duty_state ?? '';
            filters.status = '';
            filters.nationality = '';
            filters.search = '';
            applyFilters();
        },
        backToMatrix() {
            window.__wsStaffTargetView = 'breakdown';
            this.subView = 'breakdown';
            if (filters.job_title || filters.branch || filters.duty_state || filters.status || filters.nationality || filters.search) {
                filters.job_title = '';
                filters.branch = '';
                filters.duty_state = '';
                filters.status = '';
                filters.nationality = '';
                filters.search = '';
                applyFilters();
            }
        },
        printWorkshopA4(url) {
            const existing = document.getElementById('workshop-a4-print-frame');
            if (existing) {
                existing.remove();
            }
            const iframe = document.createElement('iframe');
            iframe.id = 'workshop-a4-print-frame';
            iframe.style.position = 'fixed';
            iframe.style.left = '-9999px';
            iframe.style.top = '0';
            iframe.style.width = '1122px';
            iframe.style.height = '794px';
            iframe.style.opacity = '0';
            iframe.style.pointerEvents = 'none';
            iframe.style.border = '0';
            iframe.src = url;
            iframe.onload = () => {
                try {
                    if (typeof iframe.contentWindow.fitToSingleA4Page === 'function') {
                        iframe.contentWindow.fitToSingleA4Page();
                    }
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (e) {
                    window.open(url, '_blank');
                }
            };
            document.body.appendChild(iframe);
        }
    }"
    class="space-y-5 p-4 sm:p-5"
>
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
            @click="window.__wsStaffTargetView = 'breakdown'; subView = 'breakdown'"
            :class="subView === 'breakdown' ? 'bg-amber-600 text-white border-amber-700 shadow-sm' : 'bg-amber-50 text-amber-950 border-amber-300 hover:bg-amber-100'"
            class="rounded-xl border-2 px-4 py-2 text-xs sm:text-sm font-black transition cursor-pointer"
        >
            الكادر حسب المهنة والورشة / الفرع ({{ count($wsByJob) }} مهنة × {{ count($wsBranches) }} ورشة)
        </button>
        <button
            type="button"
            @click="window.__wsStaffTargetView = 'table'; subView = 'table'"
            :class="subView === 'table' ? 'bg-emerald-700 text-white border-emerald-800 shadow-sm' : 'bg-emerald-50 text-emerald-950 border-emerald-300 hover:bg-emerald-100'"
            class="rounded-xl border-2 px-4 py-2 text-xs sm:text-sm font-black transition cursor-pointer"
        >
            جدول كادر الورش التفصيلي ({{ number_format($records->total()) }})
        </button>
    </div>

    {{-- SECTION A: الكادر حسب المهنة والورشة / الفرع --}}
    @if ($wsSummary['grand_total'] > 0)
        <div x-show="subView === 'breakdown'" class="space-y-5">
            {{-- 1. Cross-Tab Matrix: المهنة × الورشة / الفرع --}}
            <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
                <div class="bg-slate-950 px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 text-white">
                    <h3 class="text-base sm:text-lg font-black">توزيع كادر الورش حسب المهنة × الورشة / الفرع</h3>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-amber-500/20 px-3 py-1 text-xs font-black text-amber-200">
                            {{ count($wsMatrixRows) }} مهنة • {{ count($wsBranches) }} ورشة / فرع • {{ number_format($wsSummary['grand_total']) }} فني
                        </span>
                        <button
                            type="button"
                            @click="printWorkshopA4(@js(route('drivers.workshop-staff.print', array_filter($filters ?? []))))"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-1.5 text-xs font-black text-white shadow-xs hover:bg-sky-500 transition cursor-pointer"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                            </svg>
                            <span>طباعة A4 أفقية</span>
                        </button>
                    </div>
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
                                <th scope="col" class="sticky top-0 z-20 bg-rose-900 px-3.5 py-3.5 text-center text-rose-100 whitespace-nowrap">المجازين</th>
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
                                            @click="drillWorkshop({ job_title: @js($row['job_title']) })"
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
                                                    @click="drillWorkshop({ job_title: @js($row['job_title']), branch: @js($br) })"
                                                    title="عرض {{ $cellCount }} في جدول كادر الورش التفصيلي"
                                                    class="inline-flex min-w-8 items-center justify-center rounded-lg bg-sky-100 px-2.5 py-0.5 text-sm font-black text-sky-950 ring-1 ring-inset ring-sky-600/30 hover:bg-sky-700 hover:text-white transition cursor-pointer"
                                                >
                                                    {{ $cellCount }}
                                                </button>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    @endforeach
                                    @php $onLeaveCount = (int) ($row['on_leave'] ?? 0); @endphp
                                    <td class="px-3.5 py-3 text-center tabular-nums {{ $onLeaveCount > 0 ? 'bg-rose-50/75 font-black text-rose-900' : 'text-slate-300 font-bold' }}">
                                        @if ($onLeaveCount > 0)
                                            <button
                                                type="button"
                                                @click="drillWorkshop({ job_title: @js($row['job_title']), duty_state: 'on_leave' })"
                                                title="عرض المجازين في جدول كادر الورش التفصيلي"
                                                class="inline-flex min-w-8 items-center justify-center rounded-lg bg-rose-100 px-2.5 py-0.5 text-sm font-black text-rose-900 ring-1 ring-inset ring-rose-600/30 hover:bg-rose-700 hover:text-white transition cursor-pointer"
                                            >
                                                {{ $onLeaveCount }}
                                            </button>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="bg-amber-50/80 px-3.5 py-3 text-center font-black text-amber-950 tabular-nums">
                                        <button
                                            type="button"
                                            @click="drillWorkshop({ job_title: @js($row['job_title']) })"
                                            title="عرض إجمالي {{ $row['job_title'] }} في جدول كادر الورش التفصيلي"
                                            class="inline-flex min-w-8 items-center justify-center rounded-lg bg-amber-100/90 px-2.5 py-0.5 text-sm font-black text-amber-950 ring-1 ring-inset ring-amber-600/30 hover:bg-amber-600 hover:text-white transition cursor-pointer"
                                        >
                                            {{ number_format($row['total']) }}
                                        </button>
                                    </td>
                                    <td class="bg-emerald-50/70 px-4 py-3 text-center font-black text-emerald-950 tabular-nums">{{ number_format($row['salary'], 0) }}</td>
                                    <td class="px-3 py-3 text-center font-extrabold text-sky-900 tabular-nums">{{ $row['percentage'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="sticky bottom-0 z-10 bg-slate-950 text-sm font-black text-white">
                            <tr>
                                <td colspan="2" class="bg-slate-950 px-4 py-3.5 text-center">الإجمالي العام</td>
                                @foreach ($wsBranches as $br)
                                    @php $brTotal = (int) ($wsSummary['branch_totals'][$br] ?? 0); @endphp
                                    <td class="bg-slate-900 px-3.5 py-3.5 text-center text-sky-300 tabular-nums">
                                        <button
                                            type="button"
                                            @click="drillWorkshop({ branch: @js($br) })"
                                            title="عرض كادر {{ $br }} في الجدول التفصيلي"
                                            class="inline-flex min-w-8 items-center justify-center rounded-lg bg-sky-500/20 px-2.5 py-0.5 text-sm font-black text-sky-200 hover:bg-sky-500 hover:text-white transition cursor-pointer"
                                        >
                                            {{ number_format($brTotal) }}
                                        </button>
                                    </td>
                                @endforeach
                                <td class="bg-rose-800 px-3.5 py-3.5 text-center text-white tabular-nums">
                                    @if ((int) ($wsSummary['on_leave_total'] ?? 0) > 0)
                                        <button
                                            type="button"
                                            @click="drillWorkshop({ duty_state: 'on_leave' })"
                                            class="inline-flex min-w-8 items-center justify-center rounded-lg bg-white/15 px-2.5 py-0.5 text-sm font-black text-white hover:bg-white hover:text-rose-900 transition cursor-pointer"
                                        >
                                            {{ number_format((int) ($wsSummary['on_leave_total'] ?? 0)) }}
                                        </button>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td class="bg-amber-700 px-3.5 py-3.5 text-center text-white tabular-nums">
                                    <button
                                        type="button"
                                        @click="drillWorkshop({})"
                                        class="inline-flex min-w-8 items-center justify-center rounded-lg bg-white/15 px-2.5 py-0.5 text-sm font-black text-white hover:bg-white hover:text-amber-900 transition cursor-pointer"
                                    >
                                        {{ number_format($wsSummary['grand_total']) }}
                                    </button>
                                </td>
                                <td class="bg-emerald-800 px-4 py-3.5 text-center text-white tabular-nums">{{ number_format((float) $wsSummary['total_salary'], 0) }}</td>
                                <td class="bg-sky-800 px-3 py-3.5 text-center text-white tabular-nums">100%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- SECTION B: جدول كادر الورش التفصيلي --}}
    <div x-show="subView === 'table'" x-cloak class="overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-950 px-5 py-3 text-white">
            <span class="text-base sm:text-lg font-black">
                جدول كادر الورش (الإجمالي: {{ number_format($records->total()) }})
            </span>
            <button
                type="button"
                @click="backToMatrix()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-3.5 py-1.5 text-xs font-black text-slate-950 hover:bg-amber-400 transition cursor-pointer"
            >
                <span>العودة للمصفوفة (عرض الجميع)</span>
            </button>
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
