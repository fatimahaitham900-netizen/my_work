@extends('layouts.app')

@section('title', 'معدات شركة بادون للتعدين')
@section('page_title', 'معدات شركة بادون للتعدين')

@section('content')
    @php
        $hasFilters = ($filters['unit'] ?? '') !== ''
            || ($filters['branch'] ?? '') !== ''
            || ($filters['status'] ?? '') !== ''
            || ($filters['equipment_type'] ?? '') !== ''
            || ($filters['search'] ?? '') !== '';

        $exportParams = array_filter($filters, static fn ($v): bool => $v !== '');
    @endphp

    <div class="space-y-5">
        {{-- Top Executive Hero Banner --}}
        <section class="overflow-hidden rounded-2xl border border-sky-300/60 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-5 py-4 text-white shadow-md shadow-sky-950/15">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-3.5">
                    <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                            معدات شركة بادون للتعدين
                        </h1>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('equipment-distributions.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 text-xs font-extrabold text-white ring-1 ring-white/20 hover:bg-white/20 transition"
                    >
                        <span>توزيعة المعدات</span>
                        <span>↗</span>
                    </a>
                    <a
                        href="{{ route('drivers.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 text-xs font-extrabold text-white ring-1 ring-white/20 hover:bg-white/20 transition"
                    >
                        <span>السائقين</span>
                        <span>↗</span>
                    </a>
                    <a
                        href="{{ route('equipment-breakdowns.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 text-xs font-extrabold text-white ring-1 ring-white/20 hover:bg-white/20 transition"
                    >
                        <span>الورش والأعطال</span>
                        <span>↗</span>
                    </a>
                    <a
                        href="{{ route('badoun-mining.export', $exportParams) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-500 px-3.5 py-2 text-xs font-black text-white shadow-xs hover:bg-emerald-400 transition"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>تصدير Excel</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Executive KPI Cards (White & Soft Sky-Blue Style) --}}
        <section aria-label="المؤشرات العامة لمعدات بادون للتعدين" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            {{-- Total Production Units --}}
            <a
                href="{{ route('badoun-mining.index') }}"
                class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md"
            >
                <div class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sky-200/70">
                        <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                    </span>
                    <span class="flex-1 text-center text-sm font-black text-slate-950">الوحدات الإنتاجية</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-1 px-3 py-4">
                    <span class="text-4xl font-black tracking-tight tabular-nums text-slate-950">{{ $summary['total_units'] }}</span>
                    <span class="text-xs font-bold text-slate-600">كسارات وخلاطات</span>
                </div>
            </a>

            {{-- Total Equipment --}}
            <a
                href="{{ route('badoun-mining.index', array_filter(['unit' => $filters['unit'], 'branch' => $filters['branch']])) }}"
                class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md"
            >
                <div class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sky-200/70">
                        <span class="h-2 w-2 rounded-full bg-slate-800"></span>
                    </span>
                    <span class="flex-1 text-center text-sm font-black text-slate-950">إجمالي المعدات</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-1 px-3 py-4">
                    <span class="text-4xl font-black tracking-tight tabular-nums text-slate-950">{{ $summary['total_equipment'] }}</span>
                    <span class="text-xs font-bold text-slate-600">نسبة الجاهزية {{ $summary['readiness'] }}%</span>
                </div>
            </a>

            {{-- Working Equipment --}}
            <a
                href="{{ route('badoun-mining.index', array_merge($exportParams, ['status' => 'working'])) }}"
                class="group flex flex-col justify-between overflow-hidden rounded-2xl border {{ $filters['status'] === 'working' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-sky-200/90' }} bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-md"
            >
                <div class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sky-200/70">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                    <span class="flex-1 text-center text-sm font-black text-slate-950">معدات عاملة</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-1 px-3 py-4">
                    <span class="text-4xl font-black tracking-tight tabular-nums text-emerald-700">{{ $summary['working'] }}</span>
                    <span class="text-xs font-bold text-slate-600 group-hover:text-emerald-700">↗ تصفية العاملة</span>
                </div>
            </a>

            {{-- Workshop Breakdowns --}}
            <a
                href="{{ route('badoun-mining.index', array_merge($exportParams, ['status' => 'workshop'])) }}"
                class="group flex flex-col justify-between overflow-hidden rounded-2xl border {{ $filters['status'] === 'workshop' ? 'border-red-500 ring-2 ring-red-500/20' : 'border-sky-200/90' }} bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all hover:-translate-y-0.5 hover:border-red-400 hover:shadow-md"
            >
                <div class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sky-200/70">
                        <span class="h-2 w-2 rounded-full bg-red-500"></span>
                    </span>
                    <span class="flex-1 text-center text-sm font-black text-slate-950">متعطلة بالورش</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-1 px-3 py-4">
                    <span class="text-4xl font-black tracking-tight tabular-nums text-red-600">{{ $summary['workshop'] }}</span>
                    <span class="text-xs font-bold text-slate-600 group-hover:text-red-600">↗ تصفية الأعطال</span>
                </div>
            </a>

            {{-- Linked Drivers --}}
            <div class="flex flex-col justify-between overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                <div class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sky-200/70">
                        <span class="h-2 w-2 rounded-full bg-sky-500"></span>
                    </span>
                    <span class="flex-1 text-center text-sm font-black text-slate-950">سائقين مرتبطين</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-1 px-3 py-4">
                    <span class="text-4xl font-black tracking-tight tabular-nums text-sky-800">{{ $summary['with_driver'] }}</span>
                    <span class="text-xs font-bold text-slate-600">مرتبطين بالمعدات</span>
                </div>
            </div>

            {{-- Without Driver --}}
            <a
                href="{{ route('badoun-mining.index', array_merge($exportParams, ['status' => 'no_driver'])) }}"
                class="group flex flex-col justify-between overflow-hidden rounded-2xl border {{ $filters['status'] === 'no_driver' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-sky-200/90' }} bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] transition-all hover:-translate-y-0.5 hover:border-amber-400 hover:shadow-md"
            >
                <div class="flex min-h-[52px] items-center justify-between gap-2 border-b border-sky-200/75 bg-[#e8f1fb] px-3 py-2">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-sky-200/70">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                    </span>
                    <span class="flex-1 text-center text-sm font-black text-slate-950">بدون سائق</span>
                </div>
                <div class="flex flex-col items-center justify-center gap-1 px-3 py-4">
                    <span class="text-4xl font-black tracking-tight tabular-nums text-amber-600">{{ $summary['without_driver'] }}</span>
                    <span class="text-xs font-bold text-slate-600 group-hover:text-amber-700">↗ تصفية بدون سائق</span>
                </div>
            </a>
        </section>

        {{-- Production Units Selector Cards (Each Unit Separated) --}}
        <section aria-label="الوحدات الإنتاجية" class="space-y-3">
            <div class="flex items-center justify-between gap-3 rounded-xl border border-sky-300/50 border-r-4 border-r-sky-400 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-2.5 text-white shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15 text-sky-200 ring-1 ring-white/25">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-300"></span>
                    </span>
                    <h2 class="text-lg sm:text-xl font-black tracking-tight text-white">
                        الوحدات الإنتاجية (الكسارات والخلاطات) — اضغط على أي وحدة لعرضها منفصلة
                    </h2>
                </div>
                @if ($filters['unit'] !== '')
                    <a
                        href="{{ route('badoun-mining.index', array_filter(['branch' => $filters['branch'], 'status' => $filters['status'], 'equipment_type' => $filters['equipment_type'], 'search' => $filters['search']])) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-white/15 px-3 py-1.5 text-xs font-black text-white ring-1 ring-white/25 hover:bg-white/25 transition"
                    >
                        <span>عرض جميع الوحدات ({{ $summary['total_units'] }})</span>
                    </a>
                @endif
            </div>

            @if (count($units) > 0)
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($units as $unit)
                        @php
                            $isSelected = $filters['unit'] === $unit['key'];
                            $readinessBarColor = match (true) {
                                $unit['readiness'] >= 80 => 'bg-emerald-500',
                                $unit['readiness'] >= 60 => 'bg-sky-500',
                                $unit['readiness'] >= 40 => 'bg-amber-500',
                                default => 'bg-red-500',
                            };
                            $readinessTextColor = match (true) {
                                $unit['readiness'] >= 80 => 'text-emerald-700 bg-emerald-50 ring-emerald-200',
                                $unit['readiness'] >= 60 => 'text-sky-700 bg-sky-50 ring-sky-200',
                                $unit['readiness'] >= 40 => 'text-amber-700 bg-amber-50 ring-amber-200',
                                default => 'text-red-700 bg-red-50 ring-red-200',
                            };
                            $unitLinkParams = array_merge($exportParams, ['unit' => $isSelected ? '' : $unit['key']]);
                            $unitLinkParams = array_filter($unitLinkParams, static fn ($v): bool => $v !== '');
                        @endphp
                        <a
                            href="{{ route('badoun-mining.index', $unitLinkParams) }}"
                            class="group flex flex-col justify-between overflow-hidden rounded-2xl border {{ $isSelected ? 'border-sky-600 ring-2 ring-sky-500/30 shadow-md' : 'border-sky-200/90 shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)] hover:border-sky-400 hover:shadow-md' }} bg-white transition-all duration-150 hover:-translate-y-0.5"
                        >
                            {{-- Unit Header --}}
                            <div class="flex items-center justify-between gap-2 border-b {{ $isSelected ? 'border-sky-700 bg-sky-800 text-white' : 'border-sky-200/75 bg-[#e8f1fb] text-slate-950' }} px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-black leading-snug">
                                        {{ $unit['name'] }}
                                    </h3>
                                    <p class="mt-0.5 text-xs font-bold {{ $isSelected ? 'text-sky-100' : 'text-slate-600' }}">
                                        فرع {{ $unit['branch'] }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-black {{ $isSelected ? 'bg-white/20 text-white ring-1 ring-white/30' : 'bg-white text-sky-900 border border-sky-200' }}">
                                    {{ $unit['category'] }}
                                </span>
                            </div>

                            {{-- Unit Body Metrics --}}
                            <div class="space-y-3 p-3.5">
                                {{-- Readiness Progress --}}
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-black">
                                        <span class="text-slate-700">جاهزية التشغيل</span>
                                        <span class="rounded-full px-2 py-0.5 ring-1 {{ $readinessTextColor }} tabular-nums">
                                            {{ $unit['readiness'] }}%
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $readinessBarColor }} transition-all duration-300" style="width: {{ $unit['readiness'] }}%"></div>
                                    </div>
                                </div>

                                {{-- 4 Mini Counters --}}
                                <div class="grid grid-cols-4 gap-1.5 text-center">
                                    <div class="rounded-xl bg-slate-50 px-1.5 py-2 ring-1 ring-slate-200/70">
                                        <p class="text-[11px] font-bold text-slate-600">المعدات</p>
                                        <p class="mt-0.5 text-lg font-black text-slate-950 tabular-nums">{{ $unit['total'] }}</p>
                                    </div>
                                    <div class="rounded-xl bg-emerald-50/70 px-1.5 py-2 ring-1 ring-emerald-200/70">
                                        <p class="text-[11px] font-bold text-emerald-800">عاملة</p>
                                        <p class="mt-0.5 text-lg font-black text-emerald-700 tabular-nums">{{ $unit['working'] }}</p>
                                    </div>
                                    <div class="rounded-xl bg-red-50/70 px-1.5 py-2 ring-1 ring-red-200/70">
                                        <p class="text-[11px] font-bold text-red-800">بالورشة</p>
                                        <p class="mt-0.5 text-lg font-black text-red-600 tabular-nums">{{ $unit['workshop'] }}</p>
                                    </div>
                                    <div class="rounded-xl bg-sky-50/80 px-1.5 py-2 ring-1 ring-sky-200/70">
                                        <p class="text-[11px] font-bold text-sky-900">السائقين</p>
                                        <p class="mt-0.5 text-lg font-black text-sky-800 tabular-nums">{{ $unit['with_driver'] }}</p>
                                    </div>
                                </div>

                                {{-- Top Equipment Types --}}
                                @if (count($unit['top_types']) > 0)
                                    <div class="flex flex-wrap gap-1 pt-0.5">
                                        @foreach ($unit['top_types'] as $typeName => $typeCount)
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                                                <span>{{ $typeName }}</span>
                                                <span class="font-black text-sky-800">({{ $typeCount }})</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-sky-200 bg-white p-8 text-center">
                    <p class="text-base font-black text-slate-800">لا توجد وحدات إنتاجية مطابقة حالياً في توزيعة المعدات.</p>
                </div>
            @endif
        </section>

        {{-- Filter & Search Bar --}}
        <section class="rounded-2xl border border-sky-200/90 bg-white p-4 shadow-xs">
            <form method="GET" action="{{ route('badoun-mining.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <label for="bm-search" class="mb-1 block text-xs font-black text-slate-700">بحث سريع</label>
                    <input
                        id="bm-search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] }}"
                        placeholder="ابحث بكود المعدة، النوع، اسم السائق، العطل، أو الورشة..."
                        class="w-full rounded-xl border border-sky-200 bg-slate-50/60 px-3.5 py-2 text-sm font-bold text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:outline-none"
                    >
                </div>

                <div>
                    <label for="bm-unit" class="mb-1 block text-xs font-black text-slate-700">الوحدة الإنتاجية</label>
                    <select
                        id="bm-unit"
                        name="unit"
                        onchange="this.form.submit()"
                        class="w-full rounded-xl border border-sky-200 bg-slate-50/60 px-3 py-2 text-sm font-bold text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none"
                    >
                        <option value="">جميع الوحدات ({{ count($units) }})</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit['key'] }}" @selected($filters['unit'] === $unit['key'])>
                                {{ $unit['name'] }} — {{ $unit['branch'] }} ({{ $unit['total'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="bm-branch" class="mb-1 block text-xs font-black text-slate-700">الفرع</label>
                    <select
                        id="bm-branch"
                        name="branch"
                        onchange="this.form.submit()"
                        class="w-full rounded-xl border border-sky-200 bg-slate-50/60 px-3 py-2 text-sm font-bold text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none"
                    >
                        <option value="">جميع الفروع</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch }}" @selected($filters['branch'] === $branch)>{{ $branch }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="bm-status" class="mb-1 block text-xs font-black text-slate-700">حالة التشغيل</label>
                    <select
                        id="bm-status"
                        name="status"
                        onchange="this.form.submit()"
                        class="w-full rounded-xl border border-sky-200 bg-slate-50/60 px-3 py-2 text-sm font-bold text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none"
                    >
                        <option value="">جميع الحالات</option>
                        <option value="working" @selected($filters['status'] === 'working')>عاملة</option>
                        <option value="workshop" @selected($filters['status'] === 'workshop')>متعطلة بالورش</option>
                        <option value="no_driver" @selected($filters['status'] === 'no_driver')>بدون سائق</option>
                        <option value="idle" @selected($filters['status'] === 'idle')>متوقفة / أخرى</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="flex-1 rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-black text-white hover:bg-sky-800 transition cursor-pointer"
                    >
                        بحث
                    </button>
                    @if ($hasFilters)
                        <a
                            href="{{ route('badoun-mining.index') }}"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100 transition"
                        >
                            مسح
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Detailed Per-Unit Separated Tables --}}
        @forelse ($groupedUnits as $unitGroup)
            @php
                $meta = $unitGroup['meta'];
                $rows = $unitGroup['rows'];
            @endphp
            <section class="overflow-hidden rounded-2xl border border-sky-200/90 bg-white shadow-[0_2px_10px_-3px_rgba(15,23,42,0.08)]">
                {{-- Unit Section Header --}}
                <div class="flex flex-col gap-2 border-b border-sky-300/60 bg-gradient-to-l from-slate-900 via-sky-900 to-sky-800 px-4 py-3 text-white sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-sky-200 ring-1 ring-white/25 font-black text-sm">
                            {{ count($rows) }}
                        </span>
                        <div>
                            <h3 class="text-lg sm:text-xl font-black tracking-tight text-white">
                                {{ $meta['name'] }}
                            </h3>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs font-black">
                        <span class="rounded-lg bg-emerald-500/20 px-2.5 py-1 text-emerald-200 ring-1 ring-emerald-400/30">
                            عاملة: {{ $meta['working'] }}
                        </span>
                        <span class="rounded-lg bg-red-500/20 px-2.5 py-1 text-red-200 ring-1 ring-red-400/30">
                            بالورشة: {{ $meta['workshop'] }}
                        </span>
                        <span class="rounded-lg bg-sky-400/20 px-2.5 py-1 text-sky-100 ring-1 ring-sky-300/30">
                            سائقين: {{ $meta['with_driver'] }}
                        </span>
                        <span class="rounded-lg bg-white/15 px-2.5 py-1 text-white ring-1 ring-white/25">
                            جاهزية: {{ $meta['readiness'] }}%
                        </span>
                    </div>
                </div>

                {{-- Unit Equipment + Driver + Workshop Breakdown Ruled Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] border-collapse text-right">
                        <thead>
                            <tr class="bg-[#e8f1fb] text-xs sm:text-sm font-black text-slate-950">
                                <th class="w-12 border border-sky-200 px-3 py-3 text-center">م</th>
                                <th class="border border-sky-200 px-3 py-3 text-center">كود المعدة</th>
                                <th class="border border-sky-200 px-3 py-3">نوع المعدة</th>
                                <th class="border border-sky-200 px-3 py-3 text-center">حالة التشغيل</th>
                                <th class="border border-sky-200 px-3 py-3">السائق</th>
                                <th class="border border-sky-200 px-3 py-3 text-center">الرقم الوظيفي</th>
                                <th class="border border-sky-200 px-3 py-3">موقف الورش</th>
                                <th class="w-28 border border-sky-200 px-3 py-3 text-center">أيام التوقف</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            @foreach ($rows as $rowIdx => $row)
                                @php
                                    $statusBadgeClass = match ($row['status_bucket']) {
                                        'working' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                        'workshop' => 'bg-red-50 text-red-700 ring-red-200',
                                        'no_driver' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                        default => 'bg-slate-100 text-slate-700 ring-slate-200',
                                    };
                                    $hasActiveBreakdown = $row['breakdown'] && $row['breakdown']['is_active'];
                                    $stoppageDays = $hasActiveBreakdown ? $row['breakdown']['days_in_workshop'] : null;
                                @endphp
                                <tr class="even:bg-sky-50/25 hover:bg-sky-50/60 transition-colors">
                                    <td class="border border-sky-200/80 px-3 py-2.5 text-center font-black text-slate-600 tabular-nums">
                                        {{ $rowIdx + 1 }}
                                    </td>
                                    <td class="whitespace-nowrap border border-sky-200/80 px-3 py-2.5 text-center">
                                        <a
                                            href="{{ route('equipment-distributions.index', ['search' => $row['equipment_code']]) }}"
                                            title="فتح في توزيعة المعدات"
                                            class="inline-flex items-center justify-center rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-xs font-black text-white hover:bg-sky-700 transition"
                                        >
                                            {{ $row['equipment_code'] }}
                                        </a>
                                    </td>
                                    <td class="border border-sky-200/80 px-3 py-2.5 font-black text-slate-950">
                                        {{ $row['equipment_type'] }}
                                    </td>
                                    <td class="whitespace-nowrap border border-sky-200/80 px-3 py-2.5 text-center">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-black ring-1 {{ $statusBadgeClass }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $row['status_bucket'] === 'working' ? 'bg-emerald-500' : ($row['status_bucket'] === 'workshop' ? 'bg-red-500' : 'bg-amber-500') }}"></span>
                                            {{ $row['equipment_status'] }}
                                        </span>
                                    </td>
                                    <td class="border border-sky-200/80 px-3 py-2.5">
                                        @if ($row['driver'])
                                            <a
                                                href="{{ route('drivers.index', ['search' => $row['driver']['name']]) }}"
                                                class="inline-flex items-center gap-1 font-black text-slate-950 hover:text-sky-700 transition"
                                            >
                                                <span>{{ $row['driver']['name'] }}</span>
                                                <span class="text-xs text-sky-600">↗</span>
                                            </a>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-black text-amber-800 ring-1 ring-amber-200">
                                                بدون سائق
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap border border-sky-200/80 px-3 py-2.5 text-center font-mono text-sm font-black text-slate-900 tabular-nums">
                                        {{ ($row['driver'] && $row['driver']['employee_id'] !== '') ? $row['driver']['employee_id'] : '—' }}
                                    </td>
                                    <td class="border border-sky-200/80 px-3 py-2.5">
                                        @if ($hasActiveBreakdown)
                                            <a
                                                href="{{ route('equipment-breakdowns.index', ['search' => $row['equipment_code']]) }}"
                                                class="block rounded-xl border border-red-200 bg-red-50/70 px-2.5 py-1.5 hover:bg-red-100/70 transition"
                                            >
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="text-xs font-black text-red-700">
                                                        {{ $row['breakdown']['workshop_name'] !== '' ? $row['breakdown']['workshop_name'] : 'متعطلة بالورشة' }}
                                                    </span>
                                                    @if ($row['breakdown']['workshop_status'] !== '')
                                                        <span class="rounded bg-white px-1.5 py-0.5 text-[11px] font-extrabold text-red-800 ring-1 ring-red-200">
                                                            {{ $row['breakdown']['workshop_status'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if ($row['breakdown']['fault_description'] !== '')
                                                    <p class="mt-0.5 text-xs font-bold text-slate-800 line-clamp-2">
                                                        {{ $row['breakdown']['fault_description'] }}
                                                    </p>
                                                @endif
                                            </a>
                                        @elseif ($row['is_workshop'])
                                            <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-black text-red-700 ring-1 ring-red-200">
                                                متعطلة بالورشة
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-black text-emerald-700 ring-1 ring-emerald-200">
                                                سليمة
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap border border-sky-200/80 px-3 py-2.5 text-center">
                                        @if ($stoppageDays !== null)
                                            <span class="inline-flex items-center justify-center rounded-full bg-red-600 px-2.5 py-1 text-xs font-black text-white tabular-nums shadow-2xs">
                                                {{ $stoppageDays }} يوم
                                            </span>
                                        @else
                                            <span class="font-bold text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-sky-200 bg-white p-10 text-center shadow-xs">
                <p class="text-base font-black text-slate-800">لا توجد معدات مطابقة لمعايير البحث الحالية.</p>
                @if ($hasFilters)
                    <a
                        href="{{ route('badoun-mining.index') }}"
                        class="mt-3 inline-flex items-center rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white hover:bg-sky-800 transition"
                    >
                        إعادة عرض جميع الوحدات الإنتاجية
                    </a>
                @endif
            </div>
        @endforelse
    </div>
@endsection

