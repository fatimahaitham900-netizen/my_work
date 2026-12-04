<div class="overflow-x-auto max-h-[75vh]">
    <table class="min-w-full border-collapse text-sm">
        <thead class="sticky top-0 z-10 bg-slate-950 text-xs sm:text-[13px] font-black text-white shadow-sm">
            <tr>
                <th scope="col" class="w-12 whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">المصدر والفترة</th>
                <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">كود المعدة والنوع</th>
                <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">الورشة / الفرع والموقع</th>
                <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">التاريخ / التوقف</th>
                <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">تصنيف العمرة / التوضيب</th>
                <th scope="col" class="min-w-72 border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">تفاصيل العطل والإصلاح</th>
                <th scope="col" class="whitespace-nowrap border-b-2 border-slate-700 px-4 py-3.5 text-center">الموقف</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-slate-200">
            @forelse ($records as $row)
                @php
                    $isWorkshop = ($row['source'] ?? '') === 'workshop';
                    $sourceBadge = match (true) {
                        $isWorkshop => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/30',
                        ($row['report_month'] ?? '') === '2026-11' => 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-600/30',
                        default => 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-600/30',
                    };
                    $catBadge = match ($row['category'] ?? '') {
                        \App\Services\HeavyOverhaulService::CAT_DUAL => 'bg-rose-600 text-white',
                        \App\Services\HeavyOverhaulService::CAT_ENGINE => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/25',
                        \App\Services\HeavyOverhaulService::CAT_GEARBOX => 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-600/25',
                        \App\Services\HeavyOverhaulService::CAT_AXLE => 'bg-indigo-100 text-indigo-900 ring-1 ring-inset ring-indigo-600/25',
                        default => 'bg-slate-100 text-slate-800 ring-1 ring-inset ring-slate-400/30',
                    };
                @endphp
                <tr class="odd:bg-white even:bg-slate-50/80 hover:bg-indigo-50/40 transition-colors">
                    <td class="whitespace-nowrap border-e border-slate-200 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-800 tabular-nums">
                        {{ $loop->iteration }}
                    </td>
                    <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-black {{ $sourceBadge }}">
                            {{ $row['source_label'] }}
                        </span>
                    </td>
                    <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center">
                        <code dir="ltr" class="inline-block rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white">
                            {{ $row['equipment_code'] }}
                        </code>
                        <p class="mt-1 text-[11px] font-bold text-slate-600">{{ $row['vehicle_type'] }}</p>
                    </td>
                    <td class="max-w-xs border-e border-slate-200 px-4 py-3 text-start">
                        <p class="text-xs font-black text-slate-900">{{ $row['workshop'] }}</p>
                        @if (($row['location_detail'] ?? '') !== '' && ($row['location_detail'] ?? '') !== 'توقف حالي بالورشة')
                            <p class="mt-0.5 text-[11px] font-semibold text-slate-500">{{ $row['location_detail'] }}</p>
                        @endif
                    </td>
                    <td class="whitespace-nowrap border-e border-slate-200 px-4 py-3 text-center tabular-nums">
                        <span class="text-xs font-extrabold text-slate-900">{{ $row['date'] }}</span>
                        @if ($row['downtime_days'] !== null)
                            <span class="mt-1 block inline-flex items-center rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-black text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                {{ number_format((int) $row['downtime_days']) }} يوم توقف
                            </span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap border-e border-slate-200 px-3.5 py-3 text-center">
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-black {{ $catBadge }}">
                            {{ $row['category'] }}
                        </span>
                    </td>
                    <td class="min-w-72 max-w-md border-e border-slate-200 px-4 py-3 text-start text-xs sm:text-sm font-bold leading-relaxed text-slate-900">
                        {{ $row['description'] }}
                    </td>
                    <td class="max-w-xs border-slate-200 px-4 py-3 text-center text-xs font-bold {{ $isWorkshop ? 'text-rose-800' : 'text-emerald-800' }}">
                        {{ $row['status_label'] }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-6 py-16 text-center text-sm font-bold text-slate-500">
                        لا توجد عمرات أو أعطال ثقيلة مطابقة للفلاتر المحددة
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

