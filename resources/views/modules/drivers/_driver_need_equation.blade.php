@php
    $eqRows = $equation['rows'] ?? [];
    $eqTotal = (int) ($equation['total_equipment'] ?? 0);
    $eqWith = (int) ($equation['total_with_driver'] ?? 0);
    $eqWithout = (int) ($equation['total_without_driver'] ?? 0);
    $eqRate = (float) ($equation['overall_coverage_rate'] ?? 0.0);
    $eqTypesCount = (int) ($equation['types_count'] ?? count($eqRows));
@endphp

<div
    x-data="{
        q: '',
        rows: @js($eqRows),
        get filtered() {
            const term = this.q.trim().toLowerCase();
            if (!term) return this.rows;
            return this.rows.filter(r => String(r.equipment_type || '').toLowerCase().includes(term));
        },
        get sumTotal() { return this.filtered.reduce((s, r) => s + Number(r.total || 0), 0); },
        get sumWith() { return this.filtered.reduce((s, r) => s + Number(r.with_driver || 0), 0); },
        get sumWithout() { return this.filtered.reduce((s, r) => s + Number(r.without_driver || 0), 0); },
        get sumRate() { return this.sumTotal > 0 ? Math.round((this.sumWith / this.sumTotal) * 1000) / 10 : 0; }
    }"
    class="bg-white"
