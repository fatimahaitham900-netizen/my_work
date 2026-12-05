@php
    $rows = $equipmentDriversSummary['rows'] ?? [];
    $totals = $equipmentDriversSummary['totals'] ?? [
        'company_total' => 0,
        'company_drivers' => 0,
        'external_drivers' => 0,
        'no_driver_count' => 0,
        'broken_count' => 0,
    ];
    $activeFilters = array_filter([
        'equipment_type' => $filters['equipment_type'] ?? '',
        'branch' => $filters['branch'] ?? '',
        'site_location' => $filters['site_location'] ?? '',
        'equipment_status' => $filters['equipment_status'] ?? '',
        'search' => $filters['search'] ?? '',
    ], static fn (mixed $v): bool => $v !== null && $v !== '');
@endphp

<div class="space-y-5 p-4 sm:p-6">
    @if (count($rows) === 0)
        <div class="rounded-2xl border-2 border-slate-200 bg-slate-50 px-6 py-12 text-center">
            <p class="text-base font-black text-slate-900">لا توجد بيانات لعرض إجمالي المعدات والسائقين</p>
            <p class="mt-1 text-xs font-bold text-slate-500">قم باستيراد ملف توزيعة المعدات وملف السائقين ليتم الربط والحساب تلقائياً.</p>
        </div>
    @else
        {{-- Executive KPI Strip --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="rounded-2xl border-2 border-slate-900 bg-white p-4 text-center shadow-xs">
                <p class="text-xs font-black text-slate-600">إجمالي الشركة (المعدات)</p>
                <p class="mt-1 text-2xl sm:text-3xl font-black text-slate-950 tabular-nums">{{ number_format((int) $totals['company_total']) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-emerald-600 bg-emerald-50/70 p-4 text-center shadow-xs">
                <p class="text-xs font-black text-emerald-900">سائقين على كفالة الشركة</p>
                <p class="mt-1 text-2xl sm:text-3xl font-black text-emerald-700 tabular-nums">{{ number_format((int) $totals['company_drivers']) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-sky-600 bg-sky-50/70 p-4 text-center shadow-xs">
                <p class="text-xs font-black text-sky-900">سائقين عمالة خارجية</p>
                <p class="mt-1 text-2xl sm:text-3xl font-black text-sky-700 tabular-nums">{{ number_format((int) $totals['external_drivers']) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-amber-500 bg-amber-50/70 p-4 text-center shadow-xs">
                <p class="text-xs font-black text-amber-900">معدات بدون سائق</p>
                <p class="mt-1 text-2xl sm:text-3xl font-black text-amber-700 tabular-nums">{{ number_format((int) $totals['no_driver_count']) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-rose-600 bg-rose-50/70 p-4 text-center shadow-xs">
                <p class="text-xs font-black text-rose-900">المعدات المتعطلة</p>
                <p class="mt-1 text-2xl sm:text-3xl font-black text-rose-700 tabular-nums">{{ number_format((int) $totals['broken_count']) }}</p>
            </div>
        </div>

        {{-- Professional Executive Table Card --}}
        <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 px-5 py-4 text-white">
                <div>
                    <h3 class="text-base sm:text-xl font-black">
                        إجمالي المعدات والسائقين حسب نوع المعدة
                        <span class="ms-1.5 inline-flex items-center rounded-lg bg-white/15 px-2.5 py-0.5 text-xs sm:text-sm font-black text-emerald-300 tabular-nums">
                            {{ number_format((int) $totals['company_total']) }} معدة • {{ count($rows) }} نوع
                        </span>
                    </h3>
                    <p class="mt-1 text-xs font-bold text-slate-300">
                        تقرير منسق يربط أنواع المعدات بأعداد السائقين والمعدات بدون سائق والمتعطلة
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if (auth()->user()?->canUsePageAction('equipment_distributions', 'export'))
                    <a
                        href="{{ route('equipment-distributions.equipment-drivers.export', $activeFilters) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-black text-white shadow-xs hover:bg-emerald-500 transition"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>تصدير Excel مرتب</span>
                    </a>
                    @endif

                    <button
                        type="button"
                        onclick="window.printEquipmentDriversA4(@js(route('equipment-distributions.equipment-drivers.print', $activeFilters)))"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs sm:text-sm font-black text-slate-950 shadow-xs hover:bg-sky-100 transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                        </svg>
                        <span>طباعة A4 عمودي</span>
                    </button>
                </div>
            </div>

            <div class="max-h-[75vh] overflow-auto">
                <table class="min-w-full border-collapse text-sm">
                    <thead class="sticky top-0 z-20 bg-slate-900 text-xs sm:text-[13px] font-black text-white shadow-sm">
                        <tr>
                            <th scope="col" class="w-12 border-b-4 border-e border-slate-700 border-b-slate-600 bg-slate-900 px-3 py-3.5 text-center">م</th>
                            <th scope="col" class="whitespace-nowrap border-b-4 border-e border-slate-700 border-b-slate-500 bg-slate-900 px-5 py-3.5 text-start">نوع المعدة</th>
                            <th scope="col" class="whitespace-nowrap border-b-4 border-e border-slate-700 border-b-slate-300 bg-slate-900 px-4 py-3.5 text-center">إجمالي الشركة</th>
                            <th scope="col" class="whitespace-nowrap border-b-4 border-e border-slate-700 border-b-emerald-500 bg-slate-900 px-4 py-3.5 text-center text-emerald-200">سائقين على كفالة الشركة</th>
                            <th scope="col" class="whitespace-nowrap border-b-4 border-e border-slate-700 border-b-sky-400 bg-slate-900 px-4 py-3.5 text-center text-sky-200">سائقين عمالة خارجية</th>
                            <th scope="col" class="whitespace-nowrap border-b-4 border-e border-slate-700 border-b-amber-400 bg-slate-900 px-4 py-3.5 text-center text-amber-200">معدات بدون سائق</th>
                            <th scope="col" class="whitespace-nowrap border-b-4 border-b-rose-500 bg-slate-900 px-4 py-3.5 text-center text-rose-200">المعدات المتعطلة</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @foreach ($rows as $row)
                            <tr class="odd:bg-white even:bg-slate-50/75 hover:bg-indigo-50/50 transition-colors">
                                <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-700 tabular-nums">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="whitespace-nowrap border-e border-slate-200 px-5 py-3 text-start text-sm font-black text-slate-950">
                                    <a
                                        href="{{ route('equipment-distributions.index', ['view' => 'table', 'equipment_type' => $row['type']]) }}"
                                        class="text-slate-950 hover:text-indigo-700 hover:underline"
                                    >
                                        {{ $row['type'] }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap border-e border-slate-200 bg-slate-50/60 px-4 py-3 text-center tabular-nums">
                                    <a
                                        href="{{ route('equipment-distributions.index', ['view' => 'table', 'equipment_type' => $row['type']]) }}"
                                        class="inline-flex min-w-10 items-center justify-center rounded-lg bg-slate-900 px-2.5 py-1 text-sm font-black text-white hover:bg-indigo-700 transition"
                                    >
                                        {{ number_format((int) $row['company_total']) }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center tabular-nums">
                                    @if ($row['company_drivers'] > 0)
                                        <a
                                            href="{{ route('drivers.index', ['view' => 'table', 'equipment_type' => $row['type']]) }}"
                                            class="inline-flex min-w-10 items-center justify-center rounded-lg bg-emerald-100 px-2.5 py-1 text-sm font-black text-emerald-900 ring-1 ring-inset ring-emerald-600/25 hover:bg-emerald-600 hover:text-white transition"
                                        >
                                            {{ number_format((int) $row['company_drivers']) }}
                                        </a>
                                    @else
                                        <span class="font-bold text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center tabular-nums">
                                    @if ($row['external_drivers'] > 0)
                                        <a
                                            href="{{ route('drivers.index', ['view' => 'table', 'equipment_type' => $row['type']]) }}"
                                            class="inline-flex min-w-10 items-center justify-center rounded-lg bg-sky-100 px-2.5 py-1 text-sm font-black text-sky-900 ring-1 ring-inset ring-sky-600/25 hover:bg-sky-600 hover:text-white transition"
                                        >
                                            {{ number_format((int) $row['external_drivers']) }}
                                        </a>
                                    @else
                                        <span class="font-bold text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center tabular-nums">
                                    @if ($row['no_driver_count'] > 0)
                                        <a
                                            href="{{ route('equipment-distributions.index', ['view' => 'table', 'equipment_type' => $row['type'], 'equipment_status' => 'متوقفة بدون سائق']) }}"
                                            class="inline-flex min-w-10 items-center justify-center rounded-lg bg-amber-100 px-2.5 py-1 text-sm font-black text-amber-900 ring-1 ring-inset ring-amber-600/25 hover:bg-amber-600 hover:text-white transition"
                                        >
                                            {{ number_format((int) $row['no_driver_count']) }}
                                        </a>
                                    @else
                                        <span class="font-bold text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center tabular-nums">
                                    @if ($row['broken_count'] > 0)
                                        <a
                                            href="{{ route('equipment-distributions.index', ['view' => 'table', 'equipment_type' => $row['type'], 'equipment_status' => 'متعطلة في الورشة']) }}"
                                            class="inline-flex min-w-10 items-center justify-center rounded-lg bg-rose-100 px-2.5 py-1 text-sm font-black text-rose-900 ring-1 ring-inset ring-rose-600/25 hover:bg-rose-600 hover:text-white transition"
                                        >
                                            {{ number_format((int) $row['broken_count']) }}
                                        </a>
                                    @else
                                        <span class="font-bold text-slate-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="sticky bottom-0 z-10 bg-slate-950 text-sm font-black text-white">
                        <tr class="border-t-2 border-slate-700">
                            <td colspan="2" class="border-e border-slate-700 px-4 py-3.5 text-center text-base">الإجمالي العام</td>
                            <td class="whitespace-nowrap border-e border-slate-700 bg-slate-800 px-4 py-3.5 text-center text-base tabular-nums">
                                {{ number_format((int) $totals['company_total']) }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-700 bg-emerald-800 px-4 py-3.5 text-center text-base tabular-nums">
                                {{ number_format((int) $totals['company_drivers']) }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-700 bg-sky-800 px-4 py-3.5 text-center text-base tabular-nums">
                                {{ number_format((int) $totals['external_drivers']) }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-700 bg-amber-700 px-4 py-3.5 text-center text-base tabular-nums">
                                {{ number_format((int) $totals['no_driver_count']) }}
                            </td>
                            <td class="whitespace-nowrap bg-rose-800 px-4 py-3.5 text-center text-base tabular-nums">
                                {{ number_format((int) $totals['broken_count']) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
    window.printEquipmentDriversA4 = window.printEquipmentDriversA4 || function (url) {
        const existing = document.getElementById('equipment-drivers-a4-frame');
        if (existing) {
            existing.remove();
        }
        const iframe = document.createElement('iframe');
        iframe.id = 'equipment-drivers-a4-frame';
        iframe.style.position = 'fixed';
        iframe.style.left = '-9999px';
        iframe.style.top = '0';
        iframe.style.width = '794px';
        iframe.style.height = '1122px';
        iframe.style.opacity = '0';
        iframe.style.pointerEvents = 'none';
        iframe.style.border = '0';
        iframe.src = url;
        iframe.onload = () => {
            try {
                if (typeof iframe.contentWindow.fitToA4Portrait === 'function') {
                    iframe.contentWindow.fitToA4Portrait();
                }
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (e) {
                window.open(url, '_blank');
            }
        };
        document.body.appendChild(iframe);
    };
</script>
