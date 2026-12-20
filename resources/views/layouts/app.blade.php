@php
    $appLocale = app()->getLocale() === 'en' ? 'en' : 'ar';
    $isRtl = $appLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $appLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="h-full bg-slate-50">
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
        sidebarWidth: Math.min(440, Math.max(220, parseInt(localStorage.getItem('exec_sidebar_width') || '256', 10) || 256)),
        isResizingSidebar: false,
        toggleSidebarDesktop() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('exec_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        },
        startResizeSidebar(e) {
            e.preventDefault();
            this.isResizingSidebar = true;
            document.body.style.userSelect = 'none';
            document.body.style.cursor = 'col-resize';
            const onMove = (ev) => {
                const clientX = ev.touches ? ev.touches[0].clientX : ev.clientX;
                const isRtl = document.documentElement.dir === 'rtl';
                const nextWidth = Math.round(isRtl ? (window.innerWidth - clientX) : clientX);
                this.sidebarWidth = Math.min(440, Math.max(220, nextWidth));
            };
            const onUp = () => {
                this.isResizingSidebar = false;
                document.body.style.userSelect = '';
                document.body.style.cursor = '';
                localStorage.setItem('exec_sidebar_width', String(this.sidebarWidth));
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
                window.removeEventListener('touchmove', onMove);
                window.removeEventListener('touchend', onUp);
            };
            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
            window.addEventListener('touchmove', onMove, { passive: true });
            window.addEventListener('touchend', onUp);
        },
        resetSidebarWidth() {
            this.sidebarWidth = this.sidebarWidth > 280 ? 256 : 330;
            localStorage.setItem('exec_sidebar_width', String(this.sidebarWidth));
        }
    }"
    :style="'--sidebar-w: ' + sidebarWidth + 'px'"
