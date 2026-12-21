@extends('layouts.app')

@section('title', 'المكتب التنفيذي')
@section('page_subtitle', 'نظرة شاملة ومحدثة على انحرافات المعدات، السائقين، والأوراق النظامية')

@section('content')
    @php
        $executiveCards = $summary['executive_cards'] ?? [];
        $brokenEquipmentTypes = $summary['broken_equipment_types'] ?? ['total' => 0, 'types_count' => 0, 'items' => []];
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
            'text-slate-950' => 'text-slate-900',
            'text-blue-600' => 'text-slate-900',
            'text-emerald-600' => 'text-slate-900',
            'text-rose-600' => 'text-red-600',
            'text-purple-700' => 'text-slate-900',
            'text-amber-600' => 'text-slate-900',
        ];
    @endphp

    <div class="space-y-4 sm:space-y-5">
        {{-- Executive Ruled Summary Boxes (Compact Top 3 Grouped Cards + Responsive 2-Col Mobile / 5-Col Desktop Grid) --}}
        <style>
            .workforce-fleet-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; width: 100%; }
            .executive-top-groups { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.75rem; width: 100%; }
            .executive-kpi-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; width: 100%; }
            .executive-kpi-card { min-width: 0; width: 100%; grid-column: span 1 / span 1; }
            .executive-kpi-card--mobile-full, .executive-kpi-card--four, .executive-kpi-card--wide, .executive-kpi-card--triple, .executive-kpi-card--quad, .executive-kpi-card--full { min-width: 0; width: 100%; grid-column: span 2 / span 2; }
            .executive-violations-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 0.85rem; width: 100%; }
            @media (min-width: 640px) {
                .workforce-fleet-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; }
                .executive-top-groups { gap: 0.85rem; }
                .executive-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem; }
                .executive-kpi-card--mobile-full { grid-column: span 1 / span 1; }
                .executive-kpi-card--four, .executive-kpi-card--wide, .executive-kpi-card--triple, .executive-kpi-card--quad, .executive-kpi-card--full { grid-column: span 2 / span 2; }
                .executive-violations-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            }
            @media (min-width: 1024px) {
                .workforce-fleet-grid { grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 0.7rem; }
                .executive-top-groups { grid-template-columns: minmax(0, 2fr) minmax(0, 2fr) minmax(0, 3fr); }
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
            $stripBadges = ['معدة', 'سائق', 'خارجي', 'معادلة', 'إجازة', 'فني', 'إجازة'];
            $regulatoryCombinedStrip = $summary['regulatory_combined_strip'] ?? [];
            $topGroupKeys = ['stopped_drivers_status', 'total_project_rental_equipment', 'workshop_breakdowns_status'];
            $operationsRowKeys = [
                'maintenance_deviations',
                'ownership_transfers',
                'idle_project_equipment',
                'registration_amendment_needed',
            ];
            $executiveCardsByKey = [];
            foreach ($executiveCards as $execCard) {
                $executiveCardsByKey[$execCard['key'] ?? ''] = $execCard;
            }
            $topGroupedCards = [];
            foreach ($topGroupKeys as $tgKey) {
                if (isset($executiveCardsByKey[$tgKey])) {
                    $topGroupedCards[] = $executiveCardsByKey[$tgKey];
                }
            }
            $operationsRowCards = array_values(array_filter(
                $executiveCards,
                static fn (array $c): bool => in_array($c['key'] ?? '', $operationsRowKeys, true),
            ));
            $monitoringRowCards = array_values(array_filter(
                $executiveCards,
                static fn (array $c): bool => ! in_array($c['key'] ?? '', array_merge($topGroupKeys, $operationsRowKeys), true),
            ));
        @endphp

        {{-- First Executive Strip: الموقف العام للمعدات والسائقين وموظفي الورش --}}
        @if (count($workforceFleetStrip) > 0)
            <section aria-label="الموقف العام للمعدات والسائقين وموظفي الورش" class="space-y-3">
                <div class="flex items-center gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                    </span>
                    <h2 class="text-lg sm:text-xl xl:text-2xl font-black tracking-tight text-white">
                        الموقف العام للمعدات والسائقين وموظفي الورش
                    </h2>
                </div>

                <div data-page-cards class="workforce-fleet-grid">
                    @foreach ($workforceFleetStrip as $idx => $box)
                        @php
                            $badge = $stripBadges[$idx] ?? 'إجمالي';
                            $isFeatured = ! empty($box['featured']);
                            $boxNumVal = (float) preg_replace('/[^0-9.]/', '', (string) ($box['value'] ?? '0'));
                            $isAlert = ! $isFeatured && in_array($box['color'] ?? '', ['text-rose-600', 'text-amber-600'], true) && $boxNumVal > 0;
                        @endphp
                        @if ($isFeatured)
                            <a
                                href="{{ route($box['route'], $box['params'] ?? []) }}"
                                style="border: 2px solid #0b345c; background: #f0f7ff;"
                                class="group flex flex-col overflow-hidden rounded-2xl shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md"
                            >
                                <div
                                    style="background: linear-gradient(135deg, #071f3c 0%, #0b345c 60%, #0369a1 100%);"
                                    class="flex min-h-[76px] items-center justify-between gap-1.5 border-b border-sky-700/60 px-2.5 py-2"
                                >
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white/15 ring-1 ring-white/30">
                                        <span class="h-2 w-2 rounded-full bg-amber-300"></span>
                                    </span>
                                    <span class="flex-1 text-center text-[13px] sm:text-sm font-black leading-snug text-white">
                                        {{ $box['label'] }}
                                    </span>
                                </div>
                                <div class="flex flex-1 flex-col items-center justify-center gap-1.5 px-2.5 py-3.5 sm:py-4">
                                    <span style="color: #0b345c;" class="text-3xl sm:text-4xl font-black tracking-tight tabular-nums group-hover:scale-105 transition-transform duration-150">
                                        {{ $box['value'] }}
                                    </span>
                                    @if (! empty($box['sub_label']))
                                        <span style="background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-black tabular-nums">
                                            {{ $box['sub_label'] }}
                                        </span>
                                    @endif
                                </div>
                            </a>
                        @else
                            <a
                                href="{{ route($box['route'], $box['params'] ?? []) }}"
                                class="group flex flex-col overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all duration-150 hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md"
                            >
                                <div class="flex min-h-[76px] items-center justify-between gap-1.5 border-b border-sky-200/75 bg-[#e8f1fb] px-2.5 py-2">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white text-sky-700 shadow-2xs ring-1 ring-sky-200/70">
                                        <span class="h-2 w-2 rounded-full {{ $isAlert ? 'bg-red-500' : 'bg-sky-500' }}"></span>
                                    </span>
                                    <span class="flex-1 text-center text-[13px] sm:text-sm font-black leading-snug text-slate-950">
                                        {{ $box['label'] }}
                                    </span>
                                    <span class="hidden 2xl:inline-flex shrink-0 items-center rounded-full border border-sky-200/90 bg-white px-2 py-0.5 text-[11px] font-extrabold text-slate-800">
                                        {{ $badge }}
                                    </span>
                                </div>
                                <div class="flex flex-1 items-center justify-center bg-white px-3 py-4 sm:py-5">
                                    <span class="text-4xl sm:text-5xl font-black tracking-tight tabular-nums {{ $isAlert ? 'text-red-600' : 'text-slate-950' }} group-hover:scale-105 transition-transform duration-150">
                                        {{ $box['value'] }}
                                    </span>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Second Executive Row: السائقين المتوقفين جوار الأعطال بالورش --}}
        @if (count($topGroupedCards) > 0)
            <section aria-label="ملخص السائقين المتوقفين والأعطال بالورش">
                <div class="executive-top-groups">
                    @foreach ($topGroupedCards as $card)
                        @php
                            $gridClass = count($card['cells'] ?? []) <= 2
                                ? 'grid-cols-2'
                                : 'grid-cols-1 sm:grid-cols-3';
                        @endphp
                        <div class="min-w-0 w-full space-y-3">
                            <a
                                href="{{ route($card['route'], $card['route_params'] ?? []) }}"
                                class="flex w-full items-center gap-2.5 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15 transition-opacity hover:opacity-95"
                            >
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                                    <span class="h-2.5 w-2.5 rounded-full bg-sky-300"></span>
                                </span>
                                <span class="text-lg sm:text-xl font-black tracking-tight">{{ $card['title'] }}</span>
                            </a>

                            <div class="grid {{ $gridClass }} gap-3 sm:gap-3.5">
                                @foreach ($card['cells'] as $cell)
                                    @php $cellNumVal = (float) preg_replace('/[^0-9.]/', '', (string) ($cell['value'] ?? '0')); @endphp
                                    <a
                                        href="{{ route($cell['route'] ?? $card['route'], $cell['params'] ?? []) }}"
                                        class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all duration-150 hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md"
                                    >
                                        <div class="flex min-h-[58px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2.5">
                                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white shadow-2xs ring-1 ring-sky-200/70">
                                                <span class="h-2.5 w-2.5 rounded-full {{ $cellNumVal > 0 ? 'bg-red-500' : 'bg-sky-500' }}"></span>
                                            </span>
                                            <span class="flex-1 text-center text-sm sm:text-base font-black leading-snug text-slate-950 break-words">
                                                {{ $cell['label'] }}
                                            </span>
                                        </div>
                                        <div class="flex flex-1 items-center justify-center bg-white px-2 py-4 sm:py-5">
                                            <span class="text-3xl sm:text-4xl font-black tracking-tight tabular-nums {{ $cellNumVal > 0 ? 'text-red-600' : 'text-slate-950' }} group-hover:scale-105 transition-transform duration-150">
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

        {{-- Broken Equipment Breakdown by Canonical Type (أنواع المعدات المتعطلة بالورش) --}}
        @if (($brokenEquipmentTypes['total'] ?? 0) > 0)
            <section
                x-data="{ open: localStorage.getItem('exec_broken_types_open') !== 'false' }"
                x-effect="localStorage.setItem('exec_broken_types_open', open ? 'true' : 'false')"
                aria-label="أنواع المعدات المتعطلة بالورش"
                class="space-y-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15">
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex items-center gap-2.5 text-start cursor-pointer focus:outline-none"
                    >
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                        </span>
                        <h2 class="text-lg sm:text-xl font-black tracking-tight text-white">
                            أنواع المعدات المتعطلة بالورش
                        </h2>
                    </button>

                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-extrabold text-sky-100 tabular-nums">
                            {{ number_format((int) ($brokenEquipmentTypes['types_count'] ?? 0)) }} نوع
                        </span>
                        <a
                            href="{{ route('equipment-breakdowns.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-red-300/40 bg-red-600/90 px-3.5 py-1 text-xs sm:text-sm font-black text-white shadow-xs transition hover:bg-red-500 tabular-nums"
                        >
                            <span>الإجمالي:</span>
                            <span>{{ number_format((int) ($brokenEquipmentTypes['total'] ?? 0)) }}</span>
                        </a>
                        <button
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="inline-flex items-center gap-1.5 rounded-full border border-sky-300/40 bg-white/15 px-3 py-1 text-xs font-black text-white transition hover:bg-white/25 cursor-pointer"
                        >
                            <span x-text="open ? 'إخفاء' : 'إظهار'">إخفاء</span>
                            <svg
                                class="h-4 w-4 transition-transform duration-200"
                                :class="open ? 'rotate-180' : ''"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2.5"
                                stroke="currentColor"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                    </div>
                </div>

                @php
                    $brokenTypesCount = count($brokenEquipmentTypes['items']);
                    $brokenTypesCols = max(6, (int) ceil($brokenTypesCount / 3));
                @endphp
                <style>
                    .broken-types-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem; width: 100%; }
                    @media (min-width: 640px) { .broken-types-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
                    @media (min-width: 768px) { .broken-types-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
                    @media (min-width: 1024px) { .broken-types-grid { grid-template-columns: repeat({{ $brokenTypesCols }}, minmax(0, 1fr)); } }
                </style>

                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 -translate-y-1"
                    class="broken-types-grid"
                >
                    @foreach ($brokenEquipmentTypes['items'] as $eqTypeItem)
                        <a
                            href="{{ route($eqTypeItem['route'], $eqTypeItem['params']) }}"
                            class="group flex flex-col overflow-hidden rounded-xl border border-sky-200/90 bg-white shadow-[0_2px_8px_-3px_rgba(15,23,42,0.08)] transition-all duration-150 hover:-translate-y-0.5 hover:border-sky-400 hover:shadow-md"
                        >
                            <div class="flex min-h-[48px] items-center justify-center border-b border-sky-200/75 bg-[#e8f1fb] px-2 py-1.5 text-center">
                                <span class="text-sm sm:text-[15px] font-black leading-snug text-black">
                                    {{ $eqTypeItem['type'] }}
                                </span>
                            </div>
                            <div class="flex flex-1 items-center justify-center bg-white px-2 py-2.5">
                                <span class="text-2xl sm:text-3xl font-black tracking-tight tabular-nums text-red-600 group-hover:scale-110 transition-transform duration-150">
                                    {{ number_format((int) $eqTypeItem['count']) }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Third Executive Showcase: موقف الأوراق النظامية للمعدات والسيارات --}}
        @if (count($regulatoryCombinedStrip) > 0)
            <section aria-label="موقف الأوراق النظامية للمعدات والسيارات" class="space-y-3">
                <div class="flex items-center gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </span>
                    <h2 class="text-lg sm:text-xl xl:text-2xl font-black tracking-tight text-white">
                        موقف الأوراق النظامية للمعدات والسيارات
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:gap-3.5 lg:grid-cols-2">
                    @foreach ($regulatoryCombinedStrip as $docGroup)
                        @php
                            $subCount = count($docGroup['sub_boxes'] ?? []);
                            $isThreeCol = $subCount >= 3;
                            $groupBadge = $docGroup['badge'] ?? 'منتهي';
                        @endphp
                        <div class="flex flex-col overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all duration-150 hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md">
                            <div class="flex min-h-[54px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3.5 py-2.5">
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white shadow-2xs ring-1 ring-sky-200/70">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $isThreeCol ? 'bg-sky-600' : 'bg-red-500' }}"></span>
                                </span>
                                <span class="flex-1 text-center text-base sm:text-lg font-black tracking-tight text-slate-950">
                                    {{ $docGroup['title'] }}
                                </span>
                                <span class="inline-flex shrink-0 items-center rounded-full border border-sky-200/90 bg-white px-2.5 py-0.5 text-xs font-extrabold text-slate-800">
                                    {{ $groupBadge }}
                                </span>
                            </div>

                            <div class="grid flex-1 {{ $isThreeCol ? 'grid-cols-3' : 'grid-cols-2' }} divide-x-reverse divide-x divide-sky-100 bg-white">
                                @foreach ($docGroup['sub_boxes'] as $sub)
                                    @php
                                        $subNumVal = (float) preg_replace('/[^0-9.]/', '', (string) ($sub['value'] ?? '0'));
                                        $tone = $sub['tone'] ?? 'danger';
                                        $numColorClass = match (true) {
                                            $tone === 'neutral' => 'text-slate-950',
                                            $tone === 'warning' => $subNumVal > 0 ? 'text-amber-600' : 'text-slate-950',
                                            default => $subNumVal > 0 ? 'text-red-600' : 'text-slate-950',
                                        };
                                    @endphp
                                    <a
                                        href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                                        class="group flex flex-col items-center justify-between gap-2 bg-white px-2.5 py-4 text-center transition-colors hover:bg-sky-50/50"
                                    >
                                        <span class="{{ $isThreeCol ? 'text-xs sm:text-sm leading-snug' : 'text-sm sm:text-base' }} font-black text-slate-800">{{ $sub['label'] }}</span>
                                        <span class="text-3xl sm:text-4xl font-black tracking-tight tabular-nums {{ $numColorClass }} group-hover:scale-105 transition-transform">
                                            {{ $sub['value'] }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (count($operationsRowCards) > 0)
            <section aria-label="الصيانات ونقل الملكية ومعدات بدون عمل وتعديل الاستمارات" class="space-y-3">
                <div class="flex items-center gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-300"></span>
                    </span>
                    <h2 class="text-base sm:text-lg xl:text-xl font-black tracking-tight text-white">
                        الصيانات • نقل الملكية • معدات بدون عمل • تعديل الاستمارات
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($operationsRowCards as $card)
                        @include('dashboard._kpi_card', ['card' => $card, 'colorClasses' => $colorClasses])
                    @endforeach
                </div>
            </section>
        @endif

        @if (count($monitoringRowCards) > 0)
            <section aria-label="الحوادث والتحقيقات ونقل قطع الغيار واستهلاك الديزل وتزويد الزيوت" class="space-y-3">
                <div class="flex items-center gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-300"></span>
                    </span>
                    <h2 class="text-base sm:text-lg xl:text-xl font-black tracking-tight text-white">
                        الحوادث والتحقيقات • نقل قطع الغيار • استهلاك الديزل • تزويد الزيوت
                    </h2>
                </div>

                <div class="executive-kpi-grid">
                    @foreach ($monitoringRowCards as $card)
                        @include('dashboard._kpi_card', ['card' => $card, 'colorClasses' => $colorClasses])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Unified Per-Year Transport Violations Card (مخالفات وزارة النقل مجمّعة حسب السنة) --}}
        @if (count($transportViolationYearCards) > 0)
            <section aria-label="مخالفات وزارة النقل حسب السنة" class="space-y-3">
                <a
                    href="{{ route('transport-violations.index') }}"
                    class="flex w-full items-center gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15 transition-opacity hover:opacity-95"
                >
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-300"></span>
                    </span>
                    <span class="text-lg sm:text-xl xl:text-2xl font-black tracking-tight">مخالفات وزارة النقل</span>
                </a>

                <div class="overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all hover:shadow-md">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] table-fixed border-collapse text-center">
                            <thead>
                                <tr class="border-b border-sky-200/80 bg-[#e8f1fb]">
                                    @foreach ($transportViolationYearCards as $yearCard)
                                        <th
                                            scope="colgroup"
                                            colspan="2"
                                            class="{{ ! $loop->last ? 'border-e border-sky-200/90' : '' }} {{ ! empty($yearCard['is_total']) ? 'bg-sky-200/80 text-slate-950' : 'text-slate-950' }} px-2 py-2.5 text-center text-base sm:text-lg font-black"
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
                                <tr class="border-b border-sky-200/70 bg-sky-50/70">
                                    @foreach ($transportViolationYearCards as $yearCard)
                                        @foreach ($yearCard['cells'] as $cell)
                                            <th
                                                scope="col"
                                                class="{{ $loop->first ? 'border-e border-sky-100' : (! $loop->parent->last ? 'border-e border-sky-200/90' : '') }} {{ ! empty($yearCard['is_total']) ? 'bg-sky-100/80 text-slate-950' : 'text-slate-900' }} px-1.5 py-2.5 text-center text-sm sm:text-base font-black leading-tight"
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
                                            <td class="{{ $loop->first ? 'border-e border-sky-100 bg-white' : ((! $loop->parent->last ? 'border-e border-sky-200/90 ' : '').(! empty($yearCard['is_total']) ? 'bg-sky-50/60' : 'bg-white')) }} p-0 text-center">
                                                <a
                                                    href="{{ route($cell['route'] ?? $yearCard['route'], $cell['params'] ?? []) }}"
                                                    class="flex h-full min-h-[72px] w-full items-center justify-center px-1.5 py-3 text-xl sm:text-2xl font-black tracking-tight tabular-nums {{ ($cell['color'] ?? '') === 'text-rose-600' ? 'text-red-600' : 'text-slate-900' }} hover:bg-sky-50/60 transition-colors"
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
                class="space-y-3"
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
                <a
                    href="{{ route('financial-support.index') }}"
                    class="flex w-full items-center gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm shadow-sky-950/15 transition-opacity hover:opacity-95"
                >
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-300"></span>
                    </span>
                    <span class="text-lg sm:text-xl xl:text-2xl font-black tracking-tight">{{ $financialSupport['title'] }}</span>
                </a>

                <div class="overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">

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
