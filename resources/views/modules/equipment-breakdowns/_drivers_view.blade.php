@php
    $driverRows = collect($rows ?? []);
    $branches = $driverRows->pluck('branch')->filter(static fn (string $b): bool => $b !== '—' && $b !== '')->unique()->sort()->values()->all();
    $workshopResponses = $driverRows->pluck('workshop_status')->filter(static fn (string $s): bool => $s !== '—' && $s !== '')->unique()->sort()->values()->all();
@endphp

<div
    x-data="{
        q: '',
        branchFilter: '',
        statusFilter: '',
        matches(row) {
            const term = this.q.trim().toLowerCase();
            if (this.branchFilter && row.branch !== this.branchFilter) return false;
            if (this.statusFilter && row.workshop_status !== this.statusFilter) return false;
            if (!term) return true;
            return [row.equipment_code, row.equipment_name, row.branch, row.driver_name, row.employee_id, row.fault_description, row.workshop_status, row.workshop_name]
                .some(v => String(v || '').toLowerCase().includes(term));
        },
        rows: @js($driverRows->values()->all()),
        get filteredCount() {
            return this.rows.filter(r => this.matches(r)).length;
        }
    }"
    class="space-y-4"
>
    {{-- Quick Filter Strip inside Drivers View --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs lg:flex-row lg:items-end lg:justify-between">
        <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-600">بحث سريع</label>
                <input
                    type="search"
                    x-model="q"
                    placeholder="ابحث بكود المعدة، الفرع، السائق، الرقم الوظيفي، العطل، أو الموقف..."
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white focus:outline-none"
                >
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-600">الفرع</label>
                <select x-model="branchFilter" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الفروع</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch }}">{{ $branch }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-600">رد موقف الورش</label>
                <select x-model="statusFilter" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع ردود الورش</option>
                    @foreach ($workshopResponses as $resp)
                        <option value="{{ $resp }}">{{ $resp }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                x-show="q || branchFilter || statusFilter"
                x-cloak
                @click="q = ''; branchFilter = ''; statusFilter = ''"
                class="rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
            >
                إعادة ضبط
            </button>
            <div class="rounded-xl bg-purple-50 px-3.5 py-2 text-xs font-black text-purple-900 ring-1 ring-inset ring-purple-600/25">
                المعروض: <span class="tabular-nums" x-text="filteredCount">{{ $driverRows->count() }}</span> معدة بسائق
            </div>
        </div>
    </div>

    {{-- Executive Joined Table Card --}}
    <div class="overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-950 px-5 py-3.5 text-white">
            <div>
                <h3 class="text-base sm:text-xl font-black">
                    شاشة عرض المعدات المتعطلة المربوطة بالسائقين ({{ $driverRows->count() }} معدة)
                </h3>
                <p class="mt-0.5 text-xs font-semibold text-slate-300">
                    ربط مباشر بين سجل أعطال الورش وبيانات السائقين لعرض كل معدة متوقفة ولها سائق مع رد موقف الورش
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if (auth()->user()?->canUsePageAction('equipment_breakdowns', 'export'))
                <a
                    href="{{ route('equipment-breakdowns.drivers.export') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs sm:text-sm font-black text-white shadow-xs hover:bg-emerald-500 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>تصدير Excel</span>
                </a>
                @endif
                <button
                    type="button"
                    @click="printA4Matrix(@js(route('equipment-breakdowns.drivers.print')))"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs sm:text-sm font-black text-slate-950 shadow-xs hover:bg-sky-100 transition cursor-pointer"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    <span>طباعة A4 مباشرة</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto max-h-[75vh]">
            <table class="min-w-full border-collapse text-sm">
                <thead class="sticky top-0 z-10 bg-slate-900 text-xs sm:text-[13px] font-black text-white shadow-xs">
                    <tr>
                        <th scope="col" class="w-12 whitespace-nowrap border-b-2 border-e border-slate-700 px-3 py-3.5 text-center">م</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">كود المعدة</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الفرع</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">اسم السائق</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">الرقم الوظيفي</th>
                        <th scope="col" class="min-w-56 border-b-2 border-e border-slate-700 px-4 py-3.5 text-start">العطل</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-slate-700 px-4 py-3.5 text-center">تاريخ التوقف</th>
                        <th scope="col" class="whitespace-nowrap border-b-2 border-e border-amber-500/70 bg-amber-500/20 px-4 py-3.5 text-center text-amber-200">أيام التوقف</th>
                        <th scope="col" class="min-w-44 whitespace-nowrap border-b-2 border-slate-700 px-4 py-3.5 text-center">رد موقف الورش</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @forelse ($driverRows as $index => $row)
                        <tr
                            x-show="matches(@js([
                                'equipment_code' => $row['equipment_code'],
                                'equipment_name' => $row['equipment_name'],
                                'branch' => $row['branch'],
                                'driver_name' => $row['driver_name'],
                                'employee_id' => $row['employee_id'],
                                'fault_description' => $row['fault_description'],
                                'workshop_status' => $row['workshop_status'],
                                'workshop_name' => $row['workshop_name'],
                            ]))"
                            class="border-b border-slate-300 even:bg-slate-50/90 hover:bg-purple-50/45 transition-colors"
                        >
                            <td class="whitespace-nowrap border-e border-slate-300 bg-slate-100/70 px-3 py-3 text-center text-xs font-black text-slate-900 tabular-nums">
                                {{ $index + 1 }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-4 py-3 text-center">
                                <code dir="ltr" class="inline-block rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white">
                                    {{ $row['equipment_code'] }}
                                </code>
                                @if ($row['equipment_name'] !== '—' || $row['brand'] !== '')
                                    <p class="mt-1 text-[11px] font-bold text-slate-600">
                                        {{ $row['equipment_name'] }}{{ $row['brand'] !== '' ? ' • '.$row['brand'] : '' }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-4 py-3 text-center">
                                @if ($row['branch'] !== '—')
                                    <span class="inline-flex items-center rounded-full bg-sky-100 px-3 py-1 text-xs font-black text-sky-950 ring-1 ring-inset ring-sky-600/30">
                                        {{ $row['branch'] }}
                                    </span>
                                @else
                                    <span class="font-bold text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-4 py-3 text-start text-sm font-black text-slate-950">
                                {{ $row['driver_name'] }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-4 py-3 text-center">
                                <span dir="ltr" class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-black text-slate-900 ring-1 ring-inset ring-slate-300 tabular-nums">
                                    {{ $row['employee_id'] }}
                                </span>
                            </td>
                            <td class="min-w-56 max-w-sm border-e border-slate-300 px-4 py-3 text-start text-xs sm:text-sm font-bold leading-relaxed text-slate-900">
                                {{ $row['fault_description'] }}
                            </td>
                            <td class="whitespace-nowrap border-e border-slate-300 px-4 py-3 text-center text-xs sm:text-sm font-extrabold text-slate-900 tabular-nums">
                                {{ $row['breakdown_date_display'] }}
                            </td>
                            <td class="whitespace-nowrap border-e-2 border-slate-400 bg-rose-50/75 px-4 py-3 text-center">
                                <span class="inline-flex items-center rounded-lg bg-rose-100 px-2.5 py-1 text-xs sm:text-sm font-black text-rose-700 ring-1 ring-inset ring-rose-600/30 tabular-nums">
                                    {{ number_format((int) $row['downtime_days']) }} يوم
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-black {{ $row['status_badge'] }}">
                                        {{ $row['workshop_status'] }}
                                    </span>
                                    @if ($row['workshop_name'] !== '—')
                                        <span class="text-[11px] font-bold text-slate-600">{{ $row['workshop_name'] }}</span>
                                    @endif
                                    @if ($row['spare_parts_delay'])
                                        <span class="inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-950 ring-1 ring-inset ring-amber-600/30">
                                            تأخر قطع غيار
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center">
                                <p class="text-base font-black text-slate-700">لا توجد معدات متوقفة مرتبطة بسائقين حالياً</p>
                                <p class="mt-1 text-xs font-bold text-slate-500">يتم الربط تلقائياً بين صفحة الأعطال وصفحة السائقين حسب كود المعدة.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

