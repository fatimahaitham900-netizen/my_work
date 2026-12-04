@extends('layouts.app')

@section('title', 'المكتب التنفيذي')
@section('page_subtitle', 'نظرة شاملة ومحدثة على انحرافات المعدات، السائقين، والأوراق النظامية')

@section('content')
    @php
        $executiveCards = $summary['executive_cards'] ?? [];
        $transportViolationYearCards = $summary['transport_violation_year_cards'] ?? [];
        $financialSupport = $summary['financial_support_summary'] ?? null;

        $spanClasses = [
            'lg:col-span-2' => 'lg:col-span-2',
            'lg:col-span-3' => 'lg:col-span-2',
            'lg:col-span-4' => 'lg:col-span-2',
            'sm:col-span-2 lg:col-span-4' => 'sm:col-span-2 lg:col-span-4',
            'sm:col-span-2 lg:col-span-6' => 'sm:col-span-2 lg:col-span-4',
            'sm:col-span-2 lg:col-span-8' => 'sm:col-span-2 lg:col-span-4',
            'sm:col-span-2 lg:col-span-12' => 'sm:col-span-2 lg:col-span-10',
        ];

        $colorClasses = [
            'text-slate-950' => 'text-slate-950',
            'text-blue-600' => 'text-blue-600',
            'text-emerald-600' => 'text-emerald-600',
            'text-rose-600' => 'text-rose-600',
            'text-purple-700' => 'text-purple-700',
            'text-amber-600' => 'text-amber-600',
        ];
    @endphp

    <div class="space-y-4 sm:space-y-5">
        {{-- Executive Ruled Summary Boxes (Compact Top 3 Grouped Cards + Responsive 2-Col Mobile / 5-Col Desktop Grid) --}}
        <style>
            .executive-top-groups { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.75rem; width: 100%; }
            .executive-kpi-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; width: 100%; }
            .executive-kpi-card { min-width: 0; width: 100%; grid-column: span 1 / span 1; }
            .executive-kpi-card--mobile-full, .executive-kpi-card--four, .executive-kpi-card--wide, .executive-kpi-card--triple, .executive-kpi-card--quad, .executive-kpi-card--full { min-width: 0; width: 100%; grid-column: span 2 / span 2; }
            .executive-violations-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.85rem; width: 100%; }
            @media (min-width: 640px) {
                .executive-top-groups { gap: 0.85rem; }
                .executive-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
                .executive-kpi-card--mobile-full { grid-column: span 1 / span 1; }
                .executive-kpi-card--four, .executive-kpi-card--wide, .executive-kpi-card--triple, .executive-kpi-card--quad, .executive-kpi-card--full { grid-column: span 2 / span 2; }
                .executive-violations-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            }
            @media (min-width: 1024px) {
                .executive-top-groups { grid-template-columns: minmax(0, 2fr) minmax(0, 3fr); }
                .executive-kpi-grid { grid-template-columns: repeat(10, minmax(0, 1fr)); }
                .executive-kpi-card, .executive-kpi-card--mobile-full { grid-column: span 2 / span 2; }
                .executive-kpi-card--four { grid-column: span 4 / span 4; }
                .executive-kpi-card--wide { grid-column: span 5 / span 5; }
                .executive-kpi-card--triple { grid-column: span 6 / span 6; }
                .executive-kpi-card--quad { grid-column: span 8 / span 8; }
                .executive-kpi-card--full { grid-column: span 10 / span 10; }
                .executive-violations-grid { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
            }
        </style>
        @php
            $workforceFleetStrip = $summary['workforce_fleet_strip'] ?? [];
            $stripAccents = [
                ['bar' => 'bg-slate-900', 'bg' => 'bg-slate-50/90 hover:bg-white', 'header' => 'bg-slate-100/90 text-slate-950', 'border' => 'border-slate-900'],
                ['bar' => 'bg-blue-600', 'bg' => 'bg-blue-50/60 hover:bg-white', 'header' => 'bg-blue-50 text-blue-950', 'border' => 'border-blue-800'],
                ['bar' => 'bg-purple-600', 'bg' => 'bg-purple-50/60 hover:bg-white', 'header' => 'bg-purple-50 text-purple-950', 'border' => 'border-purple-800'],
                ['bar' => 'bg-rose-600', 'bg' => 'bg-rose-50/60 hover:bg-white', 'header' => 'bg-rose-50 text-rose-950', 'border' => 'border-rose-700'],
                ['bar' => 'bg-emerald-600', 'bg' => 'bg-emerald-50/60 hover:bg-white', 'header' => 'bg-emerald-50 text-emerald-950', 'border' => 'border-emerald-700'],
                ['bar' => 'bg-amber-500', 'bg' => 'bg-amber-50/60 hover:bg-white', 'header' => 'bg-amber-50 text-amber-950', 'border' => 'border-amber-600'],
            ];
            $regulatoryCombinedStrip = $summary['regulatory_combined_strip'] ?? [];
            $topGroupKeys = ['stopped_drivers_status', 'workshop_breakdowns_status'];
            $bottomRowKeys = [
                'equipment_department_investigations',
                'monthly_payment_certificate_delays',
                'project_targets_month_12',
                'equipment_department_plan',
                'projects_needing_diesel_funding',
            ];
            $topGroupedCards = array_values(array_filter(
                $executiveCards,
                static fn (array $c): bool => in_array($c['key'] ?? '', $topGroupKeys, true),
            ));
            $upperRemainingCards = array_values(array_filter(
                $executiveCards,
                static fn (array $c): bool => ! in_array($c['key'] ?? '', $topGroupKeys, true)
                    && ! in_array($c['key'] ?? '', $bottomRowKeys, true),
            ));
            $lowerRemainingCards = array_values(array_filter(
                $executiveCards,
                static fn (array $c): bool => in_array($c['key'] ?? '', $bottomRowKeys, true),
            ));
        @endphp

        {{-- First Executive Hero Strip: الموقف العام للمعدات والسائقين وموظفي الورش --}}
        @if (count($workforceFleetStrip) > 0)
            <section aria-label="الموقف العام للمعدات والسائقين وموظفي الورش">
                <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-slate-100/70 shadow-lg shadow-slate-900/10 ring-1 ring-emerald-500/25">
                    <div class="flex items-center justify-center gap-2.5 border-b-2 border-emerald-500 bg-gradient-to-l from-slate-950 via-indigo-950 to-slate-950 px-4 py-3 text-center text-white">
                        <span class="inline-block h-3 w-3 shrink-0 rounded-full bg-emerald-400 ring-4 ring-emerald-400/25"></span>
                        <h2 class="text-lg sm:text-2xl xl:text-[26px] font-black tracking-tight text-white">
                            الموقف العام للمعدات والسائقين وموظفي الورش
                        </h2>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 p-2.5 sm:grid-cols-3 sm:gap-3 sm:p-3 lg:grid-cols-6">
                        @foreach ($workforceFleetStrip as $idx => $box)
                            @php $accent = $stripAccents[$idx] ?? $stripAccents[0]; @endphp
                            <a
                                href="{{ route($box['route'], $box['params'] ?? []) }}"
                                class="group flex flex-col justify-between overflow-hidden rounded-xl border-2 {{ $accent['border'] }} {{ $accent['bg'] }} shadow-xs transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md"
                            >
                                <span class="block h-1.5 w-full {{ $accent['bar'] }}"></span>
                                <div class="flex min-h-[54px] sm:min-h-[66px] items-center justify-center border-b border-slate-300/80 {{ $accent['header'] }} px-2 py-2 text-center">
                                    <span class="text-sm sm:text-base xl:text-lg font-black leading-snug">
                                        {{ $box['label'] }}
                                    </span>
                                </div>
                                <div class="flex min-h-[68px] sm:min-h-[82px] items-center justify-center px-2 py-2.5 sm:py-3">
                                    <span class="text-3xl sm:text-5xl font-black tracking-tight tabular-nums {{ $box['color'] }} group-hover:scale-105 transition-transform duration-150">
                                        {{ $box['value'] }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Second Executive Showcase: موقف الأوراق النظامية للمعدات والسيارات --}}
        @if (count($regulatoryCombinedStrip) > 0)
            <section aria-label="موقف الأوراق النظامية للمعدات والسيارات">
                <div class="overflow-hidden rounded-2xl border-2 border-slate-950 bg-slate-100/75 shadow-lg shadow-slate-900/10 ring-1 ring-amber-500/25">
                    <div class="flex items-center justify-center gap-2.5 border-b-2 border-amber-400 bg-gradient-to-l from-slate-950 via-slate-900 to-indigo-950 px-4 py-3 text-center text-white">
                        <span class="inline-block h-3 w-3 shrink-0 rounded-full bg-amber-400 ring-4 ring-amber-400/25"></span>
                        <h2 class="text-lg sm:text-2xl xl:text-[26px] font-black tracking-tight text-white">
                            موقف الأوراق النظامية للمعدات والسيارات
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 p-2.5 sm:grid-cols-2 sm:gap-3 sm:p-3 lg:grid-cols-4">
                        @foreach ($regulatoryCombinedStrip as $docGroup)
                            <div class="flex flex-col overflow-hidden rounded-xl border-2 {{ $docGroup['border'] }} bg-white shadow-xs transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md">
                                <span class="block h-1.5 w-full {{ $docGroup['bar'] }}"></span>
                                <div class="flex min-h-[48px] items-center justify-center border-b-2 border-slate-900 {{ $docGroup['header'] }} px-3 py-2.5 text-center">
                                    <span class="text-base sm:text-lg xl:text-xl font-black tracking-tight">
                                        {{ $docGroup['title'] }}
                                    </span>
                                </div>

                                <div class="grid flex-1 grid-cols-2 divide-x-reverse divide-x-2 divide-slate-300">
                                    @foreach ($docGroup['sub_boxes'] as $subIdx => $sub)
                                        <a
                                            href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                                            class="group flex flex-col justify-between {{ $subIdx === 0 ? 'bg-white hover:bg-slate-50' : 'bg-sky-50/55 hover:bg-sky-100/60' }} transition-colors"
                                        >
                                            <div class="border-b border-slate-200 {{ $subIdx === 0 ? 'bg-slate-100/90 text-slate-950' : 'bg-sky-100/80 text-sky-950' }} px-2 py-2 text-center">
                                                <span class="text-sm sm:text-base xl:text-lg font-black">{{ $sub['label'] }}</span>
                                            </div>
                                            <div class="flex min-h-[66px] sm:min-h-[82px] items-center justify-center px-2 py-3">
                                                <span class="text-3xl sm:text-4xl xl:text-5xl font-black tracking-tight tabular-nums {{ $docGroup['color'] }} group-hover:scale-105 transition-transform">
                                                    {{ $sub['value'] }}
                                                </span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Compact Row: السائقين المتوقفين جوار الأعطال بالورش (تصميم تنفيذي ملفت للانتباه) --}}
        @if (count($topGroupedCards) > 0)
            @php
                $topGroupVisualThemes = [
                    'stopped_drivers_status' => [
                        'outer_ring' => 'ring-purple-500/25',
                        'header_bg' => 'border-b-2 border-purple-400 bg-gradient-to-l from-slate-950 via-purple-950 to-slate-950',
                        'dot' => 'bg-purple-400 ring-purple-400/25',
                        'grid' => 'grid-cols-2',
                        'cells' => [
                            ['bar' => 'bg-purple-600', 'border' => 'border-purple-700', 'header' => 'bg-purple-50 text-purple-950', 'bg' => 'bg-purple-50/55 hover:bg-white'],
                            ['bar' => 'bg-amber-500', 'border' => 'border-amber-600', 'header' => 'bg-amber-50 text-amber-950', 'bg' => 'bg-amber-50/55 hover:bg-white'],
                        ],
                    ],
                    'workshop_breakdowns_status' => [
                        'outer_ring' => 'ring-rose-500/25',
                        'header_bg' => 'border-b-2 border-rose-500 bg-gradient-to-l from-slate-950 via-rose-950 to-slate-950',
                        'dot' => 'bg-rose-400 ring-rose-400/25',
                        'grid' => 'grid-cols-1 sm:grid-cols-3',
                        'cells' => [
                            ['bar' => 'bg-rose-600', 'border' => 'border-rose-700', 'header' => 'bg-rose-50 text-rose-950', 'bg' => 'bg-rose-50/55 hover:bg-white'],
                            ['bar' => 'bg-blue-600', 'border' => 'border-blue-700', 'header' => 'bg-blue-50 text-blue-950', 'bg' => 'bg-blue-50/55 hover:bg-white'],
                            ['bar' => 'bg-purple-600', 'border' => 'border-purple-700', 'header' => 'bg-purple-50 text-purple-950', 'bg' => 'bg-purple-50/55 hover:bg-white'],
                        ],
                    ],
                ];
            @endphp
            <section aria-label="ملخص السائقين المتوقفين والأعطال بالورش">
                <div class="executive-top-groups">
                    @foreach ($topGroupedCards as $card)
                        @php
                            $theme = $topGroupVisualThemes[$card['key']] ?? $topGroupVisualThemes['workshop_breakdowns_status'];
                        @endphp
                        <div class="min-w-0 w-full flex flex-col overflow-hidden rounded-2xl border-2 border-slate-950 bg-slate-100/75 shadow-lg shadow-slate-900/10 ring-1 {{ $theme['outer_ring'] }}">
                            <a
                                href="{{ route($card['route'], $card['route_params'] ?? []) }}"
                                class="flex min-h-[52px] sm:min-h-[58px] items-center justify-center gap-2.5 {{ $theme['header_bg'] }} px-3 py-2.5 text-center text-white transition-opacity hover:opacity-95"
                            >
                                <span class="inline-block h-3 w-3 shrink-0 rounded-full ring-4 {{ $theme['dot'] }}"></span>
                                <span class="text-lg sm:text-xl xl:text-2xl font-black leading-snug tracking-tight">{{ $card['title'] }}</span>
                            </a>

                            <div class="grid flex-1 {{ $theme['grid'] }} gap-2.5 p-2.5 sm:gap-3 sm:p-3">
                                @foreach ($card['cells'] as $cellIdx => $cell)
                                    @php
                                        $cellTheme = $theme['cells'][$cellIdx] ?? $theme['cells'][0];
                                    @endphp
                                    <a
                                        href="{{ route($cell['route'] ?? $card['route'], $cell['params'] ?? []) }}"
                                        class="group flex flex-col justify-between overflow-hidden rounded-xl border-2 {{ $cellTheme['border'] }} {{ $cellTheme['bg'] }} shadow-xs transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md"
                                    >
                                        <span class="block h-1.5 w-full {{ $cellTheme['bar'] }}"></span>
                                        <div class="flex min-h-[48px] sm:min-h-[56px] items-center justify-center border-b border-slate-300/80 {{ $cellTheme['header'] }} px-2 py-2 text-center">
                                            <span class="text-sm sm:text-base xl:text-lg font-black leading-snug break-words">
                                                {{ $cell['label'] }}
                                            </span>
                                        </div>
                                        <div class="flex min-h-[68px] sm:min-h-[84px] items-center justify-center px-2 py-2.5 sm:py-3">
                                            <span class="text-3xl sm:text-4xl xl:text-5xl font-black tracking-tight tabular-nums {{ $colorClasses[$cell['color']] ?? 'text-black' }} group-hover:scale-105 transition-transform duration-150">
                                                {{ $cell['value'] }}
                                            </span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-label="ملخص إجمالي الأعداد لجميع المحاور">
            <div class="executive-kpi-grid">
                @foreach ($upperRemainingCards as $card)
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
                    @endphp
                    <div class="{{ $cardSpanClass }} group flex flex-col overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-lg">
                        {{-- Dark Navy Header Bar --}}
                        <a
                            href="{{ route($card['route'], $card['route_params'] ?? []) }}"
                            class="flex min-h-[52px] sm:min-h-[68px] items-center justify-center bg-slate-900 px-2.5 sm:px-3.5 py-2.5 sm:py-3 text-center text-sm sm:text-lg xl:text-[21px] font-black leading-snug tracking-tight text-white group-hover:bg-black transition-colors"
                        >
                            <span>{{ $card['title'] }}</span>
                        </a>

                        {{-- Ruled Metrics Table --}}
                        <table class="w-full flex-1 table-fixed border-collapse">
                            <thead>
                                <tr class="border-b-2 border-black bg-slate-100/80">
                                    @foreach ($card['cells'] as $cell)
                                        <th scope="col" class="border-e-2 border-black last:border-e-0 {{ ! empty($card['compact_two']) ? 'px-2 py-2.5 text-xs sm:text-base xl:text-[17px]' : 'px-2.5 py-2.5 text-sm sm:text-base xl:text-lg' }} text-center font-black leading-snug text-black break-words">
                                            {{ $cell['label'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach ($card['cells'] as $cell)
                                        @php
                                            $isCellEditable = ! empty($cell['editable']) || ! empty($card['editable']);
                                            $cellMetricKey = $cell['metric_key'] ?? ($card['metric_key'] ?? null);
                                            $cellRawValue = $cell['raw_value'] ?? ($card['raw_value'] ?? $cell['value']);
                                        @endphp
                                        <td class="border-e-2 border-black last:border-e-0 p-0 text-center {{ ! empty($cell['tinted']) ? 'bg-sky-50/60' : 'bg-white' }}">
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
                                                    class="relative flex h-full min-h-[72px] sm:min-h-[96px] w-full items-center justify-center px-2 sm:px-3 py-3 sm:py-4"
                                                >
                                                    <div x-show="!editing" class="flex items-center justify-center gap-2 w-full">
                                                        <button
                                                            type="button"
                                                            @click="if (canEdit) { editing = true; $nextTick(() => $refs.metricInput.focus()); }"
                                                            :class="canEdit ? 'cursor-pointer hover:opacity-80' : 'cursor-default'"
                                                            class="text-2xl sm:text-5xl font-black tracking-tight tabular-nums break-words {{ $colorClasses[$cell['color']] ?? 'text-black' }}"
                                                            title="اضغط لتعديل القيمة مباشرة"
                                                        >
                                                            <span x-text="displayValue">{{ $cell['value'] }}</span>
                                                        </button>

                                                        @if (auth()->user()?->canManageDeviations())
                                                            <button
                                                                type="button"
                                                                @click="editing = true; $nextTick(() => $refs.metricInput.focus())"
                                                                class="absolute top-2 end-2 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-bold text-slate-600 hover:border-slate-900 hover:bg-slate-900 hover:text-white transition cursor-pointer"
                                                                title="تعديل الرقم من المربع"
                                                            >
                                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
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
                                                    class="flex h-full min-h-[72px] sm:min-h-[96px] w-full items-center justify-center {{ ! empty($card['compact_two']) ? 'px-1.5 sm:px-2 py-2.5 sm:py-3 text-2xl sm:text-4xl' : (! empty($card['wide']) ? 'px-2 sm:px-3 py-3 sm:py-4 text-2xl sm:text-4xl xl:text-[42px]' : 'px-2 sm:px-3 py-3 sm:py-4 text-3xl sm:text-5xl') }} font-black tracking-tight tabular-nums {{ $colorClasses[$cell['color']] ?? 'text-black' }} hover:bg-slate-50/90 transition-colors"
                                                >
                                                    {{ $cell['value'] }}
                                                </a>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Unified Per-Year Transport Violations Card (مخالفات وزارة النقل مجمّعة حسب السنة) --}}
        @if (count($transportViolationYearCards) > 0)
            <section aria-label="مخالفات وزارة النقل حسب السنة">
                <div class="overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm transition-all hover:shadow-lg">
                    <a
                        href="{{ route('transport-violations.index') }}"
                        class="flex min-h-[52px] items-center justify-center bg-slate-900 px-4 py-2.5 text-center text-lg sm:text-xl font-black tracking-tight text-white hover:bg-black transition-colors"
                    >
                        <span>مخالفات وزارة النقل</span>
                    </a>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] table-fixed border-collapse text-center">
                            <thead>
                                <tr class="border-b-2 border-black bg-slate-200/80">
                                    @foreach ($transportViolationYearCards as $yearCard)
                                        <th
                                            scope="colgroup"
                                            colspan="2"
                                            class="{{ ! $loop->last ? 'border-e-2 border-black' : '' }} {{ ! empty($yearCard['is_total']) ? 'bg-amber-200/80 text-slate-950' : '' }} px-2 py-2 text-center text-sm sm:text-base font-black text-slate-950"
                                        >
                                            <a
                                                href="{{ route($yearCard['route'], $yearCard['route_params'] ?? []) }}"
                                                class="hover:underline"
                                            >
                                                {{ ($yearCard['year'] ?? '') !== '' ? $yearCard['year'] : 'الإجمالي' }}
                                            </a>
                                        </th>
                                    @endforeach
                                </tr>
                                <tr class="border-b-2 border-black bg-slate-100/80">
                                    @foreach ($transportViolationYearCards as $yearCard)
                                        @foreach ($yearCard['cells'] as $cell)
                                            <th
                                                scope="col"
                                                class="{{ $loop->first ? 'border-e border-slate-400' : (! $loop->parent->last ? 'border-e-2 border-black' : '') }} {{ ! empty($yearCard['is_total']) ? 'bg-amber-100/70' : '' }} px-1.5 py-2.5 text-center text-xs sm:text-sm xl:text-base font-black leading-tight text-black"
                                            >
                                                {{ $cell['label'] }}
                                            </th>
                                        @endforeach
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach ($transportViolationYearCards as $yearCard)
                                        @foreach ($yearCard['cells'] as $cell)
                                            <td class="{{ $loop->first ? 'border-e border-slate-400 '.(! empty($yearCard['is_total']) ? 'bg-amber-50/60' : 'bg-white') : ((! $loop->parent->last ? 'border-e-2 border-black ' : '').(! empty($yearCard['is_total']) ? 'bg-amber-50/90' : 'bg-sky-50/50')) }} p-0 text-center">
                                                <a
                                                    href="{{ route($cell['route'] ?? $yearCard['route'], $cell['params'] ?? []) }}"
                                                    class="flex h-full min-h-[76px] w-full items-center justify-center px-1.5 py-3 text-xl sm:text-2xl font-black tracking-tight tabular-nums {{ $colorClasses[$cell['color']] ?? 'text-black' }} hover:bg-slate-50/90 transition-colors"
                                                >
                                                    {{ $cell['value'] }}
                                                </a>
                                            </td>
                                        @endforeach
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        {{-- Bottom Row of Editable Executive Cards (تحقيقات إدارة المعدات والمستخلصات والمستهدفات والخطة وتمويل الديزل) --}}
        @if (count($lowerRemainingCards) > 0)
            <section aria-label="تحقيقات إدارة المعدات والمستخلصات والمستهدفات">
                <div class="executive-kpi-grid">
                    @foreach ($lowerRemainingCards as $card)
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
                        @endphp
                        <div class="{{ $cardSpanClass }} group flex flex-col overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-lg">
                            <a
                                href="{{ route($card['route'], $card['route_params'] ?? []) }}"
                                class="flex min-h-[52px] sm:min-h-[68px] items-center justify-center bg-slate-900 px-2.5 sm:px-3.5 py-2.5 sm:py-3 text-center text-sm sm:text-lg xl:text-[21px] font-black leading-snug tracking-tight text-white group-hover:bg-black transition-colors"
                            >
                                <span>{{ $card['title'] }}</span>
                            </a>

                            <table class="w-full flex-1 table-fixed border-collapse">
                                <thead>
                                    <tr class="border-b-2 border-black bg-slate-100/80">
                                        @foreach ($card['cells'] as $cell)
                                            <th scope="col" class="border-e-2 border-black last:border-e-0 px-2.5 py-2.5 text-sm sm:text-base xl:text-lg text-center font-black leading-snug text-black break-words">
                                                {{ $cell['label'] }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        @foreach ($card['cells'] as $cell)
                                            @php
                                                $isCellEditable = ! empty($cell['editable']) || ! empty($card['editable']);
                                                $cellMetricKey = $cell['metric_key'] ?? ($card['metric_key'] ?? null);
                                                $cellRawValue = $cell['raw_value'] ?? ($card['raw_value'] ?? $cell['value']);
                                            @endphp
                                            <td class="border-e-2 border-black last:border-e-0 p-0 text-center {{ ! empty($cell['tinted']) ? 'bg-sky-50/60' : 'bg-white' }}">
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
                                                        class="relative flex h-full min-h-[72px] sm:min-h-[96px] w-full items-center justify-center px-2 sm:px-3 py-3 sm:py-4"
                                                    >
                                                        <div x-show="!editing" class="flex items-center justify-center gap-2 w-full">
                                                            <button
                                                                type="button"
                                                                @click="if (canEdit) { editing = true; $nextTick(() => $refs.metricInput.focus()); }"
                                                                :class="canEdit ? 'cursor-pointer hover:opacity-80' : 'cursor-default'"
                                                                class="text-2xl sm:text-5xl font-black tracking-tight tabular-nums break-words {{ $colorClasses[$cell['color']] ?? 'text-black' }}"
                                                                title="اضغط لتعديل القيمة مباشرة"
                                                            >
                                                                <span x-text="displayValue">{{ $cell['value'] }}</span>
                                                            </button>

                                                            @if (auth()->user()?->canManageDeviations())
                                                                <button
                                                                    type="button"
                                                                    @click="editing = true; $nextTick(() => $refs.metricInput.focus())"
                                                                    class="absolute top-2 end-2 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-bold text-slate-600 hover:border-slate-900 hover:bg-slate-900 hover:text-white transition cursor-pointer"
                                                                    title="تعديل الرقم من المربع"
                                                                >
                                                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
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
                                                        class="flex h-full min-h-[72px] sm:min-h-[96px] w-full items-center justify-center px-2 sm:px-3 py-3 sm:py-4 text-3xl sm:text-5xl font-black tracking-tight tabular-nums {{ $colorClasses[$cell['color']] ?? 'text-black' }} hover:bg-slate-50/90 transition-colors"
                                                    >
                                                        {{ $cell['value'] }}
                                                    </a>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Executive Financial Support Summary Table (موقف الدعم المالي للمعدات 2026) --}}
        @if ($financialSupport && count($financialSupport['rows'] ?? []) > 0)
            @php
                $canEditCustody = (bool) auth()->user()?->canManageDeviations();
                $financialRowsState = collect($financialSupport['rows'])->map(static fn (array $r): array => [
                    'id' => (int) $r['id'],
                    'repair_support_amount' => (float) $r['repair_support_amount'],
                    'custody_amount' => (float) $r['custody_amount'],
                    'total_equipment_count' => (int) $r['total_equipment_count'],
                    'repaired_count' => (int) $r['repaired_count'],
                    'draft' => (string) round((float) $r['custody_amount']),
                    'draft_total_eq' => (string) ((int) $r['total_equipment_count']),
                    'draft_repaired' => (string) ((int) $r['repaired_count']),
                    'editing' => false,
                    'editing_field' => null,
                    'saving' => false,
                    'update_url' => route('financial-support.months.custody.update', $r['id']),
                ])->values()->all();
            @endphp
            <section
                aria-label="موقف الدعم المالي للمعدات 2026"
                x-data="{
                    canEdit: @js($canEditCustody),
                    rows: @js($financialRowsState),
                    parseAmount(val) {
                        const cleaned = String(val ?? '').replace(/,/g, '').trim();
                        const num = parseFloat(cleaned);
                        return Number.isFinite(num) && num >= 0 ? num : 0;
                    },
                    parseIntVal(val) {
                        const cleaned = String(val ?? '').replace(/,/g, '').trim();
                        const num = parseInt(cleaned, 10);
                        return Number.isFinite(num) && num >= 0 ? num : 0;
                    },
                    effectiveCustody(index) {
                        const row = this.rows[index];
                        if (!row) return 0;
                        return row.editing_field === 'custody' ? this.parseAmount(row.draft) : Number(row.custody_amount || 0);
                    },
                    effectiveTotalEq(index) {
                        const row = this.rows[index];
                        if (!row) return 0;
                        return row.editing_field === 'total_eq' ? this.parseIntVal(row.draft_total_eq) : Number(row.total_equipment_count || 0);
                    },
                    effectiveRepaired(index) {
                        const row = this.rows[index];
                        if (!row) return 0;
                        return row.editing_field === 'repaired' ? this.parseIntVal(row.draft_repaired) : Number(row.repaired_count || 0);
                    },
                    rowRemaining(index) {
                        return Math.max(0, this.effectiveTotalEq(index) - this.effectiveRepaired(index));
                    },
                    rowTotal(index) {
                        const row = this.rows[index];
                        if (!row) return 0;
                        return Number(row.repair_support_amount || 0) + this.effectiveCustody(index);
                    },
                    totalCustody() {
                        return this.rows.reduce((sum, _, idx) => sum + this.effectiveCustody(idx), 0);
                    },
                    totalGrandAmount() {
                        return this.rows.reduce((sum, _, idx) => sum + this.rowTotal(idx), 0);
                    },
                    totalEquipmentSum() {
                        return this.rows.reduce((sum, _, idx) => sum + this.effectiveTotalEq(idx), 0);
                    },
                    totalRepairedSum() {
                        return this.rows.reduce((sum, _, idx) => sum + this.effectiveRepaired(idx), 0);
                    },
                    totalRemainingSum() {
                        return this.rows.reduce((sum, _, idx) => sum + this.rowRemaining(idx), 0);
                    },
                    formatNumber(val) {
                        return Math.round(Number(val) || 0).toLocaleString('en-US');
                    },
                    startEdit(index, field = 'custody') {
                        if (!this.canEdit) return;
                        this.rows.forEach((r, i) => {
                            if (i !== index || r.editing_field !== field) {
                                r.editing = false;
                                r.editing_field = null;
                                r.draft = String(Math.round(Number(r.custody_amount || 0)));
                                r.draft_total_eq = String(Number(r.total_equipment_count || 0));
                                r.draft_repaired = String(Number(r.repaired_count || 0));
                            }
                        });
                        const row = this.rows[index];
                        row.editing = true;
                        row.editing_field = field;
                        this.$nextTick(() => {
                            const input = this.$el.querySelector(`[data-${field}-input='${index}']`);
                            if (input) {
                                input.focus();
                                input.select();
                            }
                        });
                    },
                    cancelEdit(index) {
                        const row = this.rows[index];
                        if (!row) return;
                        row.draft = String(Math.round(Number(row.custody_amount || 0)));
                        row.draft_total_eq = String(Number(row.total_equipment_count || 0));
                        row.draft_repaired = String(Number(row.repaired_count || 0));
                        row.editing = false;
                        row.editing_field = null;
                    },
                    async saveField(index, field = 'custody') {
                        const row = this.rows[index];
                        if (!row || row.saving) return;
                        const body = {};
                        if (field === 'custody') {
                            body.custody_amount = this.parseAmount(row.draft);
                        } else if (field === 'total_eq') {
                            body.total_equipment_count = this.parseIntVal(row.draft_total_eq);
                        } else if (field === 'repaired') {
                            body.repaired_count = this.parseIntVal(row.draft_repaired);
                        }
                        row.saving = true;
                        try {
                            const response = await fetch(row.update_url, {
                                method: 'PATCH',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                },
                                body: JSON.stringify(body),
                            });
                            if (response.ok) {
                                const payload = await response.json();
                                row.custody_amount = Number(payload.data?.custody_amount ?? row.custody_amount);
                                row.total_equipment_count = Number(payload.data?.total_equipment_count ?? row.total_equipment_count);
                                row.repaired_count = Number(payload.data?.repaired_count ?? row.repaired_count);
                                row.draft = String(Math.round(row.custody_amount));
                                row.draft_total_eq = String(row.total_equipment_count);
                                row.draft_repaired = String(row.repaired_count);
                                row.editing = false;
                                row.editing_field = null;
                                if (window.Alpine && Alpine.store('toast')) {
                                    Alpine.store('toast').push(payload.message || 'تم الحفظ بنجاح');
                                }
                            } else if (window.Alpine && Alpine.store('toast')) {
                                Alpine.store('toast').push('تعذر الحفظ، يرجى التأكد من صحة الرقم', 'error');
                            }
                        } catch (e) {
                            if (window.Alpine && Alpine.store('toast')) {
                                Alpine.store('toast').push('حدث خطأ في الاتصال أثناء الحفظ', 'error');
                            }
                        } finally {
                            row.saving = false;
                        }
                    }
                }"
            >
                <div class="overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm">
                    <a
                        href="{{ route('financial-support.index') }}"
                        class="block bg-slate-900 px-6 py-4 text-center text-2xl sm:text-3xl font-black tracking-tight text-white hover:bg-black transition-colors"
                    >
                        {{ $financialSupport['title'] }}
                    </a>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-center">
                            <thead>
                                <tr class="border-b-2 border-black bg-sky-100/70">
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-black">الشهر</th>
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-black">دعم إصلاحات معدات</th>
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-black">عهد</th>
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-black">الإجمالي</th>
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-amber-800">لم يتم التحويل</th>
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-black">إجمالي المعدات</th>
                                    <th scope="col" class="border-e-2 border-black px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-black">تم الإصلاح</th>
                                    <th scope="col" class="px-2.5 py-3.5 text-base sm:text-lg xl:text-xl font-black text-rose-600">متبقي تحت الإصلاح</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white">
                                @foreach ($financialSupport['rows'] as $rowIndex => $row)
                                    <tr class="border-b-2 border-black even:bg-slate-50/70 hover:bg-sky-50/60 transition-colors">
                                        <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3.5">
                                            <a
                                                href="{{ route('financial-support.index', ['month' => $row['month']]) }}"
                                                class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3.5 py-1.5 text-base sm:text-xl font-black text-white hover:bg-emerald-700 transition-colors"
                                            >
                                                {{ $row['title'] }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-blue-600 tabular-nums">
                                            {{ number_format((float) $row['repair_support_amount'], 0) }}
                                        </td>
                                        <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-slate-950 tabular-nums">
                                            @if ($canEditCustody)
                                                <div x-show="rows[{{ $rowIndex }}].editing_field !== 'custody'" class="inline-flex items-center justify-center gap-2">
                                                    <button
                                                        type="button"
                                                        @click="startEdit({{ $rowIndex }}, 'custody')"
                                                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 hover:bg-slate-200/70 transition cursor-pointer"
                                                        title="اضغط لتعديل مبلغ العهد"
                                                    >
                                                        <span x-text="formatNumber(rows[{{ $rowIndex }}].custody_amount)">{{ number_format((float) $row['custody_amount'], 0) }}</span>
                                                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                                        </svg>
                                                    </button>
                                                </div>

                                                <form
                                                    x-show="rows[{{ $rowIndex }}].editing_field === 'custody'"
                                                    x-cloak
                                                    @submit.prevent="saveField({{ $rowIndex }}, 'custody')"
                                                    class="inline-flex items-center justify-center gap-1.5"
                                                >
                                                    <input
                                                        type="number"
                                                        step="any"
                                                        min="0"
                                                        data-custody-input="{{ $rowIndex }}"
                                                        x-model="rows[{{ $rowIndex }}].draft"
                                                        @keydown.escape.prevent="cancelEdit({{ $rowIndex }})"
                                                        class="w-32 rounded-xl border-2 border-slate-900 bg-white px-2.5 py-1 text-center text-lg font-black text-slate-950 focus:outline-none tabular-nums"
                                                    >
                                                    <button
                                                        type="submit"
                                                        :disabled="rows[{{ $rowIndex }}].saving"
                                                        class="rounded-xl bg-slate-900 px-2.5 py-1.5 text-xs font-black text-white hover:bg-emerald-700 transition cursor-pointer disabled:opacity-50"
                                                    >
                                                        حفظ
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="cancelEdit({{ $rowIndex }})"
                                                        class="rounded-xl border border-slate-300 bg-white px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                                    >
                                                        إلغاء
                                                    </button>
                                                </form>
                                            @else
                                                {{ number_format((float) $row['custody_amount'], 0) }}
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap border-e-2 border-black bg-sky-50/60 px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-emerald-600 tabular-nums">
                                            <span x-text="formatNumber(rowTotal({{ $rowIndex }}))">{{ number_format((float) $row['total_amount'], 0) }}</span>
                                        </td>
                                        <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-amber-600 tabular-nums">
                                            @if ($row['not_transferred_amount'] !== null && (float) $row['not_transferred_amount'] > 0)
                                                <a
                                                    href="{{ route('financial-support.index', ['month' => $row['month'], 'transfer_stage' => 'لم يتم التحويل']) }}"
                                                    title="عرض البنود التي لم يتم تحويلها في {{ $row['title'] }}"
                                                    class="inline-flex items-center justify-center rounded-xl bg-amber-50 px-3 py-1 text-lg sm:text-xl xl:text-2xl font-black text-amber-700 ring-2 ring-inset ring-amber-600/35 hover:bg-amber-600 hover:text-white transition-all tabular-nums shadow-2xs"
                                                >
                                                    {{ number_format((float) $row['not_transferred_amount'], 0) }}
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-slate-950 tabular-nums">
                                            @if ($canEditCustody)
                                                <div x-show="rows[{{ $rowIndex }}].editing_field !== 'total_eq'" class="inline-flex items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="startEdit({{ $rowIndex }}, 'total_eq')"
                                                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 hover:bg-slate-200/70 transition cursor-pointer"
                                                        title="اضغط لتعديل إجمالي المعدات يدوياً"
                                                    >
                                                        <span x-text="formatNumber(rows[{{ $rowIndex }}].total_equipment_count)">{{ number_format((int) $row['total_equipment_count']) }}</span>
                                                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                                        </svg>
                                                    </button>
                                                </div>

                                                <form
                                                    x-show="rows[{{ $rowIndex }}].editing_field === 'total_eq'"
                                                    x-cloak
                                                    @submit.prevent="saveField({{ $rowIndex }}, 'total_eq')"
                                                    class="inline-flex items-center justify-center gap-1.5"
                                                >
                                                    <input
                                                        type="number"
                                                        step="1"
                                                        min="0"
                                                        data-total_eq-input="{{ $rowIndex }}"
                                                        x-model="rows[{{ $rowIndex }}].draft_total_eq"
                                                        @keydown.escape.prevent="cancelEdit({{ $rowIndex }})"
                                                        class="w-20 rounded-xl border-2 border-slate-900 bg-white px-2 py-1 text-center text-lg font-black text-slate-950 focus:outline-none tabular-nums"
                                                    >
                                                    <button
                                                        type="submit"
                                                        :disabled="rows[{{ $rowIndex }}].saving"
                                                        class="rounded-xl bg-slate-900 px-2 py-1.5 text-xs font-black text-white hover:bg-emerald-700 transition cursor-pointer disabled:opacity-50"
                                                    >
                                                        حفظ
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="cancelEdit({{ $rowIndex }})"
                                                        class="rounded-xl border border-slate-300 bg-white px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                                    >
                                                        إلغاء
                                                    </button>
                                                </form>
                                            @else
                                                {{ number_format((int) $row['total_equipment_count']) }}
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-emerald-600 tabular-nums">
                                            @if ($canEditCustody)
                                                <div x-show="rows[{{ $rowIndex }}].editing_field !== 'repaired'" class="inline-flex items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="startEdit({{ $rowIndex }}, 'repaired')"
                                                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 hover:bg-emerald-100/70 transition cursor-pointer"
                                                        title="اضغط لتعديل عدد المعدات التي تم إصلاحها يدوياً"
                                                    >
                                                        <span x-text="formatNumber(rows[{{ $rowIndex }}].repaired_count)">{{ number_format((int) $row['repaired_count']) }}</span>
                                                        <svg class="h-4 w-4 text-emerald-500/70" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                                                        </svg>
                                                    </button>
                                                </div>

                                                <form
                                                    x-show="rows[{{ $rowIndex }}].editing_field === 'repaired'"
                                                    x-cloak
                                                    @submit.prevent="saveField({{ $rowIndex }}, 'repaired')"
                                                    class="inline-flex items-center justify-center gap-1.5"
                                                >
                                                    <input
                                                        type="number"
                                                        step="1"
                                                        min="0"
                                                        data-repaired-input="{{ $rowIndex }}"
                                                        x-model="rows[{{ $rowIndex }}].draft_repaired"
                                                        @keydown.escape.prevent="cancelEdit({{ $rowIndex }})"
                                                        class="w-20 rounded-xl border-2 border-emerald-700 bg-white px-2 py-1 text-center text-lg font-black text-emerald-900 focus:outline-none tabular-nums"
                                                    >
                                                    <button
                                                        type="submit"
                                                        :disabled="rows[{{ $rowIndex }}].saving"
                                                        class="rounded-xl bg-slate-900 px-2 py-1.5 text-xs font-black text-white hover:bg-emerald-700 transition cursor-pointer disabled:opacity-50"
                                                    >
                                                        حفظ
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="cancelEdit({{ $rowIndex }})"
                                                        class="rounded-xl border border-slate-300 bg-white px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                                    >
                                                        إلغاء
                                                    </button>
                                                </form>
                                            @else
                                                {{ number_format((int) $row['repaired_count']) }}
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3">
                                            <a
                                                x-show="rowRemaining({{ $rowIndex }}) > 0"
                                                href="{{ route('financial-support.index', ['month' => $row['month'], 'repair_status' => 'لم يتم الاصلاح']) }}"
                                                title="متبقي تحت الإصلاح (محسوب تلقائياً: إجمالي المعدات - تم الإصلاح)"
                                                class="inline-flex min-w-11 items-center justify-center rounded-xl bg-rose-50 px-3 py-1 text-lg sm:text-xl xl:text-2xl font-black text-rose-600 ring-2 ring-inset ring-rose-600/35 hover:bg-rose-600 hover:text-white transition-all tabular-nums shadow-2xs"
                                            >
                                                <span x-text="formatNumber(rowRemaining({{ $rowIndex }}))">{{ number_format((int) $row['under_repair_count']) }}</span>
                                            </a>
                                            <span
                                                x-show="rowRemaining({{ $rowIndex }}) === 0"
                                                x-cloak
                                                class="text-lg font-black text-slate-400"
                                            >—</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-sky-100/90 border-t-2 border-black">
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl font-black text-black">
                                        الإجمالي
                                    </td>
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-blue-700 tabular-nums">
                                        {{ number_format((float) $financialSupport['totals']['repair_support_amount'], 0) }}
                                    </td>
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-black tabular-nums">
                                        <span x-text="formatNumber(totalCustody())">{{ number_format((float) $financialSupport['totals']['custody_amount'], 0) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-emerald-700 tabular-nums">
                                        <span x-text="formatNumber(totalGrandAmount())">{{ number_format((float) $financialSupport['totals']['total_amount'], 0) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-amber-700 tabular-nums">
                                        @if ((float) $financialSupport['totals']['not_transferred_amount'] > 0)
                                            <a
                                                href="{{ route('financial-support.index', ['month' => 'all', 'transfer_stage' => 'لم يتم التحويل']) }}"
                                                title="عرض جميع البنود التي لم يتم تحويلها"
                                                class="inline-flex items-center justify-center rounded-xl bg-amber-600 px-3 py-1 text-lg sm:text-xl xl:text-2xl font-black text-white hover:bg-amber-700 transition-colors tabular-nums"
                                            >
                                                {{ number_format((float) $financialSupport['totals']['not_transferred_amount'], 0) }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-black tabular-nums">
                                        <span x-text="formatNumber(totalEquipmentSum())">{{ number_format((int) $financialSupport['totals']['total_equipment_count']) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap border-e-2 border-black px-2.5 py-3 text-lg sm:text-xl xl:text-2xl font-black text-emerald-700 tabular-nums">
                                        <span x-text="formatNumber(totalRepairedSum())">{{ number_format((int) $financialSupport['totals']['repaired_count']) }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-2.5 py-3">
                                        <a
                                            href="{{ route('financial-support.index', ['month' => 'all', 'repair_status' => 'لم يتم الاصلاح']) }}"
                                            title="عرض جميع المعدات المتبقية تحت الإصلاح"
                                            class="inline-flex min-w-11 items-center justify-center rounded-xl bg-rose-600 px-3 py-1 text-lg sm:text-xl xl:text-2xl font-black text-white hover:bg-rose-700 transition-colors tabular-nums"
                                        >
                                            <span x-text="formatNumber(totalRemainingSum())">{{ number_format((int) $financialSupport['totals']['under_repair_count']) }}</span>
                                        </a>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
