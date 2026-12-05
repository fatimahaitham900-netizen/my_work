@extends('layouts.app')

@section('title', 'انحراف الصيانات')
@section('page_title', 'انحراف الصيانات')
@section('page_subtitle', 'متابعة نسبة الصيانة اليومية والوقائية ونسب انحراف الصيانات اليومي والإجمالي')

@section('content')
    @php
        $moduleConfig = [
            'baseUrl' => url('/maintenance-deviations'),
            'storeUrl' => route('maintenance-deviations.store'),
            'exportBaseUrl' => route('maintenance-deviations.export'),
            'initialExportUrl' => route('maintenance-deviations.export', array_filter($filters)),
            'initialFilters' => [
                'search' => $filters['search'] ?? '',
                'row_type' => $filters['row_type'] ?? '',
            ],
            'defaultFilters' => [
                'search' => '',
                'row_type' => '',
            ],
            'initialKpis' => $kpis,
            'defaultForm' => [
                'day_number' => (string) (($records->max('day_number') ?? 17) + 1),
                'row_type' => 'active',
                'daily_maintenance_rate' => '99',
                'preventive_maintenance_rate' => '74',
                'daily_deviation_rate' => '1',
                'preventive_deviation_rate' => '26',
                'status_note' => '',
                'notes' => '',
            ],
        ];
    @endphp

    <div
        x-data="{
            ...fleetModuleManager(@js($moduleConfig)),
            activeView: @js($activeView ?? 'table'),
            setView(view) {
                this.activeView = view;
                const url = new URL(window.location.href);
                if (view === 'analysis') {
                    url.searchParams.set('view', 'analysis');
                } else {
                    url.searchParams.delete('view');
                }
                window.history.replaceState({}, '', url);
            },
            syncDeviations() {
                if (this.form.row_type === 'active') {
                    const daily = parseFloat(this.form.daily_maintenance_rate);
                    if (!isNaN(daily)) {
                        this.form.daily_deviation_rate = String(Math.max(0, 100 - daily));
                    }
                    const prev = parseFloat(this.form.preventive_maintenance_rate);
                    if (!isNaN(prev)) {
                        this.form.preventive_deviation_rate = String(Math.max(0, 100 - prev));
                    }
                }
            }
        }"
        class="space-y-5"
    >
        {{-- Large Executive View Switcher Cards --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <button
                type="button"
                @click="setView('table')"
                :class="activeView === 'table' ? 'border-slate-950 bg-slate-950 text-white shadow-lg ring-4 ring-slate-950/15' : 'border-slate-300 bg-white text-slate-900 shadow-xs hover:border-slate-900 hover:bg-slate-50 hover:shadow-md'"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 sm:p-5 text-start transition-all cursor-pointer"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl transition-colors" :class="activeView === 'table' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-900 group-hover:bg-slate-900 group-hover:text-white'">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base sm:text-lg font-black leading-tight">جدول انحراف الصيانات</p>
                        <p class="mt-1 text-xs font-bold" :class="activeView === 'table' ? 'text-slate-300' : 'text-slate-500'">السجل اليومي المنظم لنسب الصيانة اليومية والوقائية</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center" :class="activeView === 'table' ? 'bg-emerald-500/25 text-emerald-100' : 'bg-slate-100 text-slate-950'">
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none">{{ (int) ($summary['active_days'] ?? 0) }}</p>
                    <p class="mt-1 text-[11px] font-extrabold" :class="activeView === 'table' ? 'text-emerald-200' : 'text-slate-500'">يوم فعّال</p>
                </div>
            </button>

            <button
                type="button"
                @click="setView('analysis')"
                :class="activeView === 'analysis' ? 'border-rose-800 bg-rose-700 text-white shadow-lg ring-4 ring-rose-700/15' : 'border-rose-300 bg-rose-50/40 text-slate-900 shadow-xs hover:border-rose-700 hover:bg-rose-50 hover:shadow-md'"
                class="group flex items-center justify-between gap-3 rounded-2xl border-2 p-4 sm:p-5 text-start transition-all cursor-pointer"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl transition-colors" :class="activeView === 'analysis' ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-800 group-hover:bg-rose-700 group-hover:text-white'">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-base sm:text-lg font-black leading-tight">تحليل انحراف الصيانة وطرق المعالجة</p>
                        <p class="mt-1 text-xs font-bold" :class="activeView === 'analysis' ? 'text-rose-100' : 'text-rose-900/75'">التشخيص التنفيذي، الأسباب الجذرية، وخطة المعالجة العملية</p>
                    </div>
                </div>
                <div class="shrink-0 rounded-2xl px-3.5 py-2 text-center" :class="activeView === 'analysis' ? 'bg-white/15 text-white' : 'bg-rose-100 text-rose-900'">
                    <p class="text-2xl sm:text-3xl font-black tabular-nums leading-none" x-text="kpis.preventive_deviation_rate">{{ $kpis['preventive_deviation_rate'] }}</p>
                    <p class="mt-1 text-[11px] font-extrabold" :class="activeView === 'analysis' ? 'text-rose-100' : 'text-rose-800'">انحراف وقائي</p>
                </div>
            </button>
        </section>

        {{-- KPI Mini-Header --}}
        <section data-page-cards class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-emerald-200/90 bg-emerald-50/70 p-4 shadow-xs">
                <p class="text-xs font-bold text-emerald-800">متوسط نسبة الصيانة اليومية</p>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-900 tabular-nums" x-text="kpis.daily_maintenance_rate">{{ $kpis['daily_maintenance_rate'] }}</p>
            </div>
            <div class="rounded-2xl border border-sky-200/90 bg-sky-50/70 p-4 shadow-xs">
                <p class="text-xs font-bold text-sky-800">متوسط نسبة الصيانة الوقائية</p>
                <p class="mt-1.5 text-2xl font-extrabold text-sky-900 tabular-nums" x-text="kpis.preventive_maintenance_rate">{{ $kpis['preventive_maintenance_rate'] }}</p>
            </div>
            <div class="rounded-2xl border border-blue-200/90 bg-blue-50/70 p-4 shadow-xs">
                <p class="text-xs font-bold text-blue-800">نسبة انحراف الصيانة العادية (اليومية)</p>
                <p class="mt-1.5 text-2xl font-extrabold text-blue-900 tabular-nums" x-text="kpis.daily_deviation_rate">{{ $kpis['daily_deviation_rate'] }}</p>
            </div>
            <div class="rounded-2xl border border-rose-200/90 bg-rose-50/70 p-4 shadow-xs">
                <p class="text-xs font-bold text-rose-700">نسبة انحراف الصيانة الوقائية</p>
                <p class="mt-1.5 text-2xl font-extrabold text-rose-800 tabular-nums" x-text="kpis.preventive_deviation_rate">{{ $kpis['preventive_deviation_rate'] }}</p>
            </div>
        </section>

        {{-- TAB 1: Ruled Data Table --}}
        <div x-show="activeView === 'table'" class="space-y-4">
            {{-- Action & Filter Toolbar --}}
            <x-module.toolbar
                search-placeholder="ابحث برقم اليوم أو الملاحظات..."
                :create-model="\App\Models\MaintenanceDeviation::class"
                create-label="إضافة يوم جديد"
                :show-import-purge="true"
            >
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">حالة اليوم</label>
                    <select x-model="filters.row_type" @change="applyFilters()" class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:outline-none">
                        <option value="">جميع الأيام</option>
                        <option value="active">أيام العمل المسجّلة</option>
                        <option value="on_leave">مسؤول الصيانة مجاز</option>
                        <option value="day_off">أيام التوقف / الإجازة</option>
                    </select>
                </div>
            </x-module.toolbar>

            <div class="relative overflow-hidden rounded-2xl border-2 border-slate-900 bg-white shadow-sm">
                <div x-show="loadingTable" x-cloak class="absolute inset-0 z-20 flex items-center justify-center bg-white/70 backdrop-blur-[1px]">
                    <span class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white shadow-lg">
                        <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>جاري تحديث البيانات...</span>
                    </span>
                </div>

                <div x-ref="tableContainer">
                    @include('modules.maintenance-deviations._table', [
                        'records' => $records,
                        'summary' => $summary,
                    ])
                </div>
            </div>
        </div>

        {{-- TAB 2: Executive Analysis & Remediation Plan --}}
        <div x-show="activeView === 'analysis'" x-cloak>
            @include('modules.maintenance-deviations._analysis', [
                'analysis' => $analysis,
            ])
        </div>

        {{-- Slide-Over Create/Edit Drawer (No Required Fields) --}}
        <x-module.drawer
            create-title="إضافة سجل انحراف صيانات"
            edit-title="تعديل سجل انحراف الصيانات"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">التاريخ (رقم اليوم)</label>
                    <input type="number" min="1" max="366" x-model="form.day_number" placeholder="18" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">حالة اليوم</label>
                    <select x-model="form.row_type" @change="if (form.row_type === 'on_leave' && !form.status_note) { form.status_note = 'مسؤول الصيانة مجاز'; }" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold focus:border-slate-900 focus:outline-none">
                        <option value="active">يوم عمل اعتيادي (نسب مئوية)</option>
                        <option value="on_leave">مسؤول الصيانة مجاز (صف رمادي)</option>
                        <option value="day_off">إجازة / بدون قراءة (صف أزرق)</option>
                    </select>
                </div>
            </div>

            <div x-show="form.row_type === 'active'" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نسبة الصيانة اليومية (%)</label>
                        <input type="number" step="0.01" min="0" max="100" x-model="form.daily_maintenance_rate" @input="syncDeviations()" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-slate-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نسبة الصيانة الوقائية (%)</label>
                        <input type="number" step="0.01" min="0" max="100" x-model="form.preventive_maintenance_rate" @input="syncDeviations()" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-slate-900 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نسبة انحراف الصيانة اليومية (%)</label>
                        <input type="number" step="0.01" min="0" max="100" x-model="form.daily_deviation_rate" class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-slate-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-rose-700 mb-1.5">نسبة انحراف الصيانة الوقائية (%)</label>
                        <input type="number" step="0.01" min="0" max="100" x-model="form.preventive_deviation_rate" class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-slate-900 focus:outline-none">
                    </div>
                </div>
            </div>

            <div x-show="form.row_type !== 'active'">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">بيان الحالة في الجدول</label>
                <input type="text" x-model="form.status_note" placeholder="مسؤول الصيانة مجاز" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">ملاحظات إضافية</label>
                <textarea rows="2" x-model="form.notes" placeholder="ملاحظات اختيارية..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:outline-none"></textarea>
            </div>
        </x-module.drawer>

        <x-module.details-modal />
        <x-module.delete-modal />
        <x-module.import-modal
            :action="route('maintenance-deviations.import.direct')"
            :template-url="route('maintenance-deviations.import.template')"
            title="استيراد وإسقاط بيانات انحراف الصيانات"
        />
        <x-module.purge-modal
            :action="route('maintenance-deviations.purge-all')"
            module-name="انحراف الصيانات"
            :count="$records->total()"
        />
    </div>
@endsection

