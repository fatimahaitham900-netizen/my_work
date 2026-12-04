@php
    $exactHeaders = \App\Support\ExtraColumns::exactHeaders($records);
@endphp

<div class="space-y-4 p-4 sm:p-5">
    <div class="overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
        <div class="bg-rose-900 px-5 py-3.5 text-center text-base sm:text-lg font-black text-white">
            كشف السائقين المجازين (الإجمالي: {{ number_format($records->total()) }})
        </div>

        @if ($exactHeaders !== [])
            <x-module.exact-table
                :records="$records"
                :headers="$exactHeaders"
                empty-message="لا يوجد سائقون مجازون مسجلون حالياً"
            />
        @else
            <div class="max-h-[74vh] overflow-auto bg-white">
                <table class="executive-excel-table min-w-max w-full text-sm">
                    <thead class="sticky top-0 z-20 bg-slate-950 text-xs sm:text-sm font-black text-white">
                        <tr>
                            <th scope="col" class="sticky top-0 z-20 w-14 whitespace-nowrap bg-slate-950 px-3 py-3.5 text-center">م</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">اسم السائق</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الرقم الوظيفي</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">المهنة</th>
                            <th scope="col" class="sticky top-0 z-20 whitespace-nowrap bg-slate-950 px-4 py-3.5 text-center">الفرع</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        @forelse ($records as $item)
                            @php
                                $rowNumber = ($records->firstItem() ?? 1) + $loop->index;
                            @endphp
                            <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-rose-50/60 transition-colors">
                                <td class="whitespace-nowrap bg-slate-100 px-3 py-3 text-center text-sm font-black text-slate-950 tabular-nums">
                                    {{ $rowNumber }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center text-sm font-black text-slate-950">
                                    {{ $item->driver_name ?: '—' }}
                                </td>
                                <td dir="ltr" class="whitespace-nowrap px-4 py-3 text-center text-sm font-black text-slate-900 tabular-nums">
                                    {{ $item->employee_id ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center text-sm font-bold text-slate-900">
                                    {{ $item->job_title ?: '—' }}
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
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <p class="text-base font-black text-slate-900">لا يوجد سائقون مجازون مسجلون حالياً</p>
                                    <p class="mt-1 text-xs font-bold text-slate-500">يمكنك استيراد ملف Excel/CSV للسائقين المجازين أو إضافة سائق مجاز جديد من الأعلى.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-module.pagination :paginator="$records" />
        @endif
    </div>
</div>

