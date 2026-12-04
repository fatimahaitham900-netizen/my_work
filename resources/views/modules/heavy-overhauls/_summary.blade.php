@php
    $byCategory = $summary['by_category'] ?? [];
    $byWorkshop = $summary['by_workshop'] ?? [];
    $repeatedUnits = $summary['repeated_units'] ?? [];
@endphp

<div class="space-y-6 p-4 sm:p-6">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Breakdown by Heavy Overhaul Category --}}
        <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
            <div class="bg-slate-950 px-5 py-3 text-white">
                <h3 class="text-sm sm:text-base font-black">توزيع الأعطال الثقيلة حسب نوع العمرة / التوضيب</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-xs sm:text-sm">
                    <thead class="bg-slate-100 text-slate-900 font-black">
                        <tr>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">التصنيف</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center text-rose-800">بالورشة</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center text-amber-800">شهر 10</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center text-sky-800">شهر 11</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">الإجمالي</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">الوحدات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($byCategory as $row)
                            <tr class="even:bg-slate-50/80">
                                <td class="px-3 py-2.5 font-black text-slate-950">{{ $row['category'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-rose-700 tabular-nums">{{ $row['workshop_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-amber-800 tabular-nums">{{ $row['oct_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-sky-800 tabular-nums">{{ $row['nov_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-slate-950 tabular-nums">{{ $row['total_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-indigo-800 tabular-nums">{{ $row['unique_units'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Breakdown by Workshop / Branch --}}
        <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-white shadow-sm">
            <div class="bg-slate-950 px-5 py-3 text-white">
                <h3 class="text-sm sm:text-base font-black">توزيع العمرات والأعطال الثقيلة حسب الورشة والفرع</h3>
            </div>
            <div class="max-h-[48vh] overflow-auto">
                <table class="min-w-full border-collapse text-xs sm:text-sm">
                    <thead class="sticky top-0 bg-slate-100 text-slate-900 font-black">
                        <tr>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">الورشة / الفرع</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center text-rose-800">بالورشة</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center text-amber-800">شهر 10</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center text-sky-800">شهر 11</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-center">الإجمالي</th>
                            <th class="border-b-2 border-slate-300 px-3 py-2.5 text-start">الأبرز</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($byWorkshop as $row)
                            <tr class="even:bg-slate-50/80">
                                <td class="px-3 py-2.5 font-black text-slate-950">{{ $row['workshop'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-rose-700 tabular-nums">{{ $row['workshop_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-amber-800 tabular-nums">{{ $row['oct_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-sky-800 tabular-nums">{{ $row['nov_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-black text-slate-950 tabular-nums">{{ $row['total_count'] }}</td>
                                <td class="px-3 py-2.5 text-xs font-bold text-slate-700">{{ $row['top_category'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Equipment with Repeated Heavy Faults / Overhauls --}}
    <div class="overflow-hidden rounded-2xl border-2 border-rose-800 bg-white shadow-sm">
        <div class="bg-rose-950 px-5 py-3 text-white">
            <h3 class="text-sm sm:text-base font-black">معدات تكررت فيها الأعطال الثقيلة أو العمرات ({{ count($repeatedUnits) }} معدة)</h3>
            <p class="mt-0.5 text-xs font-bold text-rose-200">معدات ظهرت أكثر من مرة بين الأعطال الثقيلة بالورش وسجل التوضيب والعمرات</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-xs sm:text-sm">
                <thead class="bg-slate-900 text-white font-black">
                    <tr>
                        <th class="border-b-2 border-e border-slate-700 px-3 py-2.5 text-center">م</th>
                        <th class="border-b-2 border-e border-slate-700 px-3 py-2.5 text-center">الكود والنوع</th>
                        <th class="border-b-2 border-e border-slate-700 px-3 py-2.5 text-start">الورشة / الفرع</th>
                        <th class="border-b-2 border-e border-slate-700 px-3 py-2.5 text-center">متوقفة بالورشة</th>
                        <th class="border-b-2 border-e border-slate-700 px-3 py-2.5 text-center">بسجل الإصلاح</th>
                        <th class="border-b-2 border-e border-slate-700 px-3 py-2.5 text-center">الإجمالي</th>
                        <th class="border-b-2 border-slate-700 px-3 py-2.5 text-start">السجل الكامل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($repeatedUnits as $u)
                        <tr class="even:bg-rose-50/35">
                            <td class="border-e border-slate-200 px-3 py-2.5 text-center font-black tabular-nums">{{ $loop->iteration }}</td>
                            <td class="border-e border-slate-200 px-3 py-2.5 text-center">
                                <span dir="ltr" class="inline-block rounded bg-slate-900 px-2 py-0.5 font-mono text-xs font-black text-white">{{ $u['equipment_code'] }}</span>
                                <span class="block text-[10px] font-bold text-slate-500 mt-0.5">{{ $u['vehicle_type'] }}</span>
                            </td>
                            <td class="border-e border-slate-200 px-3 py-2.5 font-bold text-slate-900">{{ $u['workshops'] }}</td>
                            <td class="border-e border-slate-200 px-3 py-2.5 text-center font-black text-rose-700 tabular-nums">{{ $u['workshop_count'] }}</td>
                            <td class="border-e border-slate-200 px-3 py-2.5 text-center font-black text-sky-800 tabular-nums">{{ $u['repairs_count'] }}</td>
                            <td class="border-e border-slate-200 px-3 py-2.5 text-center font-black text-slate-950 tabular-nums">{{ $u['total_count'] }}×</td>
                            <td class="px-3 py-2.5 text-xs font-bold text-slate-700">{{ $u['details'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm font-bold text-slate-500">لا توجد حالات تكرار مطابقة للفلاتر الحالية</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
