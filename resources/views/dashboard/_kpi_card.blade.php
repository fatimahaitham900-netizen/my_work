@php
    $cardSpanClass = match (true) {
        ! empty($card['full_width']) => 'executive-kpi-card--full',
        ! empty($card['quad']) => 'executive-kpi-card--quad',
        ! empty($card['triple']) => 'executive-kpi-card--triple',
        ! empty($card['four_cols']) => 'executive-kpi-card--four',
        ! empty($card['wide']) => 'executive-kpi-card--wide',
        ! empty($card['compact_two']) || count($card['cells'] ?? []) > 1 => 'executive-kpi-card--mobile-full',
        default => 'executive-kpi-card',
    };

    $headerThemeMap = [
        'total_project_rental_equipment' => ['ring' => 'ring-emerald-500/25', 'header' => 'border-b-2 border-emerald-400 bg-gradient-to-l from-slate-950 via-emerald-950 to-slate-950', 'dot' => 'bg-emerald-400 ring-emerald-400/25'],
        'maintenance_deviations' => ['ring' => 'ring-rose-500/25', 'header' => 'border-b-2 border-rose-500 bg-gradient-to-l from-slate-950 via-rose-950 to-slate-950', 'dot' => 'bg-rose-400 ring-rose-400/25'],
        'ownership_transfers' => ['ring' => 'ring-sky-500/25', 'header' => 'border-b-2 border-sky-400 bg-gradient-to-l from-slate-950 via-blue-950 to-slate-950', 'dot' => 'bg-sky-400 ring-sky-400/25'],
        'idle_project_equipment' => ['ring' => 'ring-purple-500/25', 'header' => 'border-b-2 border-purple-400 bg-gradient-to-l from-slate-950 via-purple-950 to-slate-950', 'dot' => 'bg-purple-400 ring-purple-400/25'],
        'registration_amendment_needed' => ['ring' => 'ring-amber-500/25', 'header' => 'border-b-2 border-amber-400 bg-gradient-to-l from-slate-950 via-amber-950 to-slate-950', 'dot' => 'bg-amber-400 ring-amber-400/25'],
        'accidents_and_insurance_status' => ['ring' => 'ring-rose-500/25', 'header' => 'border-b-2 border-rose-500 bg-gradient-to-l from-slate-950 via-rose-950 to-slate-950', 'dot' => 'bg-rose-400 ring-rose-400/25'],
        'spare_part_transfers' => ['ring' => 'ring-indigo-500/25', 'header' => 'border-b-2 border-sky-400 bg-gradient-to-l from-slate-950 via-indigo-950 to-slate-950', 'dot' => 'bg-sky-400 ring-sky-400/25'],
        'diesel_consumption_control' => ['ring' => 'ring-emerald-500/25', 'header' => 'border-b-2 border-emerald-400 bg-gradient-to-l from-slate-950 via-emerald-950 to-slate-950', 'dot' => 'bg-emerald-400 ring-emerald-400/25'],
        'high_oil_consumption_equipment' => ['ring' => 'ring-amber-500/25', 'header' => 'border-b-2 border-amber-400 bg-gradient-to-l from-slate-950 via-amber-950 to-slate-950', 'dot' => 'bg-amber-400 ring-amber-400/25'],
        'equipment_department_investigations' => ['ring' => 'ring-purple-500/25', 'header' => 'border-b-2 border-purple-400 bg-gradient-to-l from-slate-950 via-purple-950 to-slate-950', 'dot' => 'bg-purple-400 ring-purple-400/25'],
        'monthly_payment_certificate_delays' => ['ring' => 'ring-rose-500/25', 'header' => 'border-b-2 border-rose-500 bg-gradient-to-l from-slate-950 via-rose-950 to-slate-950', 'dot' => 'bg-rose-400 ring-rose-400/25'],
        'project_targets_month_12' => ['ring' => 'ring-sky-500/25', 'header' => 'border-b-2 border-sky-400 bg-gradient-to-l from-slate-950 via-blue-950 to-slate-950', 'dot' => 'bg-sky-400 ring-sky-400/25'],
        'equipment_department_plan' => ['ring' => 'ring-emerald-500/25', 'header' => 'border-b-2 border-emerald-400 bg-gradient-to-l from-slate-950 via-emerald-950 to-slate-950', 'dot' => 'bg-emerald-400 ring-emerald-400/25'],
        'projects_needing_diesel_funding' => ['ring' => 'ring-amber-500/25', 'header' => 'border-b-2 border-amber-400 bg-gradient-to-l from-slate-950 via-amber-950 to-slate-950', 'dot' => 'bg-amber-400 ring-amber-400/25'],
    ];

    $cellThemeMap = [
        'text-emerald-600' => ['bar' => 'bg-emerald-600', 'border' => 'border-emerald-700', 'header' => 'bg-emerald-50 text-emerald-950', 'bg' => 'bg-emerald-50/55 hover:bg-white'],
        'text-blue-600' => ['bar' => 'bg-blue-600', 'border' => 'border-blue-700', 'header' => 'bg-blue-50 text-blue-950', 'bg' => 'bg-blue-50/55 hover:bg-white'],
        'text-rose-600' => ['bar' => 'bg-rose-600', 'border' => 'border-rose-700', 'header' => 'bg-rose-50 text-rose-950', 'bg' => 'bg-rose-50/55 hover:bg-white'],
        'text-purple-700' => ['bar' => 'bg-purple-600', 'border' => 'border-purple-700', 'header' => 'bg-purple-50 text-purple-950', 'bg' => 'bg-purple-50/55 hover:bg-white'],
        'text-amber-600' => ['bar' => 'bg-amber-500', 'border' => 'border-amber-600', 'header' => 'bg-amber-50 text-amber-950', 'bg' => 'bg-amber-50/55 hover:bg-white'],
        'text-slate-950' => ['bar' => 'bg-slate-900', 'border' => 'border-slate-900', 'header' => 'bg-slate-100 text-slate-950', 'bg' => 'bg-slate-50/80 hover:bg-white'],
    ];

    $cardTheme = $headerThemeMap[$card['key'] ?? ''] ?? ['ring' => 'ring-slate-500/20', 'header' => 'border-b-2 border-slate-500 bg-gradient-to-l from-slate-950 via-slate-900 to-indigo-950', 'dot' => 'bg-emerald-400 ring-emerald-400/25'];
    $cellCount = count($card['cells'] ?? []);
    $isMultiCell = $cellCount > 1;
    $cellGridColsClass = match (true) {
        $cellCount === 3 => 'grid-cols-3',
        $cellCount >= 2 => 'grid-cols-2',
        default => 'grid-cols-1',
    };
