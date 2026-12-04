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

        $reportItems = collect(\App\Support\SystemPages::reportPages())
            ->filter(static fn (array $item): bool => $user === null || $user->canAccessPage($item['key']))
            ->map(static fn (array $item): array => [
                ...$item,
                'active' => request()->routeIs($item['pattern']),
            ])
            ->values()
            ->all();

        $isAnyReportActive = collect($reportItems)->contains('active', true);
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

            {{-- Collapsible "التقارير" Parent Menu Containing Permitted Report Pages --}}
            @if (count($reportItems) > 0)
            <div x-data="{ reportsOpen: @js($isAnyReportActive) }" class="space-y-1.5">
                <button
                    type="button"
                    @click="reportsOpen = !reportsOpen"
                    :aria-expanded="reportsOpen.toString()"
                    class="group flex w-full items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all cursor-pointer {{ $isAnyReportActive ? 'bg-slate-800/90 text-white shadow-xs ring-1 ring-white/10' : 'text-slate-200 hover:bg-slate-900 hover:text-white' }}"
                >
                    <span class="flex items-center gap-3 min-w-0">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isAnyReportActive ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-900 text-slate-400 group-hover:text-slate-200' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 0 0-1.883 2.542l.857 6a2.25 2.25 0 0 0 2.227 1.932H19.05a2.25 2.25 0 0 0 2.227-1.932l.857-6a2.25 2.25 0 0 0-1.883-2.542m-16.5 0V6A2.25 2.25 0 0 1 6 3.75h3.879a1.5 1.5 0 0 1 1.06.44l2.122 2.12a1.5 1.5 0 0 0 1.06.44H18A2.25 2.25 0 0 1 20.25 9v.776" />
                            </svg>
                        </span>
                        <span class="truncate">التقارير</span>
                    </span>

                    <span class="flex items-center gap-1.5 shrink-0">
                        <span class="inline-flex items-center justify-center rounded-full bg-emerald-500/15 px-2 py-0.5 text-[11px] font-bold text-emerald-300 ring-1 ring-emerald-500/25 tabular-nums">
                            {{ count($reportItems) }}
                        </span>
                        <svg
                            :class="reportsOpen ? 'rotate-180 text-emerald-400' : 'text-slate-400'"
                            class="h-4 w-4 transition-transform duration-200"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="2"
                            stroke="currentColor"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </span>
                </button>

                <div
                    x-show="reportsOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="space-y-1 border-s-2 border-slate-800 ms-4 ps-2.5 py-1"
                >
                    @foreach ($reportItems as $item)
                        @php
                            $moduleStat = $alerts['module_counts'][$item['key']] ?? null;
                            $badgeCount = $moduleStat ? $moduleStat['active'] : null;
                            $hasCritical = $moduleStat && $moduleStat['critical'] > 0;
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="group flex items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-xs font-semibold transition-all {{ $item['active'] ? 'bg-slate-800/95 text-white shadow-xs ring-1 ring-white/10' : 'text-slate-300 hover:bg-slate-900 hover:text-white' }}"
                        >
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $item['active'] ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-900 text-slate-400 group-hover:text-slate-200' }}">
                                    @switch($item['icon'])
                                        @case('transfer')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                            </svg>
                                            @break
                                        @case('stoppage')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            @break
                                        @case('unassigned')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                            </svg>
                                            @break
                                        @case('breakdown')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />
                                            </svg>
                                            @break
                                        @case('document')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            @break
                                        @case('violation')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
                                            </svg>
                                            @break
                                        @case('spare-parts')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                            </svg>
                                            @break
                                        @case('car-breakdown')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                            </svg>
                                            @break
                                        @case('idle-equipment')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 9v6m-4.5 0V9M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            @break
                                        @case('financial-support')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                                            </svg>
                                            @break
                                        @case('maintenance-deviation')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                                            </svg>
                                            @break
                                        @case('rental-equipment')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                            </svg>
                                            @break
                                        @case('registration-amendment')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                            </svg>
                                            @break
                                        @case('equipment-distribution')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                            </svg>
                                            @break
                                        @case('drivers')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                            </svg>
                                            @break
                                        @case('accident-claims')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
                                            </svg>
                                            @break
                                        @case('repair')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 0 1-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 1 1-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 0 1 6.336-4.486l-3.276 3.276a3.004 3.004 0 0 0 2.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852Z" />
                                            </svg>
                                            @break
                                        @case('overhaul')
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                            @break
                                    @endswitch
                                </span>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>

                            @if ($badgeCount !== null)
                                <span class="inline-flex shrink-0 items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $hasCritical ? 'bg-rose-500/20 text-rose-300 ring-1 ring-rose-500/30' : 'bg-slate-800 text-slate-300' }}">
                                    {{ $badgeCount }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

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
</body>
</html>

