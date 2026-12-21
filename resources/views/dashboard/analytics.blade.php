@extends('layouts.app')

@section('title', 'التقرير البياني التنفيذي للانحرافات')
@section('page_title', 'التقرير البياني للانحرافات')

@section('content')
    @php
        $kpis = $analytics['kpis'];
        $charts = $analytics['charts'];
        $priorityAlerts = $analytics['priority_alerts'];
    @endphp

    <style>
        @page {
            size: A3 landscape;
            margin: 5mm 6mm;
        }
        @media print {
            *,
            *::before,
            *::after {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            html, body {
                background: #ffffff !important;
                width: 100% !important;
                height: 284mm !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: hidden !important;
            }
            aside,
            header,
            .executive-ticker-viewport,
            .no-print {
                display: none !important;
            }
            .exec-resizable-main,
            .exec-resizable-main--collapsed {
                padding-inline-start: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                min-height: auto !important;
                height: 284mm !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                height: 284mm !important;
            }
            .analytics-print-root {
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                height: 284mm !important;
                gap: 6px !important;
                page-break-after: avoid !important;
                break-after: avoid !important;
            }
            .analytics-print-root > * {
                margin-top: 0 !important;
            }
            .analytics-print-header {
                flex: 0 0 auto !important;
                background-color: #0b345c !important;
                background-image: none !important;
                border: 2px solid #071f3c !important;
            }
            .analytics-kpi-grid {
                flex: 0 0 auto !important;
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 6px !important;
                break-inside: avoid !important;
            }
            .analytics-kpi-grid .kpi-card-body {
                padding: 6px 10px !important;
            }
            .analytics-kpi-grid .kpi-card-header {
                padding: 5px 10px !important;
                background-color: #e8f1fb !important;
            }
            .analytics-kpi-grid .kpi-card-num {
                font-size: 24px !important;
                line-height: 1.1 !important;
            }
            .analytics-all-charts-grid {
                flex: 1 1 auto !important;
                display: grid !important;
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                grid-template-rows: repeat(3, minmax(0, 1fr)) !important;
                gap: 7px !important;
                min-height: 0 !important;
            }
            .analytics-chart-card {
                grid-column: span 1 / span 1 !important;
                display: flex !important;
                flex-direction: column !important;
                height: 100% !important;
                min-height: 0 !important;
                break-inside: avoid !important;
                box-shadow: none !important;
                border: 1.5px solid #93c5fd !important;
                border-radius: 10px !important;
            }
            .analytics-chart-head {
                flex: 0 0 auto !important;
                padding: 5px 10px !important;
                background-color: #e8f1fb !important;
            }
            .analytics-chart-head h2 {
                font-size: 12px !important;
            }
            .analytics-chart-body {
                flex: 1 1 auto !important;
                min-height: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                padding: 4px 6px !important;
            }
            .analytics-canvas-wrap {
                height: 100% !important;
                min-height: 215px !important;
                width: 100% !important;
            }
            .analytics-canvas-wrap canvas {
                display: none !important;
            }
            .analytics-canvas-wrap img.print-chart-snapshot {
                display: block !important;
                width: 100% !important;
                height: 100% !important;
                object-fit: contain !important;
            }
            .analytics-priority-section {
                break-inside: avoid !important;
                box-shadow: none !important;
                border-radius: 10px !important;
            }
            .analytics-priority-section th,
            .analytics-priority-section td {
                padding: 3px 8px !important;
                font-size: 10px !important;
            }
        }
    </style>

    <div class="analytics-print-root space-y-5">
        {{-- Formal A3 Print-Only Header (Logo + Title + Date) --}}
        <div class="analytics-print-header hidden print:flex items-center justify-between gap-4 rounded-xl border-2 border-sky-900 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-5 py-2.5 text-white">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-12 items-center justify-center rounded-lg bg-white p-1">
                    <img src="{{ asset('images/almasar-logo.png') }}" alt="شركة المسار الحديث" class="h-full w-full object-contain">
                </div>
                <div>
                    <p class="text-sm font-black text-white">شركة المسار الحديث</p>
                    <p class="text-[10px] font-bold text-sky-200">Al-Masar Al-Hadeth Co. Ltd</p>
                </div>
            </div>
            <div class="text-center">
                <h1 class="text-xl font-black text-white">المكتب التنفيذي — التقرير البياني للانحرافات</h1>
            </div>
            <div class="text-left text-xs font-black text-sky-100 tabular-nums">
                <p>التاريخ: {{ now()->format('d/m/Y') }}</p>
                <p class="mt-0.5 text-sky-200">إجمالي المعدات: {{ number_format($kpis['fleet_total']) }}</p>
            </div>
        </div>

        {{-- Top Executive Analytics Banner with View Switcher & Print (Screen Only) --}}
        <section class="print:hidden overflow-hidden rounded-2xl border border-sky-300/60 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-5 py-4 text-white shadow-md shadow-sky-950/15">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-3.5">
                    <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                            التقرير البياني التنفيذي للانحرافات والأداء
                        </h1>
                        <p class="mt-0.5 text-xs sm:text-sm font-bold text-sky-100/90">
                            تحليل بصري مباشر للجاهزية، الأعطال، الأوراق النظامية، المخالفات، الصيانات، والدعم المالي
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3.5 py-2 text-xs sm:text-sm font-black text-white ring-1 ring-white/25 hover:bg-white/25 transition"
                    >
                        <span>العودة للوحة المؤشرات</span>
                    </a>
                    <button
                        type="button"
                        onclick="window.printAnalyticsA3()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-400 px-3.5 py-2 text-xs sm:text-sm font-black text-slate-950 shadow-xs hover:bg-sky-300 transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                        </svg>
                        <span>طباعة التقرير (A3)</span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Top 4 Equipment Operating Status KPI Cards (Count + Percentage) --}}
        @php
            $fleetTotalSafe = max(1, (int) ($kpis['fleet_total'] ?? 0));
            $fleetVals = $charts['fleet_status']['values'] ?? [0, 0, 0, 0];
            $fleetLabels = $charts['fleet_status']['labels'] ?? ['عاملة (تشغيل فعلي)', 'متعطلة بالورشة', 'متوقفة بدون سائق', 'متوقفة بدون عمل / أخرى'];
            $fleetCards = [
                ['label' => $fleetLabels[0] ?? 'عاملة (تشغيل فعلي)', 'count' => (int) ($fleetVals[0] ?? 0), 'dot' => 'bg-emerald-500', 'bar' => 'bg-emerald-500', 'num' => 'text-emerald-700', 'badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-200'],
                ['label' => $fleetLabels[1] ?? 'متعطلة بالورشة', 'count' => (int) ($fleetVals[1] ?? 0), 'dot' => 'bg-red-500', 'bar' => 'bg-red-500', 'num' => 'text-red-600', 'badge' => 'bg-red-50 text-red-700 ring-red-200'],
                ['label' => $fleetLabels[2] ?? 'متوقفة بدون سائق', 'count' => (int) ($fleetVals[2] ?? 0), 'dot' => 'bg-amber-500', 'bar' => 'bg-amber-500', 'num' => 'text-amber-600', 'badge' => 'bg-amber-50 text-amber-800 ring-amber-200'],
                ['label' => $fleetLabels[3] ?? 'متوقفة بدون عمل / أخرى', 'count' => (int) ($fleetVals[3] ?? 0), 'dot' => 'bg-sky-600', 'bar' => 'bg-sky-600', 'num' => 'text-sky-800', 'badge' => 'bg-sky-50 text-sky-900 ring-sky-200'],
            ];
        @endphp
        <section aria-label="موقف تشغيل المعدات" class="analytics-kpi-grid grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($fleetCards as $fCard)
                @php
                    $pct = $kpis['fleet_total'] > 0 ? round(($fCard['count'] / $fleetTotalSafe) * 100, 1) : 0.0;
                @endphp
                <div class="overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                    <div class="kpi-card-header flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-2.5">
                        <span class="text-sm sm:text-base font-black text-slate-950">{{ $fCard['label'] }}</span>
                        <span class="h-2.5 w-2.5 rounded-full {{ $fCard['dot'] }}"></span>
                    </div>
                    <div class="kpi-card-body p-4 text-center">
                        <div class="flex items-baseline justify-center gap-2.5">
                            <p class="kpi-card-num text-4xl font-black {{ $fCard['num'] }} tabular-nums">{{ number_format($fCard['count']) }}</p>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-black ring-1 tabular-nums {{ $fCard['badge'] }}">
                                {{ $pct }}%
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs font-bold text-slate-600">
                            من إجمالي {{ number_format($kpis['fleet_total']) }} معدة
                        </p>
                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $fCard['bar'] }}" style="width: {{ min(100, $pct) }}%"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- All 8 Executive Charts (2-col on screen, crisp 4x2 wallboard on A3 Landscape print) --}}
        <section class="analytics-all-charts-grid grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- 1. Master Deviations Comparison --}}
            <div class="analytics-chart-card lg:col-span-7 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">التوزيع الشامل</h2>
                    <span class="print:hidden rounded-full bg-white px-2.5 py-0.5 text-xs font-extrabold text-sky-900 border border-sky-200">تحليل فوري</span>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-80 w-full">
                        <canvas id="chartDeviationsOverview"></canvas>
                        <img class="print-chart-snapshot hidden" alt="التوزيع الشامل للانحرافات">
                    </div>
                </div>
            </div>

            {{-- 2. Fleet Operational Status Doughnut --}}
            <div class="analytics-chart-card lg:col-span-5 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">موقف تشغيل المعدات</h2>
                    <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-extrabold text-emerald-800 border border-sky-200">{{ number_format($kpis['fleet_total']) }} معدة</span>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-80 w-full">
                        <canvas id="chartFleetStatus"></canvas>
                        <img class="print-chart-snapshot hidden" alt="موقف تشغيل المعدات">
                    </div>
                </div>
            </div>

            {{-- 3. Top Workshops Breakdowns --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">أكثر الورش تكدساً بالأعطال</h2>
                    <a href="{{ route('equipment-breakdowns.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">عرض التفاصيل ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartWorkshops"></canvas>
                        <img class="print-chart-snapshot hidden" alt="أكثر الورش تكدساً بالأعطال">
                    </div>
                </div>
            </div>

            {{-- 3b. Workshop Equipment Types Breakdown --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">أنواع المعدات المتعطلة بالورش</h2>
                    <a href="{{ route('equipment-breakdowns.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">عرض التفاصيل ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartWorkshopTypes"></canvas>
                        <img class="print-chart-snapshot hidden" alt="أنواع المعدات المتعطلة بالورش">
                    </div>
                </div>
            </div>

            {{-- 4. Regulatory Documents & Insurances Comparison --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">الأوراق النظامية والتأمينات</h2>
                    <a href="{{ route('regulatory-documents.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">عرض السجل ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartRegulatory"></canvas>
                        <img class="print-chart-snapshot hidden" alt="الأوراق النظامية والتأمينات">
                    </div>
                </div>
            </div>

            {{-- 5. Transport Violations Status --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">موقف مخالفات وزارة النقل</h2>
                    <a href="{{ route('transport-violations.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">عرض السجل ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartViolations"></canvas>
                        <img class="print-chart-snapshot hidden" alt="موقف مخالفات وزارة النقل">
                    </div>
                </div>
            </div>

            {{-- 6. Unrepaired Equipment with Transferred Financial Support by Month --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">موقف إصلاح المعدات المحوّل دعمها المالي</h2>
                    <a href="{{ route('financial-support.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">عرض السجل ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartFinancial"></canvas>
                        <img class="print-chart-snapshot hidden" alt="موقف إصلاح المعدات المحوّل دعمها المالي">
                    </div>
                </div>
            </div>

            {{-- 7. Maintenance Deviation Daily Curve --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">منحنى نسب الصيانة اليومية والوقائية خلال الشهر</h2>
                    <a href="{{ route('maintenance-deviations.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">عرض السجل ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartMaintenance"></canvas>
                        <img class="print-chart-snapshot hidden" alt="منحنى نسب الصيانة">
                    </div>
                </div>
            </div>

            {{-- 8. Badoun Mining Readiness --}}
            <div class="analytics-chart-card lg:col-span-6 overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="analytics-chart-head flex items-center justify-between border-b border-sky-200/75 bg-[#e8f1fb] px-4 py-3">
                    <h2 class="text-base font-black text-slate-950">نسبة جاهزية وحدات شركة بادون للتعدين (%)</h2>
                    <a href="{{ route('badoun-mining.index') }}" class="print:hidden text-xs font-black text-sky-700 hover:underline">فتح الصفحة ↗</a>
                </div>
                <div class="analytics-chart-body p-4">
                    <div class="analytics-canvas-wrap relative h-72 w-full">
                        <canvas id="chartBadoun"></canvas>
                        <img class="print-chart-snapshot hidden" alt="جاهزية وحدات شركة بادون للتعدين">
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof window.Chart === 'undefined') return;

            const chartsData = @js($charts);
            const commonFont = { family: "'IBM Plex Sans Arabic', sans-serif", weight: '700' };

            // Custom Chart.js plugin to render crisp bold numbers directly above bars / at bar ends / on slices
            const valueLabelsPlugin = {
                id: 'execValueLabels',
                afterDatasetsDraw(chart) {
                    const { ctx } = chart;
                    const cfg = chart.options?.plugins?.execValueLabels || {};
                    if (cfg.enabled === false) return;

                    const suffix = cfg.suffix || '';
                    const isHorizontal = chart.options?.indexAxis === 'y';

                    ctx.save();
                    ctx.font = "800 12px 'IBM Plex Sans Arabic', sans-serif";
                    ctx.textBaseline = 'middle';

                    chart.data.datasets.forEach((dataset, datasetIndex) => {
                        const meta = chart.getDatasetMeta(datasetIndex);
                        if (meta.hidden) return;
                        if (cfg.skipLine && meta.type === 'line') return;

                        meta.data.forEach((element, index) => {
                            const raw = dataset.data[index];
                            if (raw === null || raw === undefined) return;
                            const num = Number(raw);
                            if (!Number.isFinite(num) || (num === 0 && cfg.hideZero !== false)) return;

                            const formatted = num.toLocaleString('en-US') + suffix;
                            const pos = element.tooltipPosition();

                            if (meta.type === 'doughnut' || meta.type === 'pie') {
                                const total = dataset.data.reduce((a, b) => a + (Number(b) || 0), 0);
                                if (total > 0 && (num / total) < 0.05) return;
                                ctx.fillStyle = '#ffffff';
                                ctx.textAlign = 'center';
                                ctx.fillText(formatted, pos.x, pos.y);
                            } else if (isHorizontal) {
                                ctx.fillStyle = '#0f172a';
                                ctx.textAlign = 'left';
                                ctx.fillText(formatted, pos.x + 6, pos.y);
                            } else if (meta.type === 'line') {
                                ctx.fillStyle = dataset.borderColor || '#0f172a';
                                ctx.textAlign = 'center';
                                ctx.fillText(formatted, pos.x, pos.y - 12);
                            } else {
                                ctx.fillStyle = '#0f172a';
                                ctx.textAlign = 'center';
                                ctx.fillText(formatted, pos.x, pos.y - 10);
                            }
                        });
                    });

                    ctx.restore();
                },
            };

            Chart.register(valueLabelsPlugin);

            // 1. Master Deviations Horizontal Bar Chart
            const devCtx = document.getElementById('chartDeviationsOverview');
            if (devCtx) {
                new Chart(devCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.deviations.labels,
                        datasets: [{
                            label: 'عدد الانحرافات',
                            data: chartsData.deviations.values,
                            backgroundColor: chartsData.deviations.colors,
                            borderRadius: 8,
                            barThickness: 22,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { right: 42 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { rtl: true, bodyFont: commonFont, titleFont: commonFont },
                        },
                        scales: {
                            x: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { font: commonFont } },
                            y: { grid: { display: false }, ticks: { font: { ...commonFont, size: 12 }, color: '#0f172a' } },
                        },
                    },
                });
            }

            // 2. Fleet Operational Status Doughnut
            const fleetCtx = document.getElementById('chartFleetStatus');
            if (fleetCtx) {
                new Chart(fleetCtx, {
                    type: 'doughnut',
                    data: {
                        labels: chartsData.fleet_status.labels,
                        datasets: [{
                            data: chartsData.fleet_status.values,
                            backgroundColor: chartsData.fleet_status.colors,
                            borderWidth: 3,
                            borderColor: '#ffffff',
                            hoverOffset: 8,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: { position: 'bottom', rtl: true, labels: { font: commonFont, padding: 14, usePointStyle: true } },
                            tooltip: { rtl: true, bodyFont: commonFont, titleFont: commonFont },
                        },
                    },
                });
            }

            // 3. Top Workshops Bar Chart
            const wsCtx = document.getElementById('chartWorkshops');
            if (wsCtx) {
                new Chart(wsCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.workshops.labels,
                        datasets: [{
                            label: 'عدد المعدات المتعطلة',
                            data: chartsData.workshops.values,
                            backgroundColor: '#0369a1',
                            hoverBackgroundColor: '#dc2626',
                            borderRadius: 8,
                            maxBarThickness: 38,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24 } },
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { font: commonFont } },
                            x: { grid: { display: false }, ticks: { font: { ...commonFont, size: 11 }, color: '#0f172a' } },
                        },
                    },
                });
            }

            // 3b. Workshop Equipment Types Horizontal Bar Chart (Canonical Types linked to EquipmentDistribution)
            const wsTypesCtx = document.getElementById('chartWorkshopTypes');
            if (wsTypesCtx) {
                const wsTypePalette = [
                    '#dc2626', '#e11d48', '#ea580c', '#d97706', '#0284c7',
                    '#0369a1', '#0891b2', '#0d9488', '#4f46e5', '#64748b',
                ];
                new Chart(wsTypesCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.workshop_types.labels,
                        datasets: [{
                            label: 'عدد المعدات المتعطلة',
                            data: chartsData.workshop_types.values,
                            backgroundColor: chartsData.workshop_types.labels.map((_, idx) => wsTypePalette[idx % wsTypePalette.length]),
                            borderRadius: 7,
                            barThickness: 18,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { right: 36 } },
                        plugins: {
                            legend: { display: false },
                            tooltip: { rtl: true, bodyFont: commonFont, titleFont: commonFont },
                        },
                        scales: {
                            x: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { stepSize: 2, precision: 0, font: commonFont } },
                            y: { grid: { display: false }, ticks: { font: { ...commonFont, size: 11 }, color: '#0f172a' } },
                        },
                    },
                });
            }

            // 4. Regulatory Documents Grouped Bar
            const regCtx = document.getElementById('chartRegulatory');
            if (regCtx) {
                new Chart(regCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.regulatory.labels,
                        datasets: [
                            { label: 'معدات', data: chartsData.regulatory.equipment, backgroundColor: '#dc2626', borderRadius: 6 },
                            { label: 'سيارات وباصات / سائقين', data: chartsData.regulatory.cars, backgroundColor: '#0284c7', borderRadius: 6 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24 } },
                        plugins: { legend: { position: 'top', rtl: true, labels: { font: commonFont, usePointStyle: true } } },
                        scales: {
                            y: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { font: commonFont } },
                            x: { grid: { display: false }, ticks: { font: { ...commonFont, size: 11 }, color: '#0f172a' } },
                        },
                    },
                });
            }

            // 5. Transport Violations Combo Bar + Line
            const vioCtx = document.getElementById('chartViolations');
            if (vioCtx) {
                new Chart(vioCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.violations.years,
                        datasets: [
                            {
                                type: 'bar',
                                label: 'عدد المخالفات',
                                data: chartsData.violations.counts,
                                backgroundColor: '#0c4a6e',
                                borderRadius: 8,
                                yAxisID: 'y',
                            },
                            {
                                type: 'line',
                                label: 'القيمة (ر.س)',
                                data: chartsData.violations.amounts,
                                borderColor: '#dc2626',
                                backgroundColor: 'rgba(220, 38, 38, 0.12)',
                                borderWidth: 3,
                                tension: 0.35,
                                fill: true,
                                yAxisID: 'y1',
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24 } },
                        plugins: {
                            legend: { position: 'top', rtl: true, labels: { font: commonFont, usePointStyle: true } },
                            execValueLabels: { skipLine: true },
                        },
                        scales: {
                            y: { beginAtZero: true, position: 'right', grid: { color: '#e2e8f0' }, ticks: { font: commonFont } },
                            y1: { beginAtZero: true, position: 'left', grid: { drawOnChartArea: false }, ticks: { font: commonFont } },
                            x: { grid: { display: false }, ticks: { font: commonFont } },
                        },
                    },
                });
            }

            // 6. Unrepaired Equipment with Transferred Financial Support (Single Bar per Month)
            const finCtx = document.getElementById('chartFinancial');
            if (finCtx) {
                new Chart(finCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.financial.months,
                        datasets: [{
                            label: 'معدات لم يتم إصلاحها',
                            data: chartsData.financial.unrepaired,
                            backgroundColor: '#dc2626',
                            hoverBackgroundColor: '#b91c1c',
                            borderRadius: 8,
                            maxBarThickness: 46,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24 } },
                        plugins: {
                            legend: { position: 'top', rtl: true, labels: { font: commonFont, usePointStyle: true } },
                            execValueLabels: { hideZero: false },
                        },
                        scales: {
                            y: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { stepSize: 1, precision: 0, font: commonFont } },
                            x: { grid: { display: false }, ticks: { font: commonFont, color: '#0f172a' } },
                        },
                    },
                });
            }

            // 7. Maintenance Daily & Preventive Curve
            const maintCtx = document.getElementById('chartMaintenance');
            if (maintCtx) {
                new Chart(maintCtx, {
                    type: 'line',
                    data: {
                        labels: chartsData.maintenance.days,
                        datasets: [
                            {
                                label: 'الصيانة اليومية (%)',
                                data: chartsData.maintenance.daily,
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                borderWidth: 3,
                                tension: 0.35,
                                fill: true,
                            },
                            {
                                label: 'الصيانة الوقائية (%)',
                                data: chartsData.maintenance.preventive,
                                borderColor: '#0284c7',
                                backgroundColor: 'rgba(2, 132, 199, 0.12)',
                                borderWidth: 3,
                                tension: 0.35,
                                fill: true,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24 } },
                        plugins: {
                            legend: { position: 'top', rtl: true, labels: { font: commonFont, usePointStyle: true } },
                            execValueLabels: { suffix: '%' },
                        },
                        scales: {
                            y: { beginAtZero: true, max: 110, grid: { color: '#e2e8f0' }, ticks: { font: commonFont } },
                            x: { grid: { display: false }, ticks: { font: { ...commonFont, size: 11 } } },
                        },
                    },
                });
            }

            // 8. Badoun Mining Production Units Readiness %
            const badounCtx = document.getElementById('chartBadoun');
            if (badounCtx) {
                const barColors = chartsData.badoun.readiness.map((v) =>
                    v >= 80 ? '#10b981' : (v >= 60 ? '#0284c7' : (v >= 40 ? '#f59e0b' : '#dc2626'))
                );
                new Chart(badounCtx, {
                    type: 'bar',
                    data: {
                        labels: chartsData.badoun.labels,
                        datasets: [{
                            label: 'نسبة الجاهزية (%)',
                            data: chartsData.badoun.readiness,
                            backgroundColor: barColors,
                            borderRadius: 8,
                            barThickness: 20,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { right: 44 } },
                        plugins: {
                            legend: { display: false },
                            execValueLabels: { suffix: '%', hideZero: false },
                        },
                        scales: {
                            x: { beginAtZero: true, max: 100, grid: { color: '#e2e8f0' }, ticks: { font: commonFont } },
                            y: { grid: { display: false }, ticks: { font: { ...commonFont, size: 11 }, color: '#0f172a' } },
                        },
                    },
                });
            }
            const snapshotAllChartsForPrint = () => {
                const decodePromises = [];
                document.querySelectorAll('.analytics-canvas-wrap').forEach((wrap) => {
                    const canvas = wrap.querySelector('canvas');
                    const img = wrap.querySelector('img.print-chart-snapshot');
                    if (canvas && img && canvas.width > 0 && canvas.height > 0) {
                        try {
                            const dataUrl = canvas.toDataURL('image/png', 1.0);
                            if (dataUrl && dataUrl.length > 100) {
                                img.src = dataUrl;
                                if (typeof img.decode === 'function') {
                                    decodePromises.push(img.decode().catch(() => {}));
                                }
                            }
                        } catch (e) {}
                    }
                });
                return Promise.all(decodePromises);
            };

            // Pre-generate high-DPI print snapshots automatically after charts finish initial animation
            // so both Ctrl+P and direct printing work immediately on local & production hosting.
            setTimeout(() => { snapshotAllChartsForPrint(); }, 900);

            window.printAnalyticsA3 = async function () {
                await snapshotAllChartsForPrint();
                requestAnimationFrame(() => {
                    window.print();
                });
            };

            window.addEventListener('beforeprint', () => {
                snapshotAllChartsForPrint();
            });
        });
    </script>
@endsection

