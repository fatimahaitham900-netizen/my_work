@php
    $appLocale = app()->getLocale() === 'en' ? 'en' : 'ar';
    $isRtl = $appLocale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $appLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>تسجيل الدخول — {{ config('app.name') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#060b18] text-slate-100 antialiased">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-[#060b18] via-[#0c1a38] to-[#062028] px-4 py-12">
        {{-- Vibrant Ambient Glows --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-32 start-1/4 h-[28rem] w-[28rem] rounded-full bg-emerald-500/25 blur-3xl"></div>
            <div class="absolute top-1/3 -end-20 h-[26rem] w-[26rem] rounded-full bg-cyan-500/20 blur-3xl"></div>
            <div class="absolute -bottom-32 start-10 h-[24rem] w-[24rem] rounded-full bg-indigo-500/25 blur-3xl"></div>
            <div class="absolute inset-0 bg-[radial-gradient(rgba(56,189,248,0.08)_1px,transparent_1px)] [background-size:28px_28px]"></div>
        </div>

        <div class="relative w-full max-w-4xl">
            {{-- Header Brand (Right) & Executive Title (Left) --}}
            <div class="mb-7 flex flex-col items-center justify-between gap-4 sm:flex-row sm:px-2">
                <div class="inline-flex items-center gap-4 rounded-2xl border border-sky-200/80 bg-white/95 px-5 py-2.5 shadow-2xl shadow-sky-950/60 ring-4 ring-sky-400/20">
                    <img
                        src="{{ asset('images/almasar-logo.png') }}"
                        alt="شركة المسار الحديث"
                        class="h-12 sm:h-14 w-auto object-contain"
                    >
                    <span class="h-10 w-px bg-sky-200"></span>
                    <div class="text-right">
                        <p class="text-lg sm:text-xl font-black tracking-tight text-slate-900 leading-tight">شركة المسار الحديث</p>
                        <p class="text-xs sm:text-sm font-bold tracking-wide text-sky-700 mt-0.5">Al-Masar Al-Hadeth Co. Ltd</p>
                    </div>
                </div>

                <div class="text-center sm:text-left">
                    <h1 class="bg-gradient-to-l from-white via-sky-100 to-cyan-200 bg-clip-text text-3xl sm:text-4xl font-black text-transparent drop-shadow-xs">
                        المكتب التنفيذي
                    </h1>
                    <p class="mt-1 text-base sm:text-lg font-bold text-sky-200/90">نظام متابعة إدارة المعدات</p>
                </div>
            </div>

            {{-- Glowing Gradient Frame around Main Card --}}
            <div class="rounded-[1.6rem] bg-gradient-to-br from-emerald-400/60 via-cyan-400/40 to-indigo-500/60 p-[1.5px] shadow-2xl shadow-cyan-950/60">
                <div class="overflow-hidden rounded-[1.5rem] bg-slate-900/95 backdrop-blur-xl lg:grid lg:grid-cols-12">
                    {{-- System Illustrative Showcase Panel --}}
                    <div class="relative hidden lg:flex lg:col-span-6 flex-col justify-between overflow-hidden bg-gradient-to-br from-emerald-950/75 via-slate-900 to-indigo-950/80 p-8 border-e border-cyan-400/20">
                        <div class="pointer-events-none absolute -top-16 -end-16 h-56 w-56 rounded-full bg-emerald-400/15 blur-3xl"></div>
                        <div class="relative z-10">
                            <h2 class="text-xl sm:text-2xl font-black text-white leading-relaxed tracking-wide">
                                متابعة شاملة للمعدات والسائقين والورش والأوراق النظامية والانحرافات والدعم المالي
                            </h2>
                        </div>

                        {{-- Image illustration --}}
                        <div class="relative my-6 overflow-hidden rounded-2xl border border-emerald-400/30 bg-slate-950 shadow-2xl shadow-emerald-950/70 ring-1 ring-cyan-400/20 group">
                            <img
                                src="{{ asset('images/fleet-system-hero.jpg') }}"
                                alt="نظام متابعة انحرافات إدارة المعدات"
                                class="h-64 w-full object-cover object-center transition-transform duration-700 group-hover:scale-105"
                                loading="eager"
                            >
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-cyan-500/10"></div>
                        </div>

                        <div class="relative z-10 flex items-center justify-between text-xs border-t border-cyan-400/20 pt-4">
                            <span class="font-bold text-slate-200">إدارة المعدات — المكتب التنفيذي</span>
                            <span class="rounded-full bg-amber-400/15 px-3 py-0.5 text-amber-300 font-black ring-1 ring-amber-400/30">2026/2027</span>
                        </div>
                    </div>

                    {{-- Login Form Panel --}}
                    <div class="lg:col-span-6 p-7 sm:p-10 flex flex-col justify-center bg-gradient-to-b from-slate-900/95 to-slate-950/95">
                        {{-- Mobile/Tablet Image Header --}}
                        <div class="block lg:hidden mb-6 overflow-hidden rounded-2xl border border-emerald-400/30 shadow-lg">
                            <img
                                src="{{ asset('images/fleet-system-hero.jpg') }}"
                                alt="نظام متابعة انحرافات إدارة المعدات"
                                class="h-48 w-full object-cover object-center"
                            >
                        </div>

                        <div class="mb-6">
                            <h3 class="text-xl font-black text-white">تسجيل الدخول</h3>
                            <p class="mt-1 text-xs font-medium text-slate-400">أدخل اسم المستخدم وكلمة المرور للوصول إلى لوحة المؤشرات</p>
                        </div>

                        @if ($errors->any())
                            <div class="mb-6 rounded-2xl border border-rose-400/50 bg-rose-500/15 p-4 text-sm text-rose-100 shadow-sm">
                                <p class="font-bold">{{ $errors->first() }}</p>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                            @csrf

                            <div>
                                <label for="email" class="block text-sm font-bold text-cyan-100 mb-2">اسم المستخدم أو البريد الإلكتروني</label>
                                <input
                                    id="email"
                                    name="email"
                                    type="text"
                                    value="{{ old('email', 'هيثم') }}"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="هيثم"
                                    class="block w-full rounded-xl border border-slate-700/90 bg-slate-950/85 px-4 py-3 text-sm font-semibold text-white placeholder-slate-500 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/30 focus:outline-none transition"
                                >
                            </div>

                            <div>
                                <label for="password" class="block text-sm font-bold text-cyan-100 mb-2">كلمة المرور</label>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="block w-full rounded-xl border border-slate-700/90 bg-slate-950/85 px-4 py-3 text-sm font-semibold text-white placeholder-slate-500 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/30 focus:outline-none transition"
                                >
                            </div>

                            <div class="flex items-center justify-between">
                                <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-300 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="remember"
                                        value="1"
                                        @checked(old('remember'))
                                        class="h-4 w-4 rounded border-cyan-500/50 bg-slate-950 text-emerald-400 focus:ring-cyan-400/40"
                                    >
                                    <span>تذكر الجلسة على هذا الجهاز</span>
                                </label>
                            </div>

                            <button
                                type="submit"
                                class="w-full rounded-xl bg-gradient-to-l from-emerald-400 via-teal-400 to-cyan-400 px-4 py-3.5 text-sm font-black text-slate-950 shadow-xl shadow-emerald-500/25 hover:from-emerald-300 hover:via-teal-300 hover:to-cyan-300 focus:ring-2 focus:ring-cyan-300 focus:outline-none transition cursor-pointer"
                            >
                                تسجيل الدخول إلى لوحة المؤشرات
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