>
    {{-- Header Strip matching executive reference --}}
    <div class="flex flex-col gap-3 border-b border-slate-200 bg-gradient-to-l from-white via-slate-50/70 to-sky-50/40 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3.5">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-600 to-slate-900 text-white shadow-md">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                </svg>
            </span>
            <div>
                <h2 class="text-xl sm:text-2xl font-black tracking-tight text-slate-950">معادلة احتياج السائقين</h2>
                <p class="mt-0.5 text-xs sm:text-sm font-bold text-slate-500">
                    حصر شامل لأسطول ومعدات الشركة مصنفة حسب النوع مع بيان حالة توفر السائقين والشواغر
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative w-full sm:w-64">
                <input
                    type="text"
                    x-model="q"
                    placeholder="بحث بنوع المعدة..."
                    class="w-full rounded-xl border border-slate-300 bg-white py-2 pe-9 ps-3.5 text-xs sm:text-sm font-bold text-slate-900 placeholder:text-slate-400 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                >
                <svg class="pointer-events-none absolute end-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>
            <span class="inline-flex items-center rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs sm:text-sm font-black text-sky-900 tabular-nums">
                <span x-text="filtered.length">{{ $eqTypesCount }}</span>&nbsp;نوع
            </span>
        </div>
    </div>

    {{-- Live Summary KPI Strip --}}
    <div class="grid grid-cols-2 gap-3 border-b border-slate-200 bg-slate-50/70 px-5 py-3.5 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center shadow-2xs">
            <p class="text-[11px] font-black text-slate-500">إجمالي المعدات المستحقة لسائق</p>
            <p class="mt-1 text-2xl font-black text-slate-950 tabular-nums" x-text="sumTotal.toLocaleString()">{{ number_format($eqTotal) }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-2.5 text-center shadow-2xs">
            <p class="text-[11px] font-black text-emerald-800">إجمالي المعدات لها سائق</p>
            <p class="mt-1 text-2xl font-black text-emerald-700 tabular-nums" x-text="sumWith.toLocaleString()">{{ number_format($eqWith) }}</p>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/60 px-4 py-2.5 text-center shadow-2xs">
            <p class="text-[11px] font-black text-rose-800">المعدات التي ليس لها سائق (الشواغر)</p>
            <p class="mt-1 text-2xl font-black text-rose-600 tabular-nums" x-text="sumWithout.toLocaleString()">{{ number_format($eqWithout) }}</p>
        </div>
        <div class="rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-2.5 text-center shadow-2xs">
            <p class="text-[11px] font-black text-sky-900">نسبة توفر السائقين الإجمالية</p>
            <p class="mt-1 text-2xl font-black text-sky-700 tabular-nums"><span x-text="sumRate">{{ $eqRate }}</span>%</p>
        </div>
    </div>

    {{-- Main Ruled Interactive Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full border-collapse text-sm">
            <thead>
                <tr class="bg-slate-950 text-white">
                    <th scope="col" class="w-16 whitespace-nowrap px-4 py-4 text-center text-xs sm:text-sm font-black">#</th>
                    <th scope="col" class="whitespace-nowrap px-5 py-4 text-start text-xs sm:text-sm font-black">نوع المعدة</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-4 text-center text-xs sm:text-sm font-black">إجمالي المعدات من هذا النوع</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-4 text-center text-xs sm:text-sm font-black text-emerald-300">إجمالي المعدات لها سائق</th>
                    <th scope="col" class="whitespace-nowrap px-4 py-4 text-center text-xs sm:text-sm font-black text-rose-300">المعدات التي ليس لها سائق</th>
                    <th scope="col" class="whitespace-nowrap px-5 py-4 text-center text-xs sm:text-sm font-black text-sky-300">نسبة توفر السائقين</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 bg-white">
                <template x-for="(row, idx) in filtered" :key="row.equipment_type">
                    <tr class="transition-colors hover:bg-amber-50/50">
                        <td class="whitespace-nowrap px-4 py-3.5 text-center">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-xs font-black text-slate-700 tabular-nums" x-text="idx + 1"></span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700 ring-1 ring-sky-200/70">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25" />
                                    </svg>
                                </span>
                                <span class="text-sm sm:text-base font-black text-slate-950" x-text="row.equipment_type"></span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-center">
                            <span class="inline-flex min-w-[54px] items-center justify-center rounded-full border border-slate-300 bg-slate-50 px-3.5 py-1 text-sm font-black text-slate-900 tabular-nums" x-text="row.total"></span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-center">
                            <span class="inline-flex min-w-[60px] items-center justify-center gap-1.5 rounded-full border border-emerald-300 bg-emerald-50 px-3.5 py-1 text-sm font-black text-emerald-800 tabular-nums">
                                <svg class="h-3.5 w-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                </svg>
                                <span x-text="row.with_driver"></span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-center">
                            <span
                                class="inline-flex min-w-[60px] items-center justify-center gap-1.5 rounded-full border px-3.5 py-1 text-sm font-black tabular-nums"
                                :class="row.without_driver > 0 ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-slate-200 bg-slate-50 text-slate-500'"
                            >
                                <svg x-show="row.without_driver > 0" class="h-3.5 w-3.5 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                </svg>
                                <span x-text="row.without_driver"></span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5">
                            <div class="flex items-center justify-center gap-3">
                                <div class="h-2.5 w-28 sm:w-36 overflow-hidden rounded-full bg-slate-100 ring-1 ring-inset ring-slate-200/80">
                                    <div
                                        class="h-full rounded-full transition-all duration-300"
                                        :class="row.coverage_rate >= 70 ? 'bg-emerald-500' : (row.coverage_rate >= 45 ? 'bg-amber-500' : 'bg-rose-500')"
                                        :style="`width: ${Math.min(100, Math.max(0, row.coverage_rate))}%`"
                                    ></div>
                                </div>
                                <span
                                    class="inline-flex min-w-[60px] items-center justify-center rounded-lg border px-2.5 py-1 text-xs font-black tabular-nums"
                                    :class="row.coverage_rate >= 70 ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : (row.coverage_rate >= 45 ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-rose-300 bg-rose-50 text-rose-800')"
                                    x-text="`${row.coverage_rate}%`"
                                ></span>
                            </div>
                        </td>
                    </tr>
                </template>

                <tr x-show="filtered.length === 0" x-cloak>
                    <td colspan="6" class="px-6 py-12 text-center text-sm font-black text-slate-500">
                        لا توجد أنواع معدات مطابقة للبحث.
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-900 bg-sky-100/90 text-sm sm:text-base font-black text-slate-950">
                    <td colspan="2" class="px-5 py-4 text-center">الإجمالي العام</td>
                    <td class="px-4 py-4 text-center tabular-nums" x-text="sumTotal.toLocaleString()">{{ number_format($eqTotal) }}</td>
                    <td class="px-4 py-4 text-center text-emerald-800 tabular-nums" x-text="sumWith.toLocaleString()">{{ number_format($eqWith) }}</td>
                    <td class="px-4 py-4 text-center text-rose-700 tabular-nums" x-text="sumWithout.toLocaleString()">{{ number_format($eqWithout) }}</td>
                    <td class="px-5 py-4 text-center text-sky-900 tabular-nums"><span x-text="sumRate">{{ $eqRate }}</span>%</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