@endphp

<div class="{{ $cardSpanClass }} flex flex-col overflow-hidden rounded-2xl border-2 border-slate-950 bg-slate-100/80 shadow-lg shadow-slate-900/10 ring-1 {{ $cardTheme['ring'] }} transition-all duration-150 hover:-translate-y-0.5 hover:shadow-xl">
    {{-- Vibrant Gradient Executive Card Title --}}
    <a
        href="{{ route($card['route'], $card['route_params'] ?? []) }}"
        class="flex min-h-[54px] sm:min-h-[66px] items-center justify-center gap-2 {{ $cardTheme['header'] }} px-2.5 sm:px-3.5 py-2.5 text-center text-sm sm:text-base xl:text-[19px] font-black leading-snug tracking-tight text-white transition-opacity hover:opacity-95"
    >
        <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full ring-4 {{ $cardTheme['dot'] }}"></span>
        <span>{{ $card['title'] }}</span>
    </a>

    {{-- Inner Styled Boxes --}}
    <div class="grid flex-1 {{ $cellGridColsClass }} gap-2 p-2 sm:gap-2.5 sm:p-2.5">
        @foreach ($card['cells'] as $cell)
            @php
                $isCellEditable = ! empty($cell['editable']) || ! empty($card['editable']);
                $cellMetricKey = $cell['metric_key'] ?? ($card['metric_key'] ?? null);
                $cellRawValue = $cell['raw_value'] ?? ($card['raw_value'] ?? $cell['value']);
                $cellTheme = $cellThemeMap[$cell['color'] ?? 'text-slate-950'] ?? $cellThemeMap['text-slate-950'];
                $numSizeClass = $isMultiCell && empty($card['four_cols'])
                    ? 'text-2xl sm:text-3xl xl:text-[34px]'
                    : 'text-3xl sm:text-4xl xl:text-[44px]';
            @endphp

            <div class="group flex flex-col justify-between overflow-hidden rounded-xl border-2 {{ $cellTheme['border'] }} {{ $cellTheme['bg'] }} shadow-xs transition-all duration-150 hover:shadow-md">
                <span class="block h-1.5 w-full {{ $cellTheme['bar'] }}"></span>

                <div class="flex min-h-[40px] sm:min-h-[46px] items-center justify-center border-b border-slate-300/80 {{ $cellTheme['header'] }} px-1.5 sm:px-2 py-1.5 text-center">
                    <span class="{{ $isMultiCell && empty($card['four_cols']) ? 'text-xs sm:text-sm xl:text-[15px]' : 'text-sm sm:text-base xl:text-[17px]' }} font-black leading-snug break-words">
                        {{ $cell['label'] }}
                    </span>
                </div>

                @if ($isCellEditable && $cellMetricKey)
                    <div
                        x-data="{
                            editing: false,
                            saving: false,
                            rawValue: @js($cellRawValue),
                            displayValue: @js($cell['value']),
                            canEdit: @js((bool) auth()->user()?->canManageDeviations()),
                            async saveMetric() {
                                if (this.saving) return;
                                this.saving = true;
                                try {
                                    const response = await fetch(@js(route('dashboard.metrics.update', $cellMetricKey, false)), {
                                        method: 'PATCH',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                        },
                                        body: JSON.stringify({ value: String(this.rawValue ?? '') }),
                                    });
                                    if (response.ok) {
                                        const data = await response.json();
                                        this.rawValue = data.raw_value;
                                        this.displayValue = data.display_value;
                                        this.editing = false;
                                        if (window.Alpine && Alpine.store('toast')) {
                                            Alpine.store('toast').push(data.message || 'تم الحفظ بنجاح');
                                        }
                                    }
                                } finally {
                                    this.saving = false;
                                }
                            }
                        }"
                        class="relative flex flex-1 min-h-[82px] sm:min-h-[96px] w-full items-center justify-center px-2 sm:px-3 pt-2 {{ auth()->user()?->canManageDeviations() ? 'pb-7' : 'pb-3' }}"
                    >
                        <div x-show="!editing" class="flex items-center justify-center gap-2 w-full">
                            <button
                                type="button"
                                @click="if (canEdit) { editing = true; $nextTick(() => $refs.metricInput.focus()); }"
                                :class="canEdit ? 'cursor-pointer hover:opacity-80' : 'cursor-default'"
                                class="{{ $numSizeClass }} font-black tracking-tight tabular-nums break-words {{ $colorClasses[$cell['color']] ?? 'text-black' }}"
                                title="اضغط لتعديل القيمة مباشرة"
                            >
                                <span x-text="displayValue">{{ $cell['value'] }}</span>
                            </button>

                            @if (auth()->user()?->canManageDeviations())
                                <button
                                    type="button"
                                    @click="editing = true; $nextTick(() => $refs.metricInput.focus())"
                                    class="absolute bottom-1.5 end-1.5 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white/95 px-2 py-0.5 text-[11px] font-bold text-slate-600 shadow-2xs hover:border-slate-900 hover:bg-slate-900 hover:text-white transition cursor-pointer"
                                    title="تعديل الرقم من المربع"
                                >
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                    </svg>
                                    <span>تعديل</span>
                                </button>
                            @endif
                        </div>

                        <form
                            x-show="editing"
                            x-cloak
                            @submit.prevent="saveMetric()"
                            class="flex w-full max-w-xs items-center justify-center gap-2"
                        >
                            <input
                                x-ref="metricInput"
                                type="text"
                                x-model="rawValue"
                                @keydown.escape.prevent="editing = false"
                                class="w-full rounded-xl border-2 border-slate-900 bg-white px-3 py-2 text-center text-xl font-black text-slate-950 focus:outline-none"
                            >
                            <button
                                type="submit"
                                :disabled="saving"
                                class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-black text-white hover:bg-emerald-700 transition cursor-pointer shrink-0"
                            >
                                حفظ
                            </button>
                            <button
                                type="button"
                                @click="editing = false"
                                class="rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer shrink-0"
                            >
                                إلغاء
                            </button>
                        </form>
                    </div>
                @else
                    <a
                        href="{{ route($cell['route'] ?? $card['route'], $cell['params'] ?? []) }}"
                        class="flex flex-1 min-h-[72px] sm:min-h-[92px] w-full items-center justify-center px-1.5 sm:px-2 py-3 text-center {{ $numSizeClass }} font-black tracking-tight tabular-nums {{ $colorClasses[$cell['color']] ?? 'text-black' }} group-hover:scale-105 transition-transform duration-150"
                    >
                        {{ $cell['value'] }}
                    </a>
                @endif
            </div>
        @endforeach
    </div>
</div>

