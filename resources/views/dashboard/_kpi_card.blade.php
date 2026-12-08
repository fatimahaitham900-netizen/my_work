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

    $cellCount = count($card['cells'] ?? []);
    $isMultiCell = $cellCount > 1;
    $cellGridColsClass = match (true) {
        $cellCount === 3 => 'grid-cols-3',
        $cellCount >= 2 => 'grid-cols-2',
        default => 'grid-cols-1',
    };
    $isCardAlert = collect($card['cells'] ?? [])->contains(
        static fn (array $c): bool => ((float) preg_replace('/[^0-9.]/', '', (string) ($c['value'] ?? '0'))) > 0
    );
@endphp

<div class="{{ $cardSpanClass }} flex flex-col overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all duration-150 hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md">
    {{-- Soft Sky-Blue Card Header --}}
    <a
        href="{{ route($card['route'], $card['route_params'] ?? []) }}"
        class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3.5 py-2.5 text-slate-800 transition-colors hover:bg-sky-100/80"
    >
        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white shadow-2xs ring-1 ring-sky-200/70">
            <span class="h-2.5 w-2.5 rounded-full {{ $isCardAlert ? 'bg-red-500' : 'bg-sky-500' }}"></span>
        </span>
        <span class="flex-1 text-center text-base sm:text-lg font-black leading-snug tracking-tight text-slate-950">
            {{ $card['title'] }}
        </span>
        @if (! $isMultiCell && ! empty($card['cells'][0]['label']))
            <span class="hidden sm:inline-flex shrink-0 items-center rounded-full border border-sky-200/90 bg-white px-2.5 py-0.5 text-xs font-extrabold text-slate-800">
                {{ $card['cells'][0]['label'] }}
            </span>
        @endif
    </a>

    {{-- Pure White Card Body --}}
    <div class="grid flex-1 {{ $cellGridColsClass }} {{ $isMultiCell ? 'divide-x-reverse divide-x divide-sky-100' : '' }} bg-white">
        @foreach ($card['cells'] as $cell)
            @php
                $isCellEditable = ! empty($cell['editable']) || ! empty($card['editable']);
                $cellMetricKey = $cell['metric_key'] ?? ($card['metric_key'] ?? null);
                $cellRawValue = $cell['raw_value'] ?? ($card['raw_value'] ?? $cell['value']);
                $cellNumericVal = (float) preg_replace('/[^0-9.]/', '', (string) ($cell['value'] ?? '0'));
                $valueColorClass = $cellNumericVal > 0 ? 'text-red-600' : 'text-slate-950';
                $numSizeClass = $isMultiCell && empty($card['four_cols'])
                    ? 'text-3xl sm:text-4xl'
                    : 'text-4xl sm:text-5xl';
            @endphp

            <div class="group flex flex-col justify-between bg-white transition-colors hover:bg-sky-50/40">
                @if ($isMultiCell)
                    <div class="flex min-h-[38px] items-center justify-center border-b border-sky-100 bg-sky-50/50 px-2 py-1.5 text-center">
                        <span class="text-sm sm:text-base font-black leading-snug text-slate-900 break-words">
                            {{ $cell['label'] }}
                        </span>
                    </div>
                @endif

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
                        class="relative flex flex-1 min-h-[92px] sm:min-h-[104px] w-full flex-col items-center justify-center gap-1 px-3 pt-3 {{ auth()->user()?->canManageDeviations() ? 'pb-7' : 'pb-4' }}"
                    >
                        <div x-show="!editing" class="flex flex-col items-center justify-center gap-1 w-full">
                            <button
                                type="button"
                                @click="if (canEdit) { editing = true; $nextTick(() => $refs.metricInput.focus()); }"
                                :class="canEdit ? 'cursor-pointer hover:opacity-80' : 'cursor-default'"
                                class="{{ $numSizeClass }} font-black tracking-tight tabular-nums break-words {{ $valueColorClass }}"
                                title="اضغط لتعديل القيمة مباشرة"
                            >
                                <span x-text="displayValue">{{ $cell['value'] }}</span>
                            </button>

                            @if (auth()->user()?->canManageDeviations())
                                <button
                                    type="button"
                                    @click="editing = true; $nextTick(() => $refs.metricInput.focus())"
                                    class="absolute bottom-1.5 end-1.5 inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-white/95 px-2 py-0.5 text-[11px] font-bold text-slate-500 shadow-2xs hover:border-sky-500 hover:bg-sky-600 hover:text-white transition cursor-pointer"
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
                                class="w-full rounded-xl border-2 border-sky-600 bg-white px-3 py-2 text-center text-xl font-black text-slate-900 focus:outline-none"
                            >
                            <button
                                type="submit"
                                :disabled="saving"
                                class="rounded-xl bg-slate-800 px-3 py-2 text-xs font-black text-white hover:bg-sky-700 transition cursor-pointer shrink-0"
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
                        class="flex flex-1 min-h-[84px] sm:min-h-[96px] w-full items-center justify-center px-2.5 py-4 text-center"
                    >
                        <span class="{{ $numSizeClass }} font-black tracking-tight tabular-nums {{ $valueColorClass }} group-hover:scale-105 transition-transform duration-150">
                            {{ $cell['value'] }}
                        </span>
                    </a>
                @endif
            </div>
        @endforeach
    </div>
</div>
