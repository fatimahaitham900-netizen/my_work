@extends('layouts.app')

@section('title', 'السائقين والورش')
@section('page_title', 'السائقين والورش')
@section('page_subtitle', 'بيانات السائقين وكادر الورش والرواتب والمهن والجنسيات مع ربط تلقائي للفرع والموقع من توزيعة المعدات')

@section('content')
    @php
        $currentView = $activeView ?? 'table';
        $isWorkshopStaff = $currentView === 'workshop_staff';
        $isOnLeaveDrivers = $currentView === 'on_leave_drivers';
        $currentStaffCategory = match (true) {
            $isWorkshopStaff => \App\Models\Driver::CATEGORY_WORKSHOP_STAFF,
            $isOnLeaveDrivers => \App\Models\Driver::CATEGORY_ON_LEAVE_DRIVER,
            default => \App\Models\Driver::CATEGORY_DRIVER,
        };
        $moduleConfig = [
            'baseUrl' => url('/drivers'),
            'storeUrl' => route('drivers.store'),
            'exportBaseUrl' => route('drivers.export'),
            'initialExportUrl' => route('drivers.export', array_filter(array_merge($filters, ['view' => $currentView]))),
            'initialFilters' => [
                'view' => $currentView,
                'search' => $filters['search'] ?? '',
                'equipment_type' => $filters['equipment_type'] ?? '',
                'branch' => $filters['branch'] ?? '',
                'site_location' => $filters['site_location'] ?? '',
                'job_title' => $filters['job_title'] ?? '',
                'nationality' => $filters['nationality'] ?? '',
                'sponsor' => $filters['sponsor'] ?? '',
                'sponsorship_type' => $filters['sponsorship_type'] ?? '',
                'duty_state' => $filters['duty_state'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'defaultFilters' => [
                'view' => $currentView,
                'search' => '',
                'equipment_type' => '',
                'branch' => '',
                'site_location' => '',
                'job_title' => '',
                'nationality' => '',
                'sponsor' => '',
                'sponsorship_type' => '',
                'duty_state' => '',
                'status' => '',
            ],
            'initialKpis' => $kpis,
            'defaultForm' => [
                'staff_category' => $currentStaffCategory,
                'equipment_code' => '',
                'branch' => '',
                'site_location' => '',
                'driver_name' => '',
                'employee_id' => '',
                'job_title' => '',
                'nationality' => '',
                'salary' => '0',
                'sponsor' => $isWorkshopStaff ? '' : 'كفاله شركة',
                'status' => 'نشط',
                'notes' => '',
            ],
        ];
    @endphp

    <div x-data="fleetModuleManager(@js($moduleConfig))" class="space-y-5">
        {{-- View Switcher Cards: جدول السائقين | معادلة احتياج السائقين | ملخص السائقين | ملخص حسب نوع المعدة | كادر الورش | السائقين المجازين --}}
        <section data-page-cards class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <a
                href="{{ route('drivers.index', array_merge(request()->except('view', 'page'), ['view' => 'table'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'table' ? 'border-slate-950 bg-slate-950 text-white shadow-lg ring-4 ring-slate-950/15' : 'border-slate-300 bg-white text-slate-900 shadow-xs hover:border-slate-900 hover:bg-slate-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'table' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-900 group-hover:bg-slate-900 group-hover:text-white transition-colors' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm sm:text-base font-black leading-tight">جدول السائقين</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'table' ? 'text-slate-300' : 'text-slate-500' }}">مربوط تلقائياً بتوزيعة المعدات</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3 py-2 text-center {{ $currentView === 'table' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-950' }}">
                    <p class="text-xl sm:text-2xl font-black tabular-nums leading-none">{{ number_format((int) ($kpis['total'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'table' ? 'text-slate-200' : 'text-slate-500' }}">سائق</p>
                </div>
            </a>

            <a
                href="{{ route('drivers.index', ['view' => 'driver_need_equation']) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'driver_need_equation' ? 'border-indigo-900 bg-gradient-to-br from-indigo-900 to-sky-800 text-white shadow-lg ring-4 ring-indigo-700/20' : 'border-indigo-300 bg-indigo-50/50 text-slate-900 shadow-xs hover:border-indigo-700 hover:bg-indigo-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'driver_need_equation' ? 'bg-white/15 text-white' : 'bg-indigo-100 text-indigo-800 group-hover:bg-indigo-800 group-hover:text-white transition-colors' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm sm:text-base font-black leading-tight">معادلة احتياج السائقين</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'driver_need_equation' ? 'text-indigo-100' : 'text-indigo-900/75' }}">توفر السائقين والشواغر حسب النوع</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3 py-2 text-center {{ $currentView === 'driver_need_equation' ? 'bg-white/15 text-white' : 'bg-indigo-100 text-indigo-900' }}">
                    <p class="text-lg sm:text-xl font-black tabular-nums leading-none">{{ number_format((float) ($driverNeedEquation['overall_coverage_rate'] ?? 0), 1) }}%</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'driver_need_equation' ? 'text-indigo-100' : 'text-indigo-800' }}">{{ number_format((int) ($driverNeedEquation['types_count'] ?? 0)) }} نوع</p>
                </div>
            </a>

            <a
                href="{{ route('drivers.index', array_merge(request()->except('view', 'page'), ['view' => 'summary'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 sm:p-5 transition-all {{ $currentView === 'summary' ? 'border-emerald-800 bg-emerald-700 text-white shadow-lg ring-4 ring-emerald-700/15' : 'border-emerald-300 bg-emerald-50/40 text-slate-900 shadow-xs hover:border-emerald-700 hover:bg-emerald-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'summary' ? 'bg-white/15 text-white' : 'bg-emerald-100 text-emerald-800 group-hover:bg-emerald-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base sm:text-lg font-black leading-tight">ملخص السائقين</p>
                        <p class="mt-1 text-xs font-bold {{ $currentView === 'summary' ? 'text-emerald-100' : 'text-emerald-900/75' }}">حسب الفرع والجنسية والكفالة والمهنة</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'summary' ? 'bg-white/15 text-white' : 'bg-emerald-100 text-emerald-900' }}">
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none">{{ number_format(count($options['branches'] ?? [])) }}</p>
                    <p class="mt-1 text-[11px] font-extrabold {{ $currentView === 'summary' ? 'text-emerald-100' : 'text-emerald-800' }}">فرع</p>
                </div>
            </a>

            <a
                href="{{ route('drivers.index', array_merge(request()->except('view', 'page'), ['view' => 'equipment_type_summary'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 sm:p-5 transition-all {{ $currentView === 'equipment_type_summary' ? 'border-sky-800 bg-sky-700 text-white shadow-lg ring-4 ring-sky-700/15' : 'border-sky-300 bg-sky-50/40 text-slate-900 shadow-xs hover:border-sky-700 hover:bg-sky-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'equipment_type_summary' ? 'bg-white/15 text-white' : 'bg-sky-100 text-sky-800 group-hover:bg-sky-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base sm:text-lg font-black leading-tight">ملخص السائقين حسب نوع المعدة</p>
                        <p class="mt-1 text-xs font-bold {{ $currentView === 'equipment_type_summary' ? 'text-sky-100' : 'text-sky-900/75' }}">توزيع السائقين والرواتب على أنواع المعدات</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'equipment_type_summary' ? 'bg-white/15 text-white' : 'bg-sky-100 text-sky-900' }}">
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none">{{ number_format(count($summary['by_equipment_type'] ?? [])) }}</p>
                    <p class="mt-1 text-[11px] font-extrabold {{ $currentView === 'equipment_type_summary' ? 'text-sky-100' : 'text-sky-800' }}">نوع معدة</p>
                </div>
            </a>

            <a
                href="{{ route('drivers.index', ['view' => 'workshop_staff']) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 sm:p-5 transition-all {{ $isWorkshopStaff ? 'border-amber-700 bg-amber-600 text-white shadow-lg ring-4 ring-amber-600/20' : 'border-amber-300 bg-amber-50/40 text-slate-900 shadow-xs hover:border-amber-600 hover:bg-amber-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $isWorkshopStaff ? 'bg-white/15 text-white' : 'bg-amber-100 text-amber-800 group-hover:bg-amber-600 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base sm:text-lg font-black leading-tight">كادر الورش</p>
                        <p class="mt-1 text-xs font-bold {{ $isWorkshopStaff ? 'text-amber-100' : 'text-amber-900/75' }}">فنيي وميكانيكيي الورش والرواتب والحالة</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $isWorkshopStaff ? 'bg-white/15 text-white' : 'bg-amber-100 text-amber-900' }}">
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none">{{ number_format((int) ($kpis['workshop_staff_total'] ?? 0)) }}</p>
                    <p class="mt-1 text-[11px] font-extrabold {{ $isWorkshopStaff ? 'text-amber-100' : 'text-amber-800' }}">فني</p>
                </div>
            </a>

            <a
                href="{{ route('drivers.index', ['view' => 'on_leave_drivers']) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 sm:p-5 transition-all {{ $isOnLeaveDrivers ? 'border-rose-800 bg-rose-700 text-white shadow-lg ring-4 ring-rose-700/20' : 'border-rose-300 bg-rose-50/40 text-slate-900 shadow-xs hover:border-rose-700 hover:bg-rose-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $isOnLeaveDrivers ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-800 group-hover:bg-rose-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base sm:text-lg font-black leading-tight">السائقين المجازين</p>
                        <p class="mt-1 text-xs font-bold {{ $isOnLeaveDrivers ? 'text-rose-100' : 'text-rose-900/75' }}">اسم السائق، الرقم الوظيفي، المهنة، والفرع</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $isOnLeaveDrivers ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-900' }}">
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none">{{ number_format((int) ($kpis['on_leave_drivers_total'] ?? 0)) }}</p>
                    <p class="mt-1 text-[11px] font-extrabold {{ $isOnLeaveDrivers ? 'text-rose-100' : 'text-rose-800' }}">مجاز</p>
                </div>
            </a>
        </section>

        {{-- Action & Filter Toolbar (hidden on standalone driver_need_equation view) --}}
        @if ($currentView !== 'driver_need_equation')
        <x-module.toolbar
            :search-placeholder="$isOnLeaveDrivers ? 'ابحث باسم السائق المجاز، الرقم الوظيفي، المهنة، أو الفرع...' : ($isWorkshopStaff ? 'ابحث بالاسم، الرقم الوظيفي، الجنسية، المهنة، الفرع (الورشة)، أو الحالة...' : 'ابحث بكود المعدة، اسم السائق، الرقم الوظيفي، المهنة، الجنسية، الفرع، أو الموقع...')"
            :create-model="\App\Models\Driver::class"
            :create-label="$isOnLeaveDrivers ? 'إضافة سائق مجاز' : ($isWorkshopStaff ? 'إضافة موظف ورشة' : 'إضافة سائق جديد')"
            :show-import-purge="true"
        >
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ $isWorkshopStaff ? 'الفرع / الورشة' : 'الفرع' }}</label>
                <select x-model="filters.branch" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">{{ $isWorkshopStaff ? 'جميع الورش والفروع' : 'جميع الفروع' }}</option>
                    @foreach ($options['branches'] as $branch)
                        <option value="{{ $branch }}">{{ $branch }}</option>
                    @endforeach
                </select>
            </div>

            @if (! $isWorkshopStaff && ! $isOnLeaveDrivers)
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">الموقع</label>
                    <select x-model="filters.site_location" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                        <option value="">جميع المواقع</option>
                        @foreach ($options['site_locations'] as $loc)
                            <option value="{{ $loc }}">{{ $loc }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">المهنة</label>
                <select x-model="filters.job_title" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع المهن</option>
                    @foreach ($options['job_titles'] as $job)
                        <option value="{{ $job }}">{{ $job }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الجنسية</label>
                <select x-model="filters.nationality" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الجنسيات</option>
                    @foreach ($options['nationalities'] as $nat)
                        <option value="{{ $nat }}">{{ $nat }}</option>
                    @endforeach
                </select>
            </div>

            @if ($isWorkshopStaff)
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">الحالة</label>
                    <select x-model="filters.status" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                        <option value="">جميع الحالات</option>
                        @foreach ($options['statuses'] ?? [] as $st)
                            <option value="{{ $st }}">{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">الكفيل</label>
                    <select x-model="filters.sponsor" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                        <option value="">جميع الكفلاء</option>
                        @foreach ($options['sponsors'] as $sponsor)
                            <option value="{{ $sponsor }}">{{ $sponsor }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </x-module.toolbar>
        @endif

        @if ($errors->has('file'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3.5 text-sm font-bold text-rose-900">
                {{ $errors->first('file') }}
            </div>
        @endif

        {{-- Active Dashboard / Equation Filter Banner --}}
        <div
            x-show="filters.sponsorship_type !== '' || filters.duty_state !== '' || filters.equipment_type !== ''"
            x-cloak
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-purple-300 bg-purple-50/80 px-4 py-3 text-sm font-black text-purple-950"
        >
            <div class="flex items-center gap-2">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-purple-600"></span>
                <span x-show="filters.equipment_type !== ''">تصفية نشطة (معادلة احتياج السائقين): سائقو نوع المعدة «<span x-text="filters.equipment_type"></span>» فقط</span>
                <span x-show="filters.sponsorship_type === 'external'">تصفية نشطة: السائقون على رأس العمل — عمالة خارجية فقط</span>
                <span x-show="filters.sponsorship_type === 'company'">تصفية نشطة: السائقون على رأس العمل — كفالة الشركة فقط</span>
                <span x-show="filters.duty_state === 'on_leave'">تصفية نشطة: عمالة الورش — المجازون فقط</span>
                <span x-show="filters.duty_state === 'on_duty'">تصفية نشطة: عمالة الورش — على رأس العمل فقط</span>
            </div>
            <div class="flex items-center gap-2">
                <a
                    x-show="filters.equipment_type !== ''"
                    href="{{ route('drivers.index', ['view' => 'driver_need_equation']) }}"
                    class="rounded-xl border border-indigo-300 bg-white px-3 py-1.5 text-xs font-black text-indigo-900 hover:bg-indigo-700 hover:text-white transition"
                >
                    العودة لمعادلة احتياج السائقين
                </a>
                <button
                    type="button"
                    @click="filters.sponsorship_type = ''; filters.duty_state = ''; filters.equipment_type = ''; applyFilters();"
                    class="rounded-xl border border-purple-300 bg-white px-3 py-1.5 text-xs font-black text-purple-900 hover:bg-purple-700 hover:text-white transition cursor-pointer"
                >
                    إلغاء الفلتر وعرض الجميع
                </button>
            </div>
        </div>

        {{-- Main Table / Summary Container --}}
        <section class="relative overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
            <div x-show="loading" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white/75 backdrop-blur-xs">
                <div class="flex items-center gap-2.5 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow-lg">
                    <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                    <span>جاري تحديث البيانات...</span>
                </div>
            </div>

            <div x-ref="tableContainer" @click="handleTableClick($event)">
                @if ($currentView === 'driver_need_equation')
                    @include('modules.drivers._driver_need_equation', ['equation' => $driverNeedEquation])
                @elseif ($currentView === 'summary')
                    @include('modules.drivers._summary', ['summary' => $summary])
                @elseif ($currentView === 'equipment_type_summary')
                    @include('modules.drivers._equipment_type_summary', ['summary' => $summary])
                @elseif ($isWorkshopStaff)
                    @include('modules.drivers._workshop_staff_table', [
                        'records' => $records,
                        'filteredSalaryTotal' => $filteredSalaryTotal,
                        'kpis' => $kpis,
                        'workshopSummary' => $workshopSummary ?? null,
                    ])
                @elseif ($isOnLeaveDrivers)
                    @include('modules.drivers._on_leave_table', [
                        'records' => $records,
                    ])
                @else
                    @include('modules.drivers._table', ['records' => $records, 'filteredSalaryTotal' => $filteredSalaryTotal])
                @endif
            </div>
        </section>

        {{-- Create / Edit Drawer --}}
        <x-module.drawer
            :create-title="$isOnLeaveDrivers ? 'إضافة سائق مجاز' : ($isWorkshopStaff ? 'إضافة موظف في كادر الورش' : 'إضافة سائق جديد')"
            :edit-title="$isOnLeaveDrivers ? 'تعديل بيانات السائق المجاز' : ($isWorkshopStaff ? 'تعديل بيانات كادر الورشة' : 'تعديل بيانات السائق')"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @if (! $isWorkshopStaff && ! $isOnLeaveDrivers)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">كود المعدة</label>
                        <input type="text" x-model="form.equipment_code" dir="ltr" placeholder="مثال: AP_000008" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ $isWorkshopStaff ? 'الاسم' : 'اسم السائق' }} <span class="text-rose-600">*</span></label>
                    <input type="text" x-model="form.driver_name" required placeholder="الاسم الكامل" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">الرقم الوظيفي</label>
                    <input type="text" x-model="form.employee_id" dir="ltr" placeholder="مثال: 2521" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                @if (! $isOnLeaveDrivers)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">الجنسية</label>
                        <input type="text" x-model="form.nationality" placeholder="مثال: India / Egypt / Pakistan / Yemen" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">المهنة</label>
                    <input type="text" x-model="form.job_title" placeholder="{{ $isWorkshopStaff ? 'مثال: ميكانيكي ديزل / كهربائي معدات / سمكري' : 'مثال: سائق قلاب / سائق حفار' }}" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                @if (! $isOnLeaveDrivers)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ $isWorkshopStaff ? 'الراتب الإجمالي' : 'الراتب' }}</label>
                        <input type="number" step="0.01" min="0" x-model="form.salary" placeholder="3358" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm tabular-nums focus:border-slate-900 focus:outline-none">
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">{{ $isOnLeaveDrivers ? 'الفرع' : ($isWorkshopStaff ? 'الفرع (الورشة)' : 'الفرع (يُسحب تلقائياً من توزيعة المعدات)') }}</label>
                    <input type="text" x-model="form.branch" placeholder="{{ $isOnLeaveDrivers ? 'مثال: الرياض / نجران / مكة' : ($isWorkshopStaff ? 'مثال: ورشة المدينة الدار / ورشة الحائر الرياض' : 'يُترك فارغاً للربط التلقائي') }}" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                </div>
                @if ($isWorkshopStaff)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">الحالة</label>
                        <input type="text" x-model="form.status" placeholder="نشط" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    </div>
                @elseif (! $isOnLeaveDrivers)
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">الكفيل</label>
                        <input type="text" x-model="form.sponsor" placeholder="كفاله شركة" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">الموقع (يُسحب تلقائياً من توزيعة المعدات)</label>
                        <input type="text" x-model="form.site_location" placeholder="يُترك فارغاً للربط التلقائي" class="block w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none">
                    </div>
                @endif
            </div>
        </x-module.drawer>

        <x-module.import-modal
            :action="route('drivers.import.direct')"
            :template-url="route('drivers.import.template')"
            :title="$isOnLeaveDrivers ? 'استيراد ملف السائقين المجازين' : ($isWorkshopStaff ? 'استيراد ملف كادر الورش' : 'استيراد ملف السائقين')"
            :hidden-fields="['staff_category' => $currentStaffCategory]"
        />

        <x-module.purge-modal
            :action="route('drivers.purge-all')"
            :module-name="$isOnLeaveDrivers ? 'السائقين المجازين' : ($isWorkshopStaff ? 'كادر الورش' : 'السائقين')"
            :hidden-fields="['staff_category' => $currentStaffCategory]"
        />
    </div>
@endsection

