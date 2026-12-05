@extends('layouts.app')

@section('title', 'إصلاح المعدات والسيارات')
@section('page_title', 'إصلاح المعدات والسيارات')
@section('page_subtitle', 'سجل إصلاحات المعدات والسيارات لجميع الأشهر والمعدات الأكثر عطلاً والأعطال المتكررة والتقارير الفنية وإصلاح الأعطال الثقيلة')

@section('content')
    @php
        $currentView = $activeView ?? 'list';
        $filterParams = array_filter([
            'view' => $currentView,
            'search' => $filters['search'] ?? '',
            'report_month' => $filters['report_month'] ?? '',
            'branch' => $filters['branch'] ?? '',
            'site_location' => $filters['site_location'] ?? '',
            'fault_category' => $filters['fault_category'] ?? '',
            'equipment_code' => $filters['equipment_code'] ?? '',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        $moduleConfig = [
            'baseUrl' => url('/equipment-repairs'),
            'storeUrl' => route('equipment-repairs.store'),
            'exportBaseUrl' => route('equipment-repairs.export'),
            'initialExportUrl' => route('equipment-repairs.export', $filterParams),
            'initialFilters' => [
                'view' => $currentView,
                'search' => $filters['search'] ?? '',
                'report_month' => $filters['report_month'] ?? '',
                'branch' => $filters['branch'] ?? '',
                'site_location' => $filters['site_location'] ?? '',
                'fault_category' => $filters['fault_category'] ?? '',
                'equipment_code' => $filters['equipment_code'] ?? '',
            ],
            'defaultFilters' => [
                'view' => $currentView,
                'search' => '',
                'report_month' => '',
                'branch' => '',
                'site_location' => '',
                'fault_category' => '',
                'equipment_code' => '',
            ],
            'initialKpis' => $kpis,
            'defaultForm' => [
                'branch' => '',
                'site_location' => '',
                'equipment_code' => '',
                'reported_at' => now()->format('Y-m-d\TH:i'),
                'report_month' => ($filters['report_month'] ?? '') ?: '2026-11',
                'repair_cost' => '0',
                'fault_category' => '',
                'repair_report' => '',
            ],
        ];
    @endphp

    <div x-data="fleetModuleManager(@js($moduleConfig))" class="space-y-5">
        {{-- View Switcher Cards: سجل الإصلاحات | المعدات الأكثر عطلاً | الأعطال المتكررة | التقارير الفنية | الأعطال الثقيلة --}}
        <section data-page-cards class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <a
                href="{{ route('equipment-repairs.index', array_merge(request()->except('view', 'page'), ['view' => 'list'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'list' ? 'border-slate-950 bg-slate-950 text-white shadow-lg ring-4 ring-slate-950/15' : 'border-slate-300 bg-white text-slate-900 shadow-xs hover:border-slate-900 hover:bg-slate-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'list' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-900 group-hover:bg-slate-900 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">سجل الإصلاحات الكامل</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'list' ? 'text-slate-300' : 'text-slate-500' }}">كشف جميع الأشهر الشامل</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'list' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-950' }}">
                    <p class="text-2xl font-black tabular-nums leading-none" x-text="kpis.total">{{ number_format((int) ($kpis['total'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'list' ? 'text-slate-200' : 'text-slate-500' }}">بلاغ</p>
                </div>
            </a>

            <a
                href="{{ route('equipment-repairs.index', array_merge(request()->except('view', 'page'), ['view' => 'top_equipment'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'top_equipment' ? 'border-rose-900 bg-rose-800 text-white shadow-lg ring-4 ring-rose-800/15' : 'border-rose-300 bg-rose-50/40 text-slate-900 shadow-xs hover:border-rose-700 hover:bg-rose-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'top_equipment' ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-800 group-hover:bg-rose-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">المعدات الأكثر عطلاً</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'top_equipment' ? 'text-rose-100' : 'text-rose-900/75' }}">المعدات المتكرر دخولها للورشة</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'top_equipment' ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none">{{ number_format((int) ($kpis['repeat_equipment_count'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'top_equipment' ? 'text-rose-100' : 'text-rose-800' }}">متكررة</p>
                </div>
            </a>

            <a
                href="{{ route('equipment-repairs.index', array_merge(request()->except('view', 'page'), ['view' => 'recurring_faults'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'recurring_faults' ? 'border-amber-800 bg-amber-700 text-white shadow-lg ring-4 ring-amber-700/15' : 'border-amber-300 bg-amber-50/40 text-slate-900 shadow-xs hover:border-amber-700 hover:bg-amber-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'recurring_faults' ? 'bg-white/15 text-white' : 'bg-amber-100 text-amber-800 group-hover:bg-amber-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">الأعطال المتكررة</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'recurring_faults' ? 'text-amber-100' : 'text-amber-900/75' }}">تصنيف الأعطال المتكررة ونسبها</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'recurring_faults' ? 'bg-white/15 text-white' : 'bg-amber-100 text-amber-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none">{{ count($recurringFaults['categories'] ?? []) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'recurring_faults' ? 'text-amber-100' : 'text-amber-800' }}">تصنيف</p>
                </div>
            </a>

            <a
                href="{{ route('equipment-repairs.index', array_merge(request()->except('view', 'page'), ['view' => 'technical_reports'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'technical_reports' ? 'border-emerald-900 bg-emerald-800 text-white shadow-lg ring-4 ring-emerald-800/15' : 'border-emerald-300 bg-emerald-50/40 text-slate-900 shadow-xs hover:border-emerald-700 hover:bg-emerald-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'technical_reports' ? 'bg-white/15 text-white' : 'bg-emerald-100 text-emerald-800 group-hover:bg-emerald-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">التقارير الفنية</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'technical_reports' ? 'text-emerald-100' : 'text-emerald-900/75' }}">التحليل الهندسي والفني والتوصيات</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'technical_reports' ? 'bg-white/15 text-white' : 'bg-emerald-100 text-emerald-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none">{{ count($technicalReport['by_branch'] ?? []) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'technical_reports' ? 'text-emerald-100' : 'text-emerald-800' }}">فرع</p>
                </div>
            </a>

            <a
                href="{{ route('equipment-repairs.index', array_merge(request()->except('view', 'page'), ['view' => 'heavy_faults'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'heavy_faults' ? 'border-indigo-900 bg-indigo-800 text-white shadow-lg ring-4 ring-indigo-800/15' : 'border-indigo-300 bg-indigo-50/40 text-slate-900 shadow-xs hover:border-indigo-700 hover:bg-indigo-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'heavy_faults' ? 'bg-white/15 text-white' : 'bg-indigo-100 text-indigo-800 group-hover:bg-indigo-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">إصلاح الأعطال الثقيلة</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'heavy_faults' ? 'text-indigo-100' : 'text-indigo-900/75' }}">عمرات وتوضيب المكائن والجيرات</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'heavy_faults' ? 'bg-white/15 text-white' : 'bg-indigo-100 text-indigo-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none">{{ count($heavyFaults['rows'] ?? []) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'heavy_faults' ? 'text-indigo-100' : 'text-indigo-800' }}">معدة</p>
                </div>
            </a>
        </section>

        {{-- Action & Filter Toolbar --}}
        <x-module.toolbar
            search-placeholder="ابحث بكود المعدة/السيارة، الفرع، الموقع، تصنيف العطل، أو تقرير الإصلاح..."
            :create-model="\App\Models\EquipmentRepair::class"
            create-label="إضافة سجل إصلاح"
            :show-import-purge="true"
        >
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الشهر</label>
                <select x-model="filters.report_month" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الأشهر</option>
                    @foreach ($options['report_months'] ?? [] as $month)
                        <option value="{{ $month }}">{{ \App\Models\EquipmentRepair::monthLabel($month) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الفرع</label>
                <select x-model="filters.branch" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الفروع</option>
                    @foreach ($options['branches'] as $branch)
                        <option value="{{ $branch }}">{{ $branch }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الموقع</label>
                <select x-model="filters.site_location" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع المواقع</option>
                    @foreach ($options['site_locations'] as $loc)
                        <option value="{{ $loc }}">{{ $loc }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">تصنيف العطل</label>
                <select x-model="filters.fault_category" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع التصنيفات</option>
                    @foreach ($options['fault_categories'] as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الكود</label>
                <select x-model="filters.equipment_code" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none" dir="ltr">
                    <option value="">جميع الأكواد</option>
                    @foreach ($options['equipment_codes'] as $code)
                        <option value="{{ $code }}">{{ $code }}</option>
                    @endforeach
                </select>
            </div>
        </x-module.toolbar>

        @if (session('status'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-bold text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->has('file'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3.5 text-sm font-bold text-rose-900">
                {{ $errors->first('file') }}
            </div>
        @endif

        {{-- Main View Content --}}
        <section class="relative overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
            <div x-show="loading" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white/75 backdrop-blur-xs">
                <div class="flex items-center gap-2.5 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow-lg">
                    <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                    <span>جاري تحديث البيانات...</span>
                </div>
            </div>

            <div x-ref="tableContainer" @click="handleTableClick($event)">
                @if ($currentView === 'top_equipment')
                    @include('modules.equipment-repairs._top_equipment', ['topEquipment' => $topEquipment, 'filters' => $filters])
                @elseif ($currentView === 'recurring_faults')
                    @include('modules.equipment-repairs._recurring_faults', ['recurringFaults' => $recurringFaults, 'filters' => $filters])
                @elseif ($currentView === 'technical_reports')
                    @include('modules.equipment-repairs._technical_reports', ['technicalReport' => $technicalReport, 'filters' => $filters])
                @elseif ($currentView === 'heavy_faults')
                    @include('modules.equipment-repairs._heavy_faults', ['heavyFaults' => $heavyFaults, 'filters' => $filters])
                @else
                    @include('modules.equipment-repairs._table', ['records' => $records])
                @endif
            </div>
        </section>

        {{-- Create / Edit Drawer --}}
        <x-module.drawer create-title="إضافة سجل إصلاح معدة / سيارة" edit-title="تعديل سجل الإصلاح">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">كود المعدة / السيارة</label>
                    <input type="text" x-model="form.equipment_code" dir="ltr" placeholder="مثال: TR_000075" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">الفرع</label>
                    <input type="text" x-model="form.branch" placeholder="مثال: فرع نجران / فرع حائل" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">الموقع</label>
                    <input type="text" x-model="form.site_location" placeholder="مثال: الورشة المركزية بنجران" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">الشهر</label>
                    <select x-model="form.report_month" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        @foreach (collect(['2026-08', '2026-09', '2026-10', '2026-11', '2026-12'])->merge($options['report_months'] ?? [])->unique()->sort()->values() as $monthOpt)
                            <option value="{{ $monthOpt }}">{{ \App\Models\EquipmentRepair::monthLabel($monthOpt) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">تاريخ الإصلاح</label>
                    <input type="datetime-local" x-model="form.reported_at" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">تقرير الإصلاح</label>
                    <textarea x-model="form.repair_report" rows="3" placeholder="تفاصيل العطل والإصلاح المنفذ..." class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"></textarea>
                </div>
            </div>
        </x-module.drawer>

        <x-module.import-modal
            :action="route('equipment-repairs.import.direct')"
            :template-url="route('equipment-repairs.import.template')"
            title="استيراد كشف إصلاح المعدات والسيارات"
        />

        <x-module.purge-modal
            :action="route('equipment-repairs.purge-all')"
            module-name="سجل إصلاح المعدات والسيارات"
        />
    </div>
@endsection