>
    <style>
        @media (min-width: 1024px) {
            .exec-resizable-sidebar { width: var(--sidebar-w, 256px) !important; }
            .exec-resizable-main { padding-inline-start: var(--sidebar-w, 256px); }
            .exec-resizable-main--collapsed { padding-inline-start: 0 !important; }
        }
    </style>
    @php
        $user = auth()->user();
        $alerts = $navAlerts ?? [
            'total_active_deviations' => 0,
            'total_critical_alerts' => 0,
            'module_counts' => [],
        ];

        $isDashboardActive = request()->routeIs('dashboard', 'dashboard.analytics');
        $isDashboardAnalyticsActive = request()->routeIs('dashboard.analytics');
        $isBadounMiningActive = request()->routeIs('badoun-mining.*');
        $isUsersActive = request()->routeIs('users.*');
        $canViewDashboard = $user === null || $user->canAccessPage('dashboard');
        $canViewBadounMining = $user === null || $user->canAccessPage('badoun_mining');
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

    {{-- Executive RTL Sidebar (Resizable on Desktop — Royal Sky-Navy Theme) --}}
    <aside
        :class="(sidebarOpen ? 'translate-x-0' : '{{ $isRtl ? 'translate-x-full' : '-translate-x-full' }}') + (sidebarCollapsed ? '{{ $isRtl ? ' lg:translate-x-full' : ' lg:-translate-x-full' }}' : ' lg:translate-x-0') + (isResizingSidebar ? ' transition-none' : ' transition-transform duration-200 ease-out')"
        class="exec-resizable-sidebar fixed inset-y-0 start-0 z-50 flex w-64 flex-col bg-gradient-to-b from-[#071f3c] via-[#0b345c] to-[#082444] text-sky-50 border-e border-sky-400/25 shadow-xl shadow-sky-950/30"
        aria-label="القائمة الرئيسية"
    >
        {{-- Desktop Drag-to-Resize Handle --}}
        <div
            @mousedown="startResizeSidebar($event)"
            @touchstart="startResizeSidebar($event)"
            @dblclick="resetSidebarWidth()"
            title="اسحب لتوسيع أو تضييق القائمة الجانبية (نقرة مزدوجة للتبديل السريع)"
            class="group/resize hidden lg:flex absolute inset-y-0 end-0 z-50 w-2.5 {{ $isRtl ? 'translate-x-1/2' : '-translate-x-1/2' }} cursor-col-resize items-center justify-center select-none"
        >
            <span
                :class="isResizingSidebar ? 'h-32 w-1 bg-sky-300 shadow-[0_0_10px_rgba(125,211,252,0.9)]' : 'h-16 w-0.5 bg-sky-400/40 group-hover/resize:h-28 group-hover/resize:w-1 group-hover/resize:bg-sky-300'"
                class="rounded-full transition-all duration-150"
            ></span>
        </div>
        {{-- Brand Header: شركة المسار الحديث --}}
        <div class="flex h-20 items-center justify-between gap-2 px-3.5 border-b border-sky-400/25 bg-white/[0.04]">
            <a href="{{ route($landingRouteName) }}" class="flex items-center gap-2.5 min-w-0">
                <div class="flex h-11 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-lg shadow-sky-950/40 ring-2 ring-sky-300/40">
                    <img
                        src="{{ asset('images/almasar-logo.png') }}"
                        alt="شركة المسار الحديث"
                        class="h-full w-full object-contain"
                    >
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-black text-white leading-tight">شركة المسار الحديث</p>
                    <p class="truncate text-[10px] font-bold tracking-wide text-sky-200/85 mt-0.5">Al-Masar Al-Hadeth Co. Ltd</p>
                </div>
            </a>

            <button
                type="button"
                @click="toggleSidebarDesktop()"
                class="hidden lg:inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-sky-300/25 bg-white/10 text-sky-200 hover:border-sky-300/50 hover:bg-white/20 hover:text-white transition cursor-pointer"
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
                class="lg:hidden rounded-lg p-1.5 text-sky-200 hover:bg-white/15 hover:text-white"
                aria-label="إغلاق القائمة"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Navigation Links --}}
        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-2">
            <p class="px-3 pb-1 text-[11px] font-bold tracking-wide text-sky-300/70">القائمة الرئيسية</p>

            {{-- Primary Dashboard Link --}}
            @if ($canViewDashboard)
                <a
                    href="{{ route('dashboard') }}"
                    class="group flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all {{ $isDashboardActive ? 'bg-white/15 text-white shadow-sm ring-1 ring-sky-300/40' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}"
                >
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isDashboardActive ? 'bg-sky-400/25 text-sky-200 ring-1 ring-sky-300/35' : 'bg-white/10 text-sky-300/80 group-hover:text-white' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                        </span>
                        <span class="truncate">لوحة المؤشرات الرئيسية</span>
                    </span>
                </a>
            @endif

            {{-- Badoun Mining Equipment Link (directly above الورش) --}}
            @if ($canViewBadounMining)
                <a
                    href="{{ route('badoun-mining.index') }}"
                    class="group flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all {{ $isBadounMiningActive ? 'bg-white/15 text-white shadow-sm ring-1 ring-sky-300/40' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}"
                >
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isBadounMiningActive ? 'bg-sky-400/25 text-sky-200 ring-1 ring-sky-300/35' : 'bg-white/10 text-sky-300/80 group-hover:text-white' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                            </svg>
                        </span>
                        <span class="truncate">معدات شركة بادون للتعدين</span>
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
                <div class="pt-3 mt-2 border-t border-sky-400/20 space-y-1.5">
                    <p class="px-3 pb-0.5 text-[11px] font-bold tracking-wide text-sky-300/70">إدارة النظام</p>
                    <a
                        href="{{ route('users.index') }}"
                        class="group flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all {{ $isUsersActive ? 'bg-white/15 text-white shadow-sm ring-1 ring-sky-300/40' : 'text-sky-100/85 hover:bg-white/10 hover:text-white' }}"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isUsersActive ? 'bg-sky-400/25 text-sky-200 ring-1 ring-sky-300/35' : 'bg-white/10 text-sky-300/80 group-hover:text-white' }}">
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
        <div class="p-3.5 border-t border-sky-400/20 bg-black/10 space-y-2.5">
            @if ($user)
                <div class="flex items-center gap-2.5 rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-sky-300/20">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-400/25 text-xs font-extrabold text-sky-100 ring-1 ring-sky-300/40">
                        {{ mb_substr($user->name, 0, 1) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-white leading-tight">{{ $user->name }}</p>
                        <p class="truncate text-[11px] font-semibold text-sky-200/80 mt-0.5">{{ $user->role->label() }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-rose-400/35 bg-rose-500/15 px-3 py-2.5 text-xs font-bold text-rose-200 hover:bg-rose-500/25 hover:text-white transition cursor-pointer"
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
        :class="(sidebarCollapsed ? 'exec-resizable-main--collapsed' : 'exec-resizable-main') + (isResizingSidebar ? ' transition-none' : ' transition-all duration-200 ease-out')"
        class="flex min-h-screen min-w-0 flex-col"
    >
        {{-- Sticky Top Header (Royal Sky-Navy Executive Gradient) --}}
        <header class="sticky top-0 z-30 flex min-h-16 sm:h-20 items-center justify-between gap-2 sm:gap-4 border-b-2 border-sky-400/50 bg-gradient-to-l from-[#071f3c] via-[#0c3c6b] to-[#082d52] px-3 py-2 sm:py-0 sm:px-5 lg:px-7 text-white shadow-md shadow-sky-950/20">
            {{-- Start (Right in RTL): Sidebar collapse/expand toggle + Page Title on sub-pages --}}
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 shrink-0">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="lg:hidden inline-flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-xl border border-sky-300/30 bg-white/10 text-white hover:bg-white/20 cursor-pointer"
                    aria-label="فتح القائمة"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="toggleSidebarDesktop()"
                    class="hidden lg:inline-flex h-10 shrink-0 items-center gap-2 rounded-xl border border-sky-300/30 bg-white/10 px-3 text-xs font-extrabold text-white hover:border-sky-300/60 hover:bg-white/20 transition cursor-pointer"
                    :title="sidebarCollapsed ? 'إظهار القائمة الجانبية' : 'طي القائمة الجانبية'"
                    aria-label="طي أو إظهار القائمة الجانبية"
                >
                    <svg class="h-5 w-5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span x-text="sidebarCollapsed ? '{{ $isRtl ? 'القائمة' : 'Menu' }}' : '{{ $isRtl ? 'طي القائمة' : 'Collapse' }}'">{{ $isRtl ? 'طي القائمة' : 'Collapse' }}</span>
                </button>

                {{-- Top-of-Screen Executive Toggle: لوحة المؤشرات <-> الرسوم البيانية للانحرافات --}}
                @if ($canViewDashboard && request()->routeIs('dashboard', 'dashboard.analytics'))
                    @if ($isDashboardAnalyticsActive)
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex h-9 sm:h-10 shrink-0 items-center gap-2 rounded-xl border border-sky-300/60 bg-gradient-to-l from-sky-500/30 to-cyan-500/25 px-3 sm:px-4 text-xs sm:text-sm font-black text-white shadow-sm hover:from-sky-400/40 hover:to-cyan-400/35 transition"
                        >
                            <svg class="h-4 w-4 text-sky-200 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                            <span>لوحة المؤشرات</span>
                        </a>
                    @else
                        <a
                            href="{{ route('dashboard.analytics') }}"
                            class="inline-flex h-9 sm:h-10 shrink-0 items-center gap-2 rounded-xl border border-cyan-300/60 bg-gradient-to-l from-sky-500/35 via-cyan-500/25 to-emerald-400/25 px-3 sm:px-4 text-xs sm:text-sm font-black text-white shadow-sm ring-1 ring-sky-300/25 hover:from-sky-400/50 hover:to-emerald-400/35 transition"
                        >
                            <svg class="h-4 w-4 text-cyan-200 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                            </svg>
                            <span>الرسوم البيانية</span>
                        </a>
                    @endif
                @endif

                @if (! request()->routeIs('dashboard', 'dashboard.analytics'))
                    <div class="hidden sm:block min-w-0">
                        <h1 class="truncate text-base sm:text-lg font-extrabold text-white">@yield('page_title')</h1>
                        <p class="hidden md:block truncate text-xs text-sky-200/80">@yield('page_subtitle')</p>
                    </div>
                @endif
            </div>

            {{-- Center: المكتب التنفيذي + مؤشرات إدارة المعدات + تاريخ اليوم --}}
            @if (request()->routeIs('dashboard', 'dashboard.analytics'))
                <div class="flex flex-1 flex-wrap items-center justify-center gap-1.5 sm:gap-3 min-w-0">
                    <h1 class="text-base sm:text-2xl lg:text-[26px] font-black tracking-tight text-white whitespace-nowrap drop-shadow-xs">المكتب التنفيذي</h1>

                    <span class="hidden sm:inline-block h-6 w-0.5 rounded-full bg-gradient-to-b from-sky-300 via-cyan-300 to-sky-500/40"></span>

                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-sky-300/50 bg-gradient-to-l from-sky-400/25 via-cyan-400/20 to-sky-300/15 px-2.5 py-0.5 sm:px-4 sm:py-1 text-sm sm:text-xl lg:text-2xl font-black text-sky-100 shadow-sm whitespace-nowrap">
                        <span class="inline-block h-2 w-2 rounded-full bg-sky-300 ring-2 ring-sky-300/40"></span>
                        <span>مؤشرات إدارة المعدات</span>
                    </span>

                    <div
                        x-data="{
                            todayFormatted: @js(now()->locale($appLocale)->translatedFormat('l').' — '.now()->format('d/m/Y')),
                            updateToday() {
                                const now = new Date();
                                const localeCode = document.documentElement.lang === 'en' ? 'en-US' : 'ar-SA';
                                const weekday = new Intl.DateTimeFormat(localeCode, { weekday: 'long' }).format(now);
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
                        class="inline-flex items-center gap-1.5 rounded-full border border-sky-300/40 bg-white/10 px-2.5 py-0.5 sm:px-3.5 sm:py-1 text-[11px] sm:text-sm font-black text-white tabular-nums whitespace-nowrap shadow-xs"
                    >
                        <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 text-sky-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        <span x-text="todayFormatted">{{ now()->locale($appLocale)->translatedFormat('l').' — '.now()->format('d/m/Y') }}</span>
                    </div>
                </div>
            @else
                <div class="flex-1 text-center min-w-0">
                    <h1 class="truncate text-lg sm:text-3xl font-black tracking-tight text-white">المكتب التنفيذي</h1>
                </div>
            @endif

            {{-- End (Far Left in RTL / Far Right in LTR): Language Switcher + هيثم نبيل --}}
            <div class="flex items-center gap-2 shrink-0">
                {{-- Language Switcher Box (اللغة: العربية / English) --}}
                <div class="relative" x-data="{ langOpen: false }" @click.outside="langOpen = false">
                    <button
                        type="button"
                        @click="langOpen = !langOpen"
                        class="inline-flex h-9 sm:h-11 items-center gap-1.5 rounded-lg sm:rounded-xl border border-sky-300/40 bg-white/12 px-2.5 sm:px-3.5 text-xs sm:text-sm font-black text-white shadow-sm hover:bg-white/20 hover:border-sky-300/70 transition cursor-pointer"
                        aria-label="تغيير اللغة"
                    >
                        <svg class="h-4 w-4 text-sky-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                        </svg>
                        <span>اللغة</span>
                        <span class="rounded-md bg-sky-400/25 px-1.5 py-0.5 text-[10px] font-black text-sky-100 ring-1 ring-sky-300/35">
                            {{ $appLocale === 'en' ? 'EN' : 'AR' }}
                        </span>
                        <svg class="h-3.5 w-3.5 text-sky-200 transition-transform" :class="langOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div
                        x-show="langOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-120"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="absolute end-0 mt-2 w-44 overflow-hidden rounded-xl border border-sky-200 bg-white py-1.5 text-slate-900 shadow-xl shadow-sky-950/25 ring-1 ring-black/5 z-50"
                    >
                        <a
                            href="{{ route('locale.switch', ['locale' => 'ar']) }}"
                            class="flex items-center justify-between px-3.5 py-2 text-sm font-black transition {{ $appLocale === 'ar' ? 'bg-[#e8f1fb] text-sky-900' : 'text-slate-700 hover:bg-slate-50' }}"
                        >
                            <span>العربية</span>
                            @if ($appLocale === 'ar')
                                <span class="text-xs font-black text-sky-700">✓</span>
                            @endif
                        </a>
                        <a
                            href="{{ route('locale.switch', ['locale' => 'en']) }}"
                            class="flex items-center justify-between px-3.5 py-2 text-sm font-black transition {{ $appLocale === 'en' ? 'bg-[#e8f1fb] text-sky-900' : 'text-slate-700 hover:bg-slate-50' }}"
                        >
                            <span>English</span>
                            @if ($appLocale === 'en')
                                <span class="text-xs font-black text-sky-700">✓</span>
                            @endif
                        </a>
                    </div>
                </div>

                <span class="inline-flex items-center rounded-lg sm:rounded-xl border border-sky-300/40 bg-white/12 px-2.5 py-1 sm:px-4 sm:py-1.5 text-xs sm:text-2xl font-black text-white shadow-sm">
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
            $lastWorkingDayLabel = $lastWorkingDay->locale($appLocale)->translatedFormat('l').' — '.$lastWorkingDay->format('d/m/Y');
        @endphp
        <div
            class="executive-ticker-viewport flex h-12 sm:h-14 items-center border-b border-sky-200/90 bg-white px-4 shadow-2xs"
            x-data="{
                yesterdayDate: @js($lastWorkingDayLabel),
                updateYesterdayDate() {
                    const target = new Date(Date.now() - 86400000);
                    if (target.getDay() === 5) {
                        target.setDate(target.getDate() - 1);
                    }
                    const localeCode = document.documentElement.lang === 'en' ? 'en-US' : 'ar-SA';
                    const weekday = new Intl.DateTimeFormat(localeCode, { weekday: 'long' }).format(target);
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
                <span class="inline-block h-3 w-3 shrink-0 rounded-full bg-sky-600 ring-4 ring-sky-100"></span>
                <span class="text-xl sm:text-2xl lg:text-3xl font-black tracking-wide text-slate-950">متابعة مؤشرات إدارة المعدات</span>
                <span class="text-xl sm:text-2xl font-black text-sky-300">—</span>
                <span class="text-xl sm:text-2xl lg:text-3xl font-black tracking-wide text-slate-900">كل البيانات محدثة إلى يوم</span>
                <span
                    x-text="yesterdayDate"
                    class="inline-flex items-center rounded-lg bg-[#e8f1fb] px-3 py-0.5 text-xl sm:text-2xl lg:text-3xl font-black text-sky-900 ring-1 ring-inset ring-sky-300/80 tabular-nums"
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

