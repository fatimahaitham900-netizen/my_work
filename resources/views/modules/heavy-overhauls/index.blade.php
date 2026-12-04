@extends('layouts.app')

@section('title', 'عمرات المكائن والجيرات (الأعطال الثقيلة)')
@section('page_title', 'عمرات المكائن وتوضيب الجيرات (الأعطال الثقيلة)')
@section('page_subtitle', 'متابعة شاملة للأعطال الثقيلة وعمرات المكائن والمحركات وتوضيب الجيرات بالورش وسجل الإصلاح (أكتوبر ونوفمبر 2026)')

@section('content')
    @php
        $currentView = $activeView ?? 'all';
        $filterParams = array_filter([
            'view' => $currentView,
            'search' => $filters['search'] ?? '',
            'category' => $filters['category'] ?? '',
            'workshop' => $filters['workshop'] ?? '',
            'report_month' => $filters['report_month'] ?? '',
            'equipment_code' => $filters['equipment_code'] ?? '',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        $moduleConfig = [
            'baseUrl' => url('/heavy-overhauls'),
            'storeUrl' => '',
            'exportBaseUrl' => route('heavy-overhauls.export'),
            'initialExportUrl' => route('heavy-overhauls.export', $filterParams),
            'initialFilters' => [
                'view' => $currentView,
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'workshop' => $filters['workshop'] ?? '',
                'report_month' => $filters['report_month'] ?? '',
                'equipment_code' => $filters['equipment_code'] ?? '',
            ],
            'defaultFilters' => [
                'view' => $currentView,
                'search' => '',
                'category' => '',
                'workshop' => '',
                'report_month' => '',
                'equipment_code' => '',
            ],
            'initialKpis' => $kpis,
            'defaultForm' => [],
        ];
    @endphp

    <div x-data="fleetModuleManager(@js($moduleConfig))" class="space-y-5">
        {{-- 4 Interactive View Cards --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a
                href="{{ route('heavy-overhauls.index', array_merge(request()->except('view'), ['view' => 'all'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'all' ? 'border-slate-950 bg-slate-950 text-white shadow-lg ring-4 ring-slate-950/15' : 'border-slate-300 bg-white text-slate-900 shadow-xs hover:border-slate-900 hover:bg-slate-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'all' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-900 group-hover:bg-slate-900 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">سجل الأعطال الثقيلة الشامل</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'all' ? 'text-slate-300' : 'text-slate-500' }}">الورش القائمة + المنفذة (10 و11)</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'all' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-950' }}">
                    <p class="text-2xl font-black tabular-nums leading-none" x-text="kpis.total">{{ number_format((int) ($kpis['total'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'all' ? 'text-slate-200' : 'text-slate-500' }}">عملية</p>
                </div>
            </a>

            <a
                href="{{ route('heavy-overhauls.index', array_merge(request()->except('view'), ['view' => 'workshops'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'workshops' ? 'border-rose-900 bg-rose-800 text-white shadow-lg ring-4 ring-rose-800/15' : 'border-rose-300 bg-rose-50/40 text-slate-900 shadow-xs hover:border-rose-700 hover:bg-rose-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'workshops' ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-800 group-hover:bg-rose-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">متوقفة بالورشة حالياً</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'workshops' ? 'text-rose-100' : 'text-rose-900/75' }}">عمرات ثقيلة تحت الإصلاح</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'workshops' ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none" x-text="kpis.workshop_count">{{ number_format((int) ($kpis['workshop_count'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'workshops' ? 'text-rose-100' : 'text-rose-800' }}">معدة</p>
                </div>
            </a>

            <a
                href="{{ route('heavy-overhauls.index', array_merge(request()->except('view'), ['view' => 'repairs'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'repairs' ? 'border-sky-900 bg-sky-800 text-white shadow-lg ring-4 ring-sky-800/15' : 'border-sky-300 bg-sky-50/40 text-slate-900 shadow-xs hover:border-sky-700 hover:bg-sky-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'repairs' ? 'bg-white/15 text-white' : 'bg-sky-100 text-sky-800 group-hover:bg-sky-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">عمرات منفذة (شهر 10 و11)</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'repairs' ? 'text-sky-100' : 'text-sky-900/75' }}">توضيب مكائن وجيرات ودفرنس</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'repairs' ? 'bg-white/15 text-white' : 'bg-sky-100 text-sky-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none" x-text="kpis.repairs_count">{{ number_format((int) ($kpis['repairs_count'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'repairs' ? 'text-sky-100' : 'text-sky-800' }}">عملية</p>
                </div>
            </a>

            <a
                href="{{ route('heavy-overhauls.index', array_merge(request()->except('view'), ['view' => 'summary'])) }}"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 transition-all {{ $currentView === 'summary' ? 'border-emerald-900 bg-emerald-800 text-white shadow-lg ring-4 ring-emerald-800/15' : 'border-emerald-300 bg-emerald-50/40 text-slate-900 shadow-xs hover:border-emerald-700 hover:bg-emerald-50 hover:shadow-md' }}"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $currentView === 'summary' ? 'bg-white/15 text-white' : 'bg-emerald-100 text-emerald-800 group-hover:bg-emerald-700 group-hover:text-white transition-colors' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-black leading-tight">ملخص العمرات والورش</p>
                        <p class="mt-1 text-[11px] font-bold {{ $currentView === 'summary' ? 'text-emerald-100' : 'text-emerald-900/75' }}">توزيع المكائن والجيرات والتكرار</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center {{ $currentView === 'summary' ? 'bg-white/15 text-white' : 'bg-emerald-100 text-emerald-900' }}">
                    <p class="text-2xl font-black tabular-nums leading-none" x-text="kpis.repeated_units_count">{{ number_format((int) ($kpis['repeated_units_count'] ?? 0)) }}</p>
                    <p class="mt-1 text-[10px] font-extrabold {{ $currentView === 'summary' ? 'text-emerald-100' : 'text-emerald-800' }}">متكررة</p>
                </div>
            </a>
        </section>

        {{-- Sub-KPIs Quick Bar --}}
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border-2 border-slate-900 bg-white px-4 py-3 text-center shadow-xs">
                <p class="text-[11px] font-black text-slate-600">عمرات وتوضيب مكائن/محركات</p>
                <p class="mt-1 text-2xl font-black text-rose-700 tabular-nums" x-text="kpis.engine_count">{{ number_format((int) ($kpis['engine_count'] ?? 0)) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-amber-700 bg-amber-50/70 px-4 py-3 text-center shadow-xs">
                <p class="text-[11px] font-black text-amber-900">عمرات وتوضيب جيرات</p>
                <p class="mt-1 text-2xl font-black text-amber-800 tabular-nums" x-text="kpis.gearbox_count">{{ number_format((int) ($kpis['gearbox_count'] ?? 0)) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-rose-700 bg-rose-50/70 px-4 py-3 text-center shadow-xs">
                <p class="text-[11px] font-black text-rose-900">معدات متوقفة حالياً بالورش</p>
                <p class="mt-1 text-2xl font-black text-rose-700 tabular-nums" x-text="kpis.workshop_count">{{ number_format((int) ($kpis['workshop_count'] ?? 0)) }}</p>
            </div>
            <div class="rounded-2xl border-2 border-sky-700 bg-sky-50/70 px-4 py-3 text-center shadow-xs">
                <p class="text-[11px] font-black text-sky-900">منفذة بسجل الإصلاح</p>
                <p class="mt-1 text-2xl font-black text-sky-800 tabular-nums" x-text="kpis.repairs_count">{{ number_format((int) ($kpis['repairs_count'] ?? 0)) }}</p>
            </div>
        </section>

        {{-- Search, Filters, Export & Print Toolbar --}}
        <x-module.toolbar
            search-placeholder="ابحث بكود المعدة، الورشة، الفرع، نوع العمرة، أو وصف العطل..."
            :create-model="null"
            :show-import-purge="false"
        >
            <x-slot:actions>
                <a
                    href="{{ route('equipment-repairs.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-800 hover:bg-slate-100 transition"
                >
                    <span>سجل إصلاح المعدات</span>
                </a>
                <a
                    :href="'{{ route('heavy-overhauls.print') }}?' + new URLSearchParams(Object.fromEntries(Object.entries(filters).filter(([, v]) => v !== '' && v !== null))).toString()"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-slate-800 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    <span>طباعة تقرير A4</span>
                </a>
            </x-slot:actions>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">تصنيف العمرة / التوضيب</label>
                <select x-model="filters.category" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع التصنيفات الثقيلة</option>
                    @foreach ($options['categories'] ?? [] as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الورشة / الفرع</label>
                <select x-model="filters.workshop" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الورش والفروع</option>
                    @foreach ($options['workshops'] ?? [] as $w)
                        <option value="{{ $w }}">{{ $w }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">الفترة / الحالة</label>
                <select x-model="filters.report_month" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none">
                    <option value="">الكل (الورش + أكتوبر ونوفمبر)</option>
                    @foreach ($options['report_months'] ?? [] as $rm)
                        <option value="{{ $rm }}">{{ \App\Services\HeavyOverhaulService::monthFilterLabel($rm) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">كود المعدة</label>
                <select x-model="filters.equipment_code" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none">
                    <option value="">جميع الأكواد</option>
                    @foreach ($options['equipment_codes'] ?? [] as $code)
                        <option value="{{ $code }}">{{ $code }}</option>
                    @endforeach
                </select>
            </div>
        </x-module.toolbar>

        {{-- Dynamic Table / Summary Content --}}
        <div
            x-ref="tableContainer"
            :class="loading ? 'opacity-60 pointer-events-none transition-opacity' : 'transition-opacity'"
            class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs"
        >
            @if ($currentView === 'summary')
                @include('modules.heavy-overhauls._summary')
            @else
                @include('modules.heavy-overhauls._table')
            @endif
        </div>
    </div>
@endsection

