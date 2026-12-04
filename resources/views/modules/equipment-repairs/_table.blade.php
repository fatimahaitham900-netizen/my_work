@php
    $exactHeaders = \App\Support\ExtraColumns::exactHeaders($records);
    $extraHeaders = \App\Support\ExtraColumns::headers($records);
@endphp

@if ($exactHeaders !== [])
    <x-module.exact-table :records="$records" :headers="$exactHeaders" empty-message="لا توجد سجلات إصلاح مسجلة حالياً" />
@else
    <div class="overflow-x-auto max-h-[75vh]">
        <table class="min-w-full border-collapse text-sm">
            <thead class="sticky top-0 z-10 bg-slate-950 text-xs sm:text-[13px] font-black text-white shadow-sm">
                <tr>
                    <th scope="col" class="w-12 whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                    <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الفرع</th>
                    <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">الموقع</th>
                    <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الكود</th>
                    <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">تاريخ البلاغ</th>
                    <th scope="col" class="whitespace-nowrap border-b-2 border-e border-emerald-600/70 bg-emerald-950/60 px-4 py-3.5 text-center text-emerald-200">تكلفة الإصلاح</th>
                    <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">تصنيف العطل</th>
                    <th scope="col" class="min-w-64 border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">تقرير الإصلاح</th>
                    @if (auth()->user()?->canManageDeviations() || auth()->user()?->canDeleteDeviations())
                        <th scope="col" class="w-32 whitespace-nowrap border-b-2 border-slate-700 px-4 py-3.5 text-center">الإجراءات</th>
                    @endif
                    <x-module.extra-headers :headers="$extraHeaders" />
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-slate-200">
                @forelse ($records as $item)
                    @php
                        $rowNumber = $item->row_no ?: (($records->firstItem() ?? 1) + $loop->index);
                        $cost = (float) $item->repair_cost;
                        $costClass = match (true) {
                            $cost >= 3000 => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/30',
                            $cost >= 1000 => 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-600/30',
                            $cost > 0 => 'bg-emerald-100 text-emerald-900 ring-1 ring-inset ring-emerald-600/30',
                            default => 'bg-slate-100 text-slate-600',
                        };
                    @endphp
                    <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-indigo-50/50 transition-colors">
                        <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-800 tabular-nums">
                            {{ $rowNumber }}
                        </td>
                        <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                            @if ($item->branch)
                                <span class="inline-flex items-center rounded-full bg-sky-100 px-3 py-1 text-xs font-black text-sky-950 ring-1 ring-inset ring-sky-600/25">
                                    {{ $item->branch }}
                                </span>
                            @else
                                <span class="font-bold text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="max-w-xs border-e border-slate-200 px-4 py-3 text-start text-xs font-bold text-slate-700">
                            {{ $item->site_location ?: '—' }}
                        </td>
                        <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                            @if ($item->equipment_code)
                                <code dir="ltr" class="inline-block rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white">
                                    {{ $item->equipment_code }}
                                </code>
                                <p class="mt-0.5 text-[10px] font-bold text-slate-500">{{ \App\Models\EquipmentRepair::inferVehicleType($item->equipment_code) }}</p>
                            @else
                                <span class="font-bold text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center text-xs font-extrabold text-slate-900 tabular-nums">
                            {{ $item->reported_at?->format('Y-m-d') ?? '—' }}
                            @if ($item->reported_at)
                                <p class="text-[10px] font-bold text-slate-500">{{ $item->reported_at->format('H:i') }}</p>
                            @endif
                            @if ($item->report_month)
                                <span class="mt-0.5 inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">
                                    {{ \App\Models\EquipmentRepair::monthLabel($item->report_month) }}
                                </span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap border-e border-slate-200 bg-emerald-50/35 px-4 py-3 text-center tabular-nums">
                            <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-black {{ $costClass }}">
                                {{ number_format($cost, 0) }} ر.س
                            </span>
                        </td>
                        <td class="whitespace-nowrap border-e border-slate-200 px-3.5 py-3 text-center">
                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-black text-indigo-900 ring-1 ring-inset ring-indigo-600/20">
                                {{ $item->fault_category ?: 'غير محدد' }}
                            </span>
                        </td>
                        <td class="min-w-64 max-w-md border-e border-slate-200 px-4 py-3 text-start text-xs sm:text-sm font-bold leading-relaxed text-slate-900">
                            {{ $item->repair_report ?: '—' }}
                        </td>
                        @if (auth()->user()?->canManageDeviations() || auth()->user()?->canDeleteDeviations())
                            <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    @can('manage-deviations')
                                        <button
                                            type="button"
                                            data-action="edit"
                                            data-id="{{ $item->id }}"
                                            class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-black text-slate-800 hover:border-slate-900 hover:bg-slate-900 hover:text-white transition"
                                        >
                                            تعديل
                                        </button>
                                    @endcan
                                    @can('delete-deviations')
                                        <button
                                            type="button"
                                            data-action="delete"
                                            data-id="{{ $item->id }}"
                                            data-label="{{ $item->equipment_code ?: ('#'.$item->id) }}"
                                            class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-black text-rose-700 hover:border-rose-700 hover:bg-rose-700 hover:text-white transition"
                                        >
                                            حذف
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        @endif
                        <x-module.extra-cells :headers="$extraHeaders" :record="$item" />
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 8 + (auth()->user()?->canManageDeviations() || auth()->user()?->canDeleteDeviations() ? 1 : 0) + count($extraHeaders) }}" class="px-6 py-16 text-center">
                            <p class="text-base font-black text-slate-700">لا توجد سجلات إصلاح مسجلة حالياً</p>
                            <p class="mt-1 text-xs font-bold text-slate-500">يمكنك إضافة سجل جديد أو استيراد ملف Excel/CSV من الأعلى.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-module.pagination :paginator="$records" />
@endif

