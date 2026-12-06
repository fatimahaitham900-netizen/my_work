@php
    $rows = $topEquipment['rows'] ?? [];
    $activeFilters = array_filter($filters ?? [], static fn (mixed $v): bool => $v !== null && $v !== '');
@endphp

<div class="space-y-5 p-4 sm:p-6">
    {{-- Top Equipment Table --}}
    <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-lg font-black">
                    ترتيب المعدات والسيارات الأكثر عطلاً وتكراراً للإصلاح
                </h3>
                <p class="mt-0.5 text-xs font-bold text-slate-300">
                    مرتبة من الأعلى تكراراً — اضغط على كود أي معدة لعرض سجل إصلاحاتها التفصيلي
                </p>
            </div>
            @if (auth()->user()?->canUsePageAction('equipment_repairs', 'export'))
            <a
                href="{{ route('equipment-repairs.export', array_merge($activeFilters, ['view' => 'top_equipment'])) }}"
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
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الكود والنوع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الفرع والموقع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-rose-500 bg-rose-950/70 px-4 py-3.5 text-center text-rose-200">عدد الأعطال</th>
                        <th scope="col" class="min-w-72 border-b-2 border-slate-700 px-4 py-3.5 text-start">ملخص الأعطال المسجلة</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-200">
                    @forelse ($rows as $row)
                        <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-rose-50/40 transition-colors">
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
                                <p class="mt-1 text-[11px] font-bold text-slate-600">{{ $row['vehicle_type'] }}</p>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                                <p class="text-xs font-black text-slate-900">{{ $row['branch'] }}</p>
                                <p class="mt-0.5 max-w-44 truncate text-[10px] font-semibold text-slate-500">{{ $row['site_location'] }}</p>
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-200 bg-rose-50/40 px-4 py-3 text-center tabular-nums">
                                <span class="inline-flex min-w-10 items-center justify-center rounded-xl px-3 py-1 text-sm font-black {{ $row['repairs_count'] >= 4 ? 'bg-rose-600 text-white' : ($row['repairs_count'] >= 2 ? 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/30' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $row['repairs_count'] }}×
                                </span>
                            </td>
                            <td class="min-w-80 max-w-xl px-4 py-3 text-start">
                                <ul class="divide-y divide-slate-100 text-xs font-bold text-slate-800">
                                    @foreach ($row['recent_reports'] as $rep)
                                        @php
                                            $dateBadgeClass = match ($rep['report_month'] ?? '') {
                                                '2026-09' => 'bg-emerald-100 text-emerald-950',
                                                '2026-10' => 'bg-amber-100 text-amber-950',
                                                '2026-11' => 'bg-sky-100 text-sky-950',
                                                '2026-12' => 'bg-indigo-100 text-indigo-950',
                                                default => 'bg-slate-200 text-slate-800',
                                            };
                                        @endphp
                                        <li class="flex items-start gap-2 py-1 first:pt-0 last:pb-0 leading-snug">
                                            <span class="mt-0.5 shrink-0 rounded px-1.5 py-0.5 font-mono text-[10px] font-black tabular-nums {{ $dateBadgeClass }}">{{ $rep['date'] }}</span>
                                            <span>{{ $rep['report'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-sm font-bold text-slate-500">لا توجد بيانات مطابقة</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

