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
        {{-- Executive Centered Title & Automatic Date Banner (Full-Width & Height Matched to Top Header) --}}
        <section
            class="relative overflow-hidden -mx-3 sm:-mx-5 lg:-mx-6 -mt-3 sm:-mt-5 lg:-mt-6 flex h-16 sm:h-20 items-center justify-center border-b border-slate-800/80 bg-slate-950 px-3 sm:px-6 lg:px-8 text-white shadow-sm"
            x-data="{
                formattedDate: @js(now()->locale('ar')->translatedFormat('l').' — '.now()->format('d/m/Y')),
                updateDate() {
                    const now = new Date();
                    const weekday = new Intl.DateTimeFormat('ar-SA', { weekday: 'long' }).format(now);
                    const dd = String(now.getDate()).padStart(2, '0');
                    const mm = String(now.getMonth() + 1).padStart(2, '0');
                    const yyyy = now.getFullYear();
                    this.formattedDate = `${weekday} — ${dd}/${mm}/${yyyy}`;
                },
                init() {
                    this.updateDate();
                    setInterval(() => this.updateDate(), 60000);
                }
            }"
        >
            <div class="pointer-events-none absolute -top-24 end-10 h-48 w-48 rounded-full bg-emerald-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 start-16 h-48 w-48 rounded-full bg-rose-500/10 blur-3xl"></div>

            <div class="relative flex flex-col items-center justify-center text-center gap-0.5 sm:gap-1">
                <h2 class="text-lg sm:text-3xl font-black tracking-tight leading-tight text-white">
                    مؤشرات إدارة المعدات
                </h2>

                <div class="inline-flex items-center gap-1.5 sm:gap-2 rounded-full bg-white/10 px-3 py-0.5 sm:px-4 sm:py-0.5 text-xs sm:text-sm font-black leading-tight text-emerald-300 ring-1 ring-inset ring-white/20 tabular-nums">
                    <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                    <span x-text="formattedDate">{{ now()->locale('ar')->translatedFormat('l').' — '.now()->format('d/m/Y') }}</span>
                </div>
            </div>
        </section>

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
                .executive-top-groups { grid-template-columns: minmax(0, 2.3fr) minmax(0, 3.2fr) minmax(0, 4.5fr); }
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
            $topGroupKeys = ['stopped_drivers_status', 'workshop_breakdowns_status', 'expired_regulatory_documents_status'];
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

        {{-- Compact Top Row: السائقين + الورش + الأوراق النظامية --}}
        @if (count($topGroupedCards) > 0)
            <section aria-label="ملخص السائقين والورش والأوراق النظامية">
                <div class="executive-top-groups">
                    @foreach ($topGroupedCards as $card)
                        <div class="min-w-0 w-full group flex flex-col overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-lg">
                            <a
                                href="{{ route($card['route'], $card['route_params'] ?? []) }}"
                                class="flex min-h-[46px] sm:min-h-[54px] items-center justify-center bg-slate-900 px-2.5 sm:px-3 py-2 sm:py-2.5 text-center text-sm sm:text-lg xl:text-xl font-black leading-snug tracking-tight text-white group-hover:bg-black transition-colors"
                            >
                                <span>{{ $card['title'] }}</span>
                            </a>

                            <table class="w-full flex-1 table-fixed border-collapse">
                                <thead>
                                    <tr class="border-b-2 border-black bg-slate-100/80">
                                        @foreach ($card['cells'] as $cell)
                                            <th scope="col" class="border-e-2 border-black last:border-e-0 px-1 sm:px-2 py-2 sm:py-2.5 text-center text-[11px] sm:text-sm xl:text-[15px] font-black leading-tight sm:leading-snug text-black break-words">
                                                {{ $cell['label'] }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        @foreach ($card['cells'] as $cell)
                                            <td class="border-e-2 border-black last:border-e-0 p-0 text-center bg-white">
                                                <a
                                                    href="{{ route($cell['route'] ?? $card['route'], $cell['params'] ?? []) }}"
                                                    class="flex h-full min-h-[60px] sm:min-h-[78px] w-full items-center justify-center px-1 sm:px-2 py-2.5 sm:py-3 text-2xl sm:text-4xl xl:text-[42px] font-black tracking-tight tabular-nums {{ $colorClasses[$cell['color']] ?? 'text-black' }} hover:bg-slate-50/90 transition-colors"
                                                >
                                                    {{ $cell['value'] }}
                                                </a>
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
                            class="flex min-h-[48px] sm:min-h-[64px] items-center justify-center bg-slate-900 px-2 sm:px-3 py-2 sm:py-3 text-center text-xs sm:text-lg xl:text-xl font-black leading-snug tracking-tight text-white group-hover:bg-black transition-colors"
                        >
                            <span>{{ $card['title'] }}</span>
                        </a>

                        {{-- Ruled Metrics Table --}}
                        <table class="w-full flex-1 table-fixed border-collapse">
                            <thead>
                                <tr class="border-b-2 border-black bg-slate-100/80">
                                    @foreach ($card['cells'] as $cell)
                                        <th scope="col" class="border-e-2 border-black last:border-e-0 {{ ! empty($card['compact_two']) ? 'px-1.5 sm:px-2 py-2 sm:py-2.5 text-[11px] sm:text-sm xl:text-[15px]' : 'px-2 sm:px-2.5 py-2 sm:py-2.5 text-xs sm:text-base' }} text-center font-black leading-tight sm:leading-snug text-black break-words">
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

        {{-- Workforce & Fleet 6-Box Summary Strip (فوق صف المخالفات) --}}
        @php
            $workforceFleetStrip = $summary['workforce_fleet_strip'] ?? [];
        @endphp
        @if (count($workforceFleetStrip) > 0)
            <section aria-label="ملخص معدات الشركة والسائقين وعمالة الورش">
                <div class="overflow-hidden rounded-2xl border-2 border-black bg-white shadow-sm transition-all hover:shadow-lg">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[720px] table-fixed border-collapse text-center">
                            <thead>
                                <tr class="border-b-2 border-black bg-slate-900 text-white">
                                    @foreach ($workforceFleetStrip as $box)
                                        <th
                                            scope="col"
                                            class="{{ ! $loop->last ? 'border-e-2 border-slate-600' : '' }} px-2.5 py-3 text-center text-xs sm:text-sm font-black leading-snug align-middle"
                                        >
                                            {{ $box['label'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach ($workforceFleetStrip as $box)
                                        <td class="{{ ! $loop->last ? 'border-e-2 border-black' : '' }} p-0 align-middle bg-white">
                                            <a
                                                href="{{ route($box['route'], $box['params'] ?? []) }}"
                                                class="flex min-h-[76px] sm:min-h-[92px] w-full items-center justify-center px-2 py-3 text-3xl sm:text-4xl xl:text-5xl font-black tracking-tight tabular-nums {{ $box['color'] }} hover:bg-slate-50 transition-colors"
                                            >
                                                {{ $box['value'] }}
                                            </a>
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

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
                                                class="{{ $loop->first ? 'border-e border-slate-400' : (! $loop->parent->last ? 'border-e-2 border-black' : '') }} {{ ! empty($yearCard['is_total']) ? 'bg-amber-100/70' : '' }} px-1.5 py-2 text-center text-[11px] sm:text-xs font-black leading-tight text-black"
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
                                class="flex min-h-[48px] sm:min-h-[64px] items-center justify-center bg-slate-900 px-2 sm:px-3 py-2 sm:py-3 text-center text-xs sm:text-lg xl:text-xl font-black leading-snug tracking-tight text-white group-hover:bg-black transition-colors"
                            >
                                <span>{{ $card['title'] }}</span>
                            </a>

                            <table class="w-full flex-1 table-fixed border-collapse">
                                <thead>
                                    <tr class="border-b-2 border-black bg-slate-100/80">
                                        @foreach ($card['cells'] as $cell)
                                            <th scope="col" class="border-e-2 border-black last:border-e-0 px-2 sm:px-2.5 py-2 sm:py-2.5 text-xs sm:text-base text-center font-black leading-tight sm:leading-snug text-black break-words">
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
