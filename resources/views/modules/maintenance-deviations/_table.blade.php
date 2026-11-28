@php
    $canEditRows = (bool) auth()->user()?->canManageDeviations();
    $extraHeaders = \App\Support\ExtraColumns::headers($records);
@endphp

<div class="overflow-x-auto max-h-[72vh] overflow-y-auto">
    <table class="min-w-full border-collapse text-center text-sm sm:text-base">
        <thead class="sticky top-0 z-10">
            <tr class="border-b-2 border-slate-900 bg-slate-950 text-white">
                <th scope="col" class="w-24 whitespace-nowrap border-e-2 border-slate-700 px-3 py-3.5 text-center text-xs sm:text-sm font-black tracking-wide">التاريخ</th>
                <th scope="col" class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-center text-xs sm:text-sm font-black tracking-wide">نسبة الصيانة اليومية</th>
                <th scope="col" class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-center text-xs sm:text-sm font-black tracking-wide">نسبة الصيانة الوقائية</th>
                <th scope="col" class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-center text-xs sm:text-sm font-black tracking-wide">نسبة انحراف الصيانة اليومية</th>
                <th scope="col" class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-center text-xs sm:text-sm font-black tracking-wide">نسبة انحراف الصيانة الوقائية</th>
                <th scope="col" class="min-w-[160px] whitespace-nowrap px-4 py-3.5 text-center text-xs sm:text-sm font-black tracking-wide">ملاحظات</th>
                <x-module.extra-headers :headers="$extraHeaders" />
            </tr>
        </thead>
        <tbody class="bg-white">
            @forelse ($records as $item)
                @php
                    $extraText = is_array($item->extra_columns)
                        ? (string) json_encode($item->extra_columns, JSON_UNESCAPED_UNICODE)
                        : (string) ($item->extra_columns ?? '');
                    $combinedNote = trim((string) ($item->status_note ?? '').' '.(string) ($item->notes ?? '').' '.$extraText);

                    $isOnLeave = $item->row_type === 'on_leave'
                        || ($item->daily_maintenance_rate === null && $item->preventive_maintenance_rate === null && str_contains($combinedNote, 'مجاز'));
                    $isDayOff = ! $isOnLeave && in_array($item->row_type, ['day_off', 'holiday'], true);
                    $isEmptyActive = ! $isOnLeave && ! $isDayOff
                        && $item->daily_maintenance_rate === null
                        && $item->preventive_maintenance_rate === null;

                    $rowBgClass = match (true) {
                        $isOnLeave => 'bg-amber-50/85 hover:bg-amber-100/70',
                        $isDayOff => 'bg-sky-50/80 hover:bg-sky-100/70',
                        default => 'bg-white even:bg-slate-50/70 hover:bg-emerald-50/40',
                    };

                    $initialDaily = $item->daily_maintenance_rate !== null ? (string) ((int) round((float) $item->daily_maintenance_rate)) : '';
                    $initialPreventive = $item->preventive_maintenance_rate !== null ? (string) ((int) round((float) $item->preventive_maintenance_rate)) : '';
                    $initialDailyDev = $item->daily_deviation_rate !== null ? (string) ((int) round((float) $item->daily_deviation_rate)) : '';
                    $initialPreventiveDev = $item->preventive_deviation_rate !== null ? (string) ((int) round((float) $item->preventive_deviation_rate)) : '';

                    $prevDevInt = $item->preventive_deviation_rate !== null ? (int) round((float) $item->preventive_deviation_rate) : null;
                    $dailyRateInt = $item->daily_maintenance_rate !== null ? (int) round((float) $item->daily_maintenance_rate) : null;
                    $prevRateInt = $item->preventive_maintenance_rate !== null ? (int) round((float) $item->preventive_maintenance_rate) : null;
                    $dailyDevInt = $item->daily_deviation_rate !== null ? (int) round((float) $item->daily_deviation_rate) : null;
                @endphp
                <tr
                    x-data="{
                        inlineEditing: false,
                        savingInline: false,
                        rowType: @js($isOnLeave ? 'on_leave' : ($isDayOff ? 'day_off' : 'active')),
                        dailyRate: @js($initialDaily),
                        preventiveRate: @js($initialPreventive),
                        dailyDev: @js($initialDailyDev),
                        preventiveDev: @js($initialPreventiveDev),
                        statusNote: @js($item->status_note ?? ($isOnLeave ? 'مسؤول الصيانة مجاز' : '')),
                        notes: @js($item->notes ?? ''),
                        autoCalc() {
                            const d = parseFloat(this.dailyRate);
                            if (!isNaN(d)) {
                                this.dailyDev = String(Math.max(0, 100 - d));
                            }
                            const p = parseFloat(this.preventiveRate);
                            if (!isNaN(p)) {
                                this.preventiveDev = String(Math.max(0, 100 - p));
                            }
                        },
                        async saveInline() {
                            if (this.savingInline) return;
                            this.savingInline = true;
                            try {
                                const response = await fetch(@js(route('maintenance-deviations.update', $item)), {
                                    method: 'PUT',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    },
                                    body: JSON.stringify({
                                        day_number: @js($item->day_number),
                                        row_type: this.rowType,
                                        daily_maintenance_rate: this.rowType === 'active' ? this.dailyRate : null,
                                        preventive_maintenance_rate: this.rowType === 'active' ? this.preventiveRate : null,
                                        daily_deviation_rate: this.rowType === 'active' ? this.dailyDev : null,
                                        preventive_deviation_rate: this.rowType === 'active' ? this.preventiveDev : null,
                                        status_note: this.rowType !== 'active' ? (this.statusNote || (this.rowType === 'on_leave' ? 'مسؤول الصيانة مجاز' : '')) : null,
                                        notes: this.notes || null,
                                    }),
                                });
                                if (response.ok) {
                                    this.inlineEditing = false;
                                    if (window.Alpine && Alpine.store('toast')) {
                                        Alpine.store('toast').push('تم حفظ بيانات اليوم بنجاح');
                                    }
                                    await applyFilters();
                                }
                            } finally {
                                this.savingInline = false;
                            }
                        }
                    }"
                    class="border-b-2 border-slate-300 {{ $rowBgClass }} transition-colors"
                >
                    {{-- التاريخ --}}
                    <td class="whitespace-nowrap border-e-2 border-slate-300 bg-slate-100/70 px-3 py-3 font-black text-slate-950 tabular-nums">
                        {{ $item->day_number ?? '—' }}
                    </td>

                    {{-- نسبة الصيانة اليومية --}}
                    <td
                        @if ($canEditRows)
                            @click="if (!inlineEditing) { inlineEditing = true; }"
                        @endif
                        class="whitespace-nowrap border-e-2 border-slate-300 px-3 py-2.5 font-black text-slate-900 tabular-nums {{ $canEditRows ? 'cursor-pointer' : '' }}"
                    >
                        <template x-if="!inlineEditing">
                            <span>
                                @if (! $isOnLeave && ! $isDayOff && $dailyRateInt !== null)
                                    <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-0.5 text-sm font-black {{ $dailyRateInt >= 95 ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">
                                        {{ $dailyRateInt }}%
                                    </span>
                                @elseif ($isEmptyActive && $canEditRows)
                                    <span class="text-xs font-bold text-slate-400 hover:text-slate-700">+ اضغط للإدخال</span>
                                @else
                                    <span class="text-slate-400 font-bold">—</span>
                                @endif
                            </span>
                        </template>
                        <template x-if="inlineEditing">
                            <div class="flex items-center justify-center gap-1.5" @click.stop>
                                <select
                                    x-model="rowType"
                                    class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-bold text-slate-800 focus:border-slate-900 focus:outline-none"
                                >
                                    <option value="active">نسبة %</option>
                                    <option value="on_leave">مسؤول مجاز</option>
                                    <option value="day_off">إجازة / توقف</option>
                                </select>
                                <input
                                    x-show="rowType === 'active'"
                                    type="number"
                                    min="0"
                                    max="100"
                                    placeholder="99"
                                    x-model="dailyRate"
                                    @input="autoCalc()"
                                    @keydown.enter.prevent="saveInline()"
                                    class="w-20 rounded-lg border-2 border-slate-900 bg-white px-2 py-1 text-center text-sm font-black text-black focus:outline-none"
                                >
                            </div>
                        </template>
                    </td>

                    {{-- نسبة الصيانة الوقائية --}}
                    <td
                        @if ($canEditRows)
                            @click="if (!inlineEditing) { inlineEditing = true; }"
                        @endif
                        class="whitespace-nowrap border-e-2 border-slate-300 px-3 py-2.5 font-black text-slate-900 tabular-nums {{ $canEditRows ? 'cursor-pointer' : '' }}"
                    >
                        <template x-if="!inlineEditing">
                            <span>
                                @if (! $isOnLeave && ! $isDayOff && $prevRateInt !== null)
                                    <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-0.5 text-sm font-black {{ $prevRateInt >= 90 ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' : ($prevRateInt >= 75 ? 'bg-sky-50 text-sky-800 ring-1 ring-sky-200' : 'bg-amber-50 text-amber-900 ring-1 ring-amber-200') }}">
                                        {{ $prevRateInt }}%
                                    </span>
                                @else
                                    <span class="text-slate-400 font-bold">—</span>
                                @endif
                            </span>
                        </template>
                        <template x-if="inlineEditing">
                            <div @click.stop>
                                <input
                                    x-show="rowType === 'active'"
                                    type="number"
                                    min="0"
                                    max="100"
                                    placeholder="74"
                                    x-model="preventiveRate"
                                    @input="autoCalc()"
                                    @keydown.enter.prevent="saveInline()"
                                    class="w-20 rounded-lg border-2 border-slate-900 bg-white px-2 py-1 text-center text-sm font-black text-black focus:outline-none"
                                >
                            </div>
                        </template>
                    </td>

                    {{-- نسبة انحراف الصيانة اليومية --}}
                    <td
                        @if ($canEditRows)
                            @click="if (!inlineEditing) { inlineEditing = true; }"
                        @endif
                        class="whitespace-nowrap border-e-2 border-slate-300 px-3 py-2.5 font-black text-blue-700 tabular-nums {{ $canEditRows ? 'cursor-pointer' : '' }}"
                    >
                        <template x-if="!inlineEditing">
                            <span>
                                @if (! $isOnLeave && ! $isDayOff && $dailyDevInt !== null)
                                    <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-0.5 text-sm font-black {{ $dailyDevInt >= 5 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-blue-50 text-blue-800 ring-1 ring-blue-200' }}">
                                        {{ $dailyDevInt }}%
                                    </span>
                                @else
                                    <span class="text-slate-400 font-bold">—</span>
                                @endif
                            </span>
                        </template>
                        <template x-if="inlineEditing">
                            <div @click.stop>
                                <input
                                    x-show="rowType === 'active'"
                                    type="number"
                                    min="0"
                                    max="100"
                                    x-model="dailyDev"
                                    @keydown.enter.prevent="saveInline()"
                                    class="w-20 rounded-lg border border-blue-400 bg-blue-50/60 px-2 py-1 text-center text-sm font-black text-blue-800 focus:outline-none"
                                >
                            </div>
                        </template>
                    </td>

                    {{-- نسبة انحراف الصيانة الوقائية --}}
                    <td
                        @if ($canEditRows)
                            @click="if (!inlineEditing) { inlineEditing = true; }"
                        @endif
                        class="whitespace-nowrap border-e-2 border-slate-300 px-3 py-2.5 font-black tabular-nums {{ $canEditRows ? 'cursor-pointer' : '' }}"
                    >
                        <template x-if="!inlineEditing">
                            <span>
                                @if ($isOnLeave)
                                    <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-100 px-3 py-1 text-xs font-black text-amber-900">
                                        {{ $item->status_note ?: 'مسؤول الصيانة مجاز' }}
                                    </span>
                                @elseif ($isDayOff)
                                    @if ($item->status_note)
                                        <span class="inline-flex items-center rounded-full border border-sky-300 bg-sky-100 px-3 py-1 text-xs font-black text-sky-900">
                                            {{ $item->status_note }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-bold">—</span>
                                    @endif
                                @elseif ($prevDevInt !== null)
                                    <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-0.5 text-sm font-black {{ $prevDevInt >= 25 ? 'bg-rose-100 text-rose-800 ring-1 ring-rose-300' : ($prevDevInt >= 10 ? 'bg-amber-100 text-amber-900 ring-1 ring-amber-300' : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200') }}">
                                        {{ $prevDevInt }}%
                                    </span>
                                @else
                                    <span class="text-slate-400 font-bold">—</span>
                                @endif
                            </span>
                        </template>
                        <template x-if="inlineEditing">
                            <div class="inline-flex items-center justify-center gap-1.5" @click.stop>
                                <input
                                    x-show="rowType === 'active'"
                                    type="number"
                                    min="0"
                                    max="100"
                                    x-model="preventiveDev"
                                    @keydown.enter.prevent="saveInline()"
                                    class="w-20 rounded-lg border border-rose-400 bg-rose-50/60 px-2 py-1 text-center text-sm font-black text-rose-700 focus:outline-none"
                                >
                                <input
                                    x-show="rowType !== 'active'"
                                    type="text"
                                    placeholder="مسؤول الصيانة مجاز"
                                    x-model="statusNote"
                                    @keydown.enter.prevent="saveInline()"
                                    class="w-40 rounded-lg border border-slate-400 bg-white px-2.5 py-1 text-center text-xs font-bold text-black focus:outline-none"
                                >
                            </div>
                        </template>
                    </td>

                    {{-- ملاحظات --}}
                    <td
                        @if ($canEditRows)
                            @click="if (!inlineEditing) { inlineEditing = true; }"
                        @endif
                        class="px-3 py-2.5 text-xs sm:text-sm font-bold text-slate-700 {{ $canEditRows ? 'cursor-pointer' : '' }}"
                    >
                        <template x-if="!inlineEditing">
                            <span>{{ $item->notes ?: '—' }}</span>
                        </template>
                        <template x-if="inlineEditing">
                            <div class="inline-flex items-center justify-center gap-1.5" @click.stop>
                                <input
                                    type="text"
                                    placeholder="ملاحظات..."
                                    x-model="notes"
                                    @keydown.enter.prevent="saveInline()"
                                    class="w-36 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    @click="saveInline()"
                                    :disabled="savingInline"
                                    class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-black text-white hover:bg-emerald-700 transition cursor-pointer"
                                >
                                    حفظ
                                </button>
                                <button
                                    type="button"
                                    @click="inlineEditing = false"
                                    class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                >
                                    إلغاء
                                </button>
                            </div>
                        </template>
                    </td>

                    <x-module.extra-cells :headers="$extraHeaders" :record="$item" />
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 6 + count($extraHeaders) }}" class="px-6 py-12 text-center">
                        <p class="text-sm font-bold text-slate-800">لا توجد سجلات مطابقة</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if (($summary['active_days'] ?? 0) > 0)
            <tfoot class="sticky bottom-0 z-10">
                <tr class="border-t-2 border-slate-950 bg-slate-900 text-base sm:text-lg font-black text-white">
                    <td class="whitespace-nowrap border-e-2 border-slate-700 px-3 py-3.5">الإجمالي</td>
                    <td class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-emerald-300 tabular-nums">{{ $summary['daily_maintenance_rate'] }}%</td>
                    <td class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-sky-300 tabular-nums">{{ $summary['preventive_maintenance_rate'] }}%</td>
                    <td class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-blue-300 tabular-nums">{{ $summary['daily_deviation_rate'] }}%</td>
                    <td class="whitespace-nowrap border-e-2 border-slate-700 px-4 py-3.5 text-rose-300 tabular-nums">{{ $summary['preventive_deviation_rate'] }}%</td>
                    <td class="whitespace-nowrap px-4 py-3.5 text-xs font-bold text-slate-300">متوسط {{ $summary['active_days'] }} يوم عمل فعّال</td>
                    @foreach ($extraHeaders as $_)
                        <td class="border-s-2 border-slate-700 px-3 py-3.5">—</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</div>

<x-module.pagination :paginator="$records" />
