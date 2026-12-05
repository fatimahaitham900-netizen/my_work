<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'لوحة المؤشرات الرئيسية') — {{ config('app.name') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="h-full overflow-x-hidden bg-slate-50 text-slate-900 antialiased"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('exec_sidebar_collapsed') === '1',
        toggleSidebarDesktop() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('exec_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        }
    }"
>
    @php
        $user = auth()->user();
        $alerts = $navAlerts ?? [
            'total_active_deviations' => 0,
            'total_critical_alerts' => 0,
            'module_counts' => [],
        ];

        $isDashboardActive = request()->routeIs('dashboard');
        $isUsersActive = request()->routeIs('users.*');
        $canViewDashboard = $user === null || $user->canAccessPage('dashboard');
        $landingRouteName = $user?->defaultLandingRouteName() ?? 'dashboard';

        $mapSidebarItems = static fn (array $pages): array => collect($pages)
            ->filter(static fn (array $item): bool => $user === null || $user->canAccessPage($item['key']))
            ->map(static fn (array $item): array => [
                ...$item,
                'active' => request()->routeIs($item['pattern'])
                    || ($item['key'] === 'equipment_repairs' && request()->routeIs('heavy-overhauls.*')),
            ])
            ->values()
            ->all();

        $reportItems = $mapSidebarItems(\App\Support\SystemPages::reportPages());
        $workshopItems = $mapSidebarItems(\App\Support\SystemPages::workshopPages());
        $driverEquipmentItems = $mapSidebarItems(\App\Support\SystemPages::driversAndEquipmentPages());
        $isAnyReportActive = collect($reportItems)->contains('active', true);
        $isAnyWorkshopActive = collect($workshopItems)->contains('active', true);
        $isAnyDriverEquipmentActive = collect($driverEquipmentItems)->contains('active', true);
    @endphp

    {{-- Mobile Backdrop --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Executive RTL Sidebar --}}
    <aside
        :class="(sidebarOpen ? 'translate-x-0' : 'translate-x-full') + (sidebarCollapsed ? ' lg:translate-x-full' : ' lg:translate-x-0')"
        class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col bg-slate-950 text-slate-100 border-e border-slate-800/80 transition-transform duration-200 ease-out"
        aria-label="القائمة الرئيسية"
    >
        {{-- Brand Header --}}
        <div class="flex h-20 items-center justify-between gap-2 px-4 border-b border-slate-800/80">
            <a href="{{ route($landingRouteName) }}" class="flex items-center gap-3 min-w-0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-950/50">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-white leading-tight">متابعة انحرافات المعدات</p>
                    <p class="truncate text-[11px] text-slate-400 mt-0.5">مؤشرات المكتب التنفيذي</p>
                </div>
            </a>

            <button
                type="button"
                @click="toggleSidebarDesktop()"
                class="hidden lg:inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-300 hover:border-slate-600 hover:bg-slate-800 hover:text-white transition cursor-pointer"
                title="طي القائمة الجانبية"
                aria-label="طي القائمة الجانبية"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
            </button>

            <button
                type="button"
                @click="sidebarOpen = false"
                class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white"
                aria-label="إغلاق القائمة"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Navigation Links --}}
        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-2">
            <p class="px-3 pb-1 text-[11px] font-semibold tracking-wide text-slate-500">القائمة الرئيسية</p>

            {{-- Primary Dashboard Link --}}
            @if ($canViewDashboard)
                <a
                    href="{{ route('dashboard') }}"
                    class="group flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all {{ $isDashboardActive ? 'bg-slate-800/90 text-white shadow-xs ring-1 ring-white/10' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}"
                >
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isDashboardActive ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-900 text-slate-400 group-hover:text-slate-200' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                        </span>
                        <span class="truncate">لوحة المؤشرات الرئيسية</span>
                    </span>
                </a>
            @endif

            {{-- Collapsible "الورش"، "السائقين والمعدات" & "التقارير" Parent Menus --}}
            @include('layouts._sidebar_group', [
                'label' => 'الورش',
                'items' => $workshopItems,
                'isAnyActive' => $isAnyWorkshopActive,
                'alerts' => $alerts,
                'groupIcon' => 'workshops',
                'accent' => 'amber',
            ])

            @include('layouts._sidebar_group', [
                'label' => 'السائقين والمعدات',
                'items' => $driverEquipmentItems,
                'isAnyActive' => $isAnyDriverEquipmentActive,
                'alerts' => $alerts,
                'groupIcon' => 'drivers-equipment',
                'accent' => 'sky',
            ])

            @include('layouts._sidebar_group', [
                'label' => 'التقارير',
                'items' => $reportItems,
                'isAnyActive' => $isAnyReportActive,
                'alerts' => $alerts,
                'groupIcon' => 'reports',
                'accent' => 'emerald',
            ])

            {{-- Admin Only: User Management & Page Permissions Checklist --}}
            @if ($user?->isAdmin())
                <div class="pt-3 mt-2 border-t border-slate-800/80 space-y-1.5">
                    <p class="px-3 pb-0.5 text-[11px] font-semibold tracking-wide text-slate-500">إدارة النظام</p>
                    <a
                        href="{{ route('users.index') }}"
                        class="group flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all {{ $isUsersActive ? 'bg-slate-800/90 text-white shadow-xs ring-1 ring-white/10' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isUsersActive ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-900 text-slate-400 group-hover:text-slate-200' }}">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                                </svg>
                            </span>
                            <span class="truncate">إدارة المستخدمين</span>
                        </span>
                    </a>
                </div>
            @endif
        </nav>

        {{-- Sidebar Footer: User Profile & Logout --}}
        <div class="p-3.5 border-t border-slate-800/80 space-y-2.5">
            @if ($user)
                <div class="flex items-center gap-2.5 rounded-xl bg-slate-900/90 px-3 py-2.5 ring-1 ring-slate-800">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-xs font-extrabold text-emerald-300 ring-1 ring-emerald-500/30">
                        {{ mb_substr($user->name, 0, 1) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-white leading-tight">{{ $user->name }}</p>
                        <p class="truncate text-[11px] font-medium text-slate-400 mt-0.5">{{ $user->role->label() }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2.5 text-xs font-bold text-rose-300 hover:bg-rose-500/20 hover:text-rose-200 transition cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        <span>تسجيل الخروج</span>
                    </button>
                </form>
            @endif
        </div>
    </aside>

    {{-- Main Shell --}}
    <div
        :class="sidebarCollapsed ? 'lg:ps-0' : 'lg:ps-64'"
        class="flex min-h-screen min-w-0 flex-col transition-all duration-200 ease-out"
    >
        {{-- Sticky Top Header (Matching Sidebar Dark Slate-950) --}}
        <header class="sticky top-0 z-30 flex min-h-16 sm:h-20 items-center justify-between gap-2 sm:gap-4 border-b border-slate-800/80 bg-slate-950 px-3 py-2 sm:py-0 sm:px-5 lg:px-7 text-white shadow-sm">
            {{-- Start (Right in RTL): Sidebar collapse/expand toggle + Page Title on sub-pages --}}
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 shrink-0">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="lg:hidden inline-flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-xl border border-slate-700 bg-slate-900/90 text-slate-200 hover:bg-slate-800 cursor-pointer"
                    aria-label="فتح القائمة"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="toggleSidebarDesktop()"
                    class="hidden lg:inline-flex h-10 shrink-0 items-center gap-2 rounded-xl border border-slate-700/90 bg-slate-900/90 px-3 text-xs font-extrabold text-slate-100 hover:border-emerald-500/60 hover:bg-slate-800 transition cursor-pointer"
                    :title="sidebarCollapsed ? 'إظهار القائمة الجانبية' : 'طي القائمة الجانبية'"
                    aria-label="طي أو إظهار القائمة الجانبية"
                >
                    <svg class="h-5 w-5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span x-text="sidebarCollapsed ? 'القائمة' : 'طي القائمة'">طي القائمة</span>
                </button>

                @if (! request()->routeIs('dashboard'))
                    <div class="hidden sm:block min-w-0">
                        <h1 class="truncate text-base sm:text-lg font-extrabold text-white">@yield('page_title')</h1>
                        <p class="hidden md:block truncate text-xs text-slate-400">@yield('page_subtitle')</p>
                    </div>
                @endif
            </div>

            {{-- Center: المكتب التنفيذي + مؤشرات إدارة المعدات + تاريخ اليوم --}}
            @if (request()->routeIs('dashboard'))
                <div class="flex flex-1 flex-wrap items-center justify-center gap-1.5 sm:gap-3 min-w-0">
                    <h1 class="text-base sm:text-2xl lg:text-[26px] font-black tracking-tight text-white whitespace-nowrap">المكتب التنفيذي</h1>

                    <span class="hidden sm:inline-block h-6 w-0.5 rounded-full bg-gradient-to-b from-emerald-400 via-sky-400 to-slate-700"></span>

                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-400/45 bg-gradient-to-l from-emerald-500/20 via-teal-500/15 to-sky-500/20 px-2.5 py-0.5 sm:px-4 sm:py-1 text-sm sm:text-xl lg:text-2xl font-black text-emerald-300 shadow-xs whitespace-nowrap">
                        <span class="inline-block h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span>مؤشرات إدارة المعدات</span>
                    </span>

                    <div
                        x-data="{
                            todayFormatted: @js(now()->locale('ar')->translatedFormat('l').' — '.now()->format('d/m/Y')),
                            updateToday() {
                                const now = new Date();
                                const weekday = new Intl.DateTimeFormat('ar-SA', { weekday: 'long' }).format(now);
                                const dd = String(now.getDate()).padStart(2, '0');
                                const mm = String(now.getMonth() + 1).padStart(2, '0');
                                const yyyy = now.getFullYear();
                                this.todayFormatted = `${weekday} — ${dd}/${mm}/${yyyy}`;
                            },
                            init() {
                                this.updateToday();
                                setInterval(() => this.updateToday(), 60000);
                            }
                        }"
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-400/35 bg-white/10 px-2.5 py-0.5 sm:px-3.5 sm:py-1 text-[11px] sm:text-sm font-black text-sky-200 tabular-nums whitespace-nowrap shadow-xs"
                    >
                        <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        <span x-text="todayFormatted">{{ now()->locale('ar')->translatedFormat('l').' — '.now()->format('d/m/Y') }}</span>
                    </div>
                </div>
            @else
                <div class="flex-1 text-center min-w-0">
                    <h1 class="truncate text-lg sm:text-3xl font-black tracking-tight text-white">المكتب التنفيذي</h1>
                </div>
            @endif

            {{-- End (Far Left in RTL): هيثم نبيل --}}
            <div class="shrink-0">
                <span class="inline-flex items-center rounded-lg sm:rounded-xl border border-slate-700/80 bg-slate-900/90 px-2.5 py-1 sm:px-4 sm:py-1.5 text-xs sm:text-2xl font-black text-white shadow-xs">
                    هيثم نبيل
                </span>
            </div>
        </header>

        {{-- Animated Executive White Ticker Strip (Between "المكتب التنفيذي" Header & "مؤشرات إدارة المعدات") --}}
        @php
            $lastWorkingDay = now()->subDay();
            if ($lastWorkingDay->isFriday()) {
                $lastWorkingDay = $lastWorkingDay->subDay();
            }
            $lastWorkingDayLabel = $lastWorkingDay->locale('ar')->translatedFormat('l').' — '.$lastWorkingDay->format('d/m/Y');
        @endphp
        <div
            class="executive-ticker-viewport flex h-12 sm:h-14 items-center border-b-2 border-slate-200 bg-white px-4 shadow-2xs"
            x-data="{
                yesterdayDate: @js($lastWorkingDayLabel),
                updateYesterdayDate() {
                    const target = new Date(Date.now() - 86400000);
                    if (target.getDay() === 5) {
                        target.setDate(target.getDate() - 1);
                    }
                    const weekday = new Intl.DateTimeFormat('ar-SA', { weekday: 'long' }).format(target);
                    const dd = String(target.getDate()).padStart(2, '0');
                    const mm = String(target.getMonth() + 1).padStart(2, '0');
                    const yyyy = target.getFullYear();
                    this.yesterdayDate = `${weekday} — ${dd}/${mm}/${yyyy}`;
                },
                init() {
                    this.updateYesterdayDate();
                    setInterval(() => this.updateYesterdayDate(), 60000);
                }
            }"
        >
            <div class="executive-ticker-track">
                <span class="inline-block h-3 w-3 shrink-0 rounded-full bg-emerald-600 ring-4 ring-emerald-100"></span>
                <span class="text-xl sm:text-2xl lg:text-3xl font-black tracking-wide text-slate-950">متابعة مؤشرات إدارة المعدات</span>
                <span class="text-xl sm:text-2xl font-black text-slate-300">—</span>
                <span class="text-xl sm:text-2xl lg:text-3xl font-black tracking-wide text-slate-900">كل البيانات محدثة إلى يوم</span>
                <span
                    x-text="yesterdayDate"
                    class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-0.5 text-xl sm:text-2xl lg:text-3xl font-black text-emerald-800 ring-1 ring-inset ring-emerald-600/30 tabular-nums"
                >{{ $lastWorkingDayLabel }}</span>
            </div>
        </div>

        {{-- Page Body --}}
        <main class="flex-1 min-w-0 {{ request()->routeIs('dashboard') ? 'px-3 pt-2.5 pb-4 sm:px-5 sm:pt-3 sm:pb-5 lg:px-6 lg:pt-3 lg:pb-6' : 'p-3 sm:p-5 lg:p-6' }}">
            @if (! request()->routeIs('dashboard'))
                <div class="mb-3 sm:hidden rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-xs">
                    <h1 class="text-base font-black text-slate-950">@yield('page_title')</h1>
                    <p class="mt-0.5 text-xs font-semibold text-slate-500">@yield('page_subtitle')</p>
                </div>
            @endif
            @if (session('status'))
                <div class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 shadow-xs">
                    <svg class="h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800 shadow-xs">
                    <div class="flex items-center gap-2 mb-2 font-bold text-rose-900">
                        <svg class="h-5 w-5 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>تعذر إتمام العملية بسبب الأخطاء التالية:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Global Instant Toast Notifications --}}
    <div
        x-data
        class="pointer-events-none fixed bottom-5 end-5 z-50 flex w-full max-w-sm flex-col gap-2.5 px-4 sm:px-0"
        aria-live="polite"
    >
        <template x-for="toast in $store.toast.items" :key="toast.id">
            <div
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                :class="toast.type === 'error' ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-emerald-200 bg-slate-900 text-white'"
                class="pointer-events-auto flex items-center justify-between gap-3 rounded-2xl border px-4 py-3.5 text-sm font-medium shadow-xl shadow-slate-900/15"
            >
                <div class="flex items-center gap-2.5 min-w-0">
                    <span
                        :class="toast.type === 'error' ? 'bg-rose-500' : 'bg-emerald-400'"
                        class="h-2.5 w-2.5 shrink-0 rounded-full"
                    ></span>
                    <span class="truncate" x-text="toast.message"></span>
                </div>
                <button
                    type="button"
                    @click="$store.toast.remove(toast.id)"
                    class="shrink-0 rounded-lg p-1 opacity-70 hover:opacity-100 cursor-pointer"
                    aria-label="إغلاق التنبيه"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </template>
    </div>
    {{-- Page Card Permissions: hide summary cards the current user is not allowed to see --}}
    @php
        $permissionsPageKey = \App\Support\SystemPages::keyForRoute(request()->route()?->getName());
        $permissionsUser = auth()->user();
        $permissionsVisibleCards = null;

        if ($permissionsPageKey !== null && $permissionsUser !== null) {
            $permissionsVisibleCards = $permissionsUser->visiblePageCardIndexes($permissionsPageKey);
        }
    @endphp
    <script>
        (function () {
            var visible = @js($permissionsVisibleCards);

            if (!Array.isArray(visible)) {
                return;
            }

            document.querySelectorAll('[data-page-cards]').forEach(function (section) {
                Array.prototype.forEach.call(section.children, function (child, index) {
                    if (visible.indexOf(index) === -1) {
                        child.style.display = 'none';
                    }
                });
            });
        })();
    </script>
</body>
</html>

