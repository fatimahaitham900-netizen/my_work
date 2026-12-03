@extends('layouts.app')

@section('title', 'إدارة المستخدمين والصلاحيات')
@section('page_title', 'إدارة المستخدمين')
@section('page_subtitle', 'إنشاء المستخدمين وتحديد صلاحيات الوصول لكل صفحة في النظام (قائمة اختيار الصفحات المسموحة)')

@section('content')
    @php
        $totalUsers = $users->count();
        $activeUsers = $users->where('is_active', true)->count();
        $totalSystemPages = count($systemPages);
        $allPageKeys = array_keys($systemPages);
    @endphp

    <div
        x-data="{
            createModalOpen: false,
            editModalOpen: false,
            allPageKeys: @js($allPageKeys),
            createPages: @js($allPageKeys),
            editUser: {
                id: null,
                actionUrl: '',
                name: '',
                email: '',
                job_title: '',
                role: 'executive_viewer',
                is_active: true,
                is_locked_admin: false,
                allowed_pages: []
            },
            openCreateModal() {
                this.createPages = [...this.allPageKeys];
                this.createModalOpen = true;
            },
            openEditModal(userPayload) {
                this.editUser = {
                    ...userPayload,
                    allowed_pages: Array.isArray(userPayload.allowed_pages) ? [...userPayload.allowed_pages] : [...this.allPageKeys]
                };
                this.editModalOpen = true;
            }
        }"
        class="space-y-5"
    >
        {{-- Top KPI Strip --}}
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border-2 border-slate-900 bg-white p-4 shadow-xs">
                <p class="text-xs font-black text-slate-500">إجمالي المستخدمين</p>
                <p class="mt-1.5 text-2xl sm:text-3xl font-black text-slate-950 tabular-nums">{{ $totalUsers }}</p>
            </div>
            <div class="rounded-2xl border-2 border-emerald-700 bg-emerald-50/60 p-4 shadow-xs">
                <p class="text-xs font-black text-emerald-900">الحسابات النشطة</p>
                <p class="mt-1.5 text-2xl sm:text-3xl font-black text-emerald-800 tabular-nums">{{ $activeUsers }}</p>
            </div>
            <div class="rounded-2xl border-2 border-sky-700 bg-sky-50/60 p-4 shadow-xs">
                <p class="text-xs font-black text-sky-900">صفحات النظام المتاحة</p>
                <p class="mt-1.5 text-2xl sm:text-3xl font-black text-sky-900 tabular-nums">{{ $totalSystemPages }}</p>
            </div>
            <div class="rounded-2xl border-2 border-indigo-900 bg-slate-950 p-4 text-white shadow-xs">
                <p class="text-xs font-black text-emerald-300">مدير النظام الرئيسي</p>
                <p class="mt-1.5 text-xl sm:text-2xl font-black text-white">هيثم (الأدمن)</p>
            </div>
        </section>

        {{-- Action Toolbar --}}
        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-xs">
            <div>
                <h2 class="text-base sm:text-lg font-black text-slate-950">قائمة المستخدمين وصلاحيات الصفحات</h2>
                <p class="mt-0.5 text-xs sm:text-sm font-semibold text-slate-500">
                    اختر الصفحات المسموحة لكل مستخدم عبر قائمة التحديد (Checklist)، مع بقاء حساب <strong class="text-slate-900">هيثم</strong> هو الأدمن الرئيسي بكامل الصلاحيات.
                </p>
            </div>
            <button
                type="button"
                @click="openCreateModal()"
                class="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-xs sm:text-sm font-black text-white shadow-xs hover:bg-emerald-700 transition cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                </svg>
                <span>إضافة مستخدم جديد</span>
            </button>
        </section>

        {{-- Users List & Inline Page Access Checklists --}}
        <section class="space-y-3">
            @foreach ($users as $managedUser)
                @php
                    $isLockedAdmin = $managedUser->isProtectedAdmin() || $managedUser->isAdmin() || $managedUser->id === auth()->id();
                    $userAllowedKeys = $managedUser->allowedPageKeys();
                    $userEditPayload = [
                        'id' => $managedUser->id,
                        'actionUrl' => route('users.update', $managedUser),
                        'name' => $managedUser->name,
                        'email' => $managedUser->email,
                        'job_title' => $managedUser->job_title ?? '',
                        'role' => $managedUser->role->value,
                        'is_active' => (bool) $managedUser->is_active,
                        'is_locked_admin' => $isLockedAdmin,
                        'allowed_pages' => $userAllowedKeys,
                    ];
                @endphp

                <div
                    x-data="{
                        checklistOpen: false,
                        selectedPages: @js($userAllowedKeys),
                        allKeys: @js($allPageKeys),
                        selectAll() {
                            this.selectedPages = [...this.allKeys];
                        },
                        clearAll() {
                            this.selectedPages = [];
                        }
                    }"
                    class="overflow-hidden rounded-2xl border-2 {{ $isLockedAdmin ? 'border-slate-900 bg-white' : 'border-slate-200 bg-white' }} shadow-xs transition"
                >
                    <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                        {{-- User Identity --}}
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-black {{ $isLockedAdmin ? 'bg-slate-950 text-emerald-300 ring-2 ring-emerald-500/30' : 'bg-sky-50 text-sky-900 ring-1 ring-sky-600/20' }}">
                                {{ mb_substr($managedUser->name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-black text-slate-950">{{ $managedUser->name }}</h3>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-extrabold {{ $managedUser->role->badgeClasses() }}">
                                        {{ $managedUser->role->label() }}
                                    </span>
                                    @if ($managedUser->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-extrabold text-emerald-700 ring-1 ring-inset ring-emerald-600/25">
                                            نشط
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-extrabold text-rose-700 ring-1 ring-inset ring-rose-600/25">
                                            معطل
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-slate-500">
                                    <span dir="ltr" class="font-mono text-slate-700">{{ $managedUser->email }}</span>
                                    @if ($managedUser->job_title)
                                        <span>• {{ $managedUser->job_title }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Permission Summary & Actions --}}
                        <div class="flex flex-wrap items-center gap-2.5">
                            @if ($isLockedAdmin)
                                <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-600/30 bg-emerald-50 px-3.5 py-2 text-xs font-black text-emerald-900">
                                    <svg class="h-4 w-4 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                    </svg>
                                    <span>حساب الأدمن الرئيسي — وصول كامل لجميع الصفحات</span>
                                </span>

                                <button
                                    type="button"
                                    @click="openEditModal(@js($userEditPayload))"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-black text-slate-800 hover:bg-slate-100 transition cursor-pointer"
                                >
                                    تعديل البيانات
                                </button>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-black text-slate-800 ring-1 ring-inset ring-slate-300 tabular-nums">
                                    الصفحات المسموحة:
                                    <span class="text-indigo-700">{{ count($userAllowedKeys) }}</span>
                                    / {{ $totalSystemPages }}
                                </span>

                                <button
                                    type="button"
                                    @click="checklistOpen = !checklistOpen"
                                    :class="checklistOpen ? 'bg-indigo-700 text-white border-indigo-700' : 'bg-indigo-50 text-indigo-900 border-indigo-200 hover:bg-indigo-100'"
                                    class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-black transition cursor-pointer"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    <span x-text="checklistOpen ? 'إغلاق الصلاحيات' : 'صلاحيات الصفحات (تشك لست)'"></span>
                                </button>

                                <button
                                    type="button"
                                    @click="openEditModal(@js($userEditPayload))"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-black text-slate-800 hover:bg-slate-100 transition cursor-pointer"
                                >
                                    تعديل البيانات
                                </button>

                                <form
                                    method="POST"
                                    action="{{ route('users.destroy', $managedUser) }}"
                                    onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-black text-rose-700 hover:bg-rose-600 hover:text-white transition cursor-pointer"
                                    >
                                        حذف
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Inline Pages Checklist Form for Non-Admin Users --}}
                    @if (! $isLockedAdmin)
                        <form
                            x-show="checklistOpen"
                            x-cloak
                            x-transition
                            method="POST"
                            action="{{ route('users.permissions.update', $managedUser) }}"
                            class="border-t-2 border-slate-100 bg-slate-50/90 px-5 py-4 space-y-4"
                        >
                            @csrf
                            @method('PATCH')

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-black text-slate-950">تحديد الصفحات المسموح للمستخدم "{{ $managedUser->name }}" بالوصول إليها</p>
                                    <p class="text-xs font-semibold text-slate-500">الصفحات غير المحددة ستختفي من القائمة الجانبية ولن يتمكن المستخدم من فتحها.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="selectAll()"
                                        class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-800 hover:bg-emerald-100 transition cursor-pointer"
                                    >
                                        تحديد الكل
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAll()"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-black text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                                    >
                                        إلغاء التحديد
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($systemPages as $pageKey => $pageMeta)
                                    <label
                                        :class="selectedPages.includes(@js($pageKey)) ? 'border-emerald-600 bg-emerald-50/80 text-emerald-950 shadow-2xs' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                        class="flex items-center justify-between gap-2.5 rounded-xl border-2 px-3.5 py-2.5 text-xs sm:text-sm font-extrabold transition cursor-pointer select-none"
                                    >
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <input
                                                type="checkbox"
                                                name="allowed_pages[]"
                                                value="{{ $pageKey }}"
                                                x-model="selectedPages"
                                                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                            >
                                            <span class="truncate">{{ $pageMeta['label'] }}</span>
                                        </span>
                                        <span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">
                                            {{ $pageMeta['category'] }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                                <span class="text-xs font-black text-slate-600 tabular-nums">
                                    المحدد حالياً: <span class="text-emerald-700" x-text="selectedPages.length"></span> من {{ $totalSystemPages }} صفحة
                                </span>
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs sm:text-sm font-black text-white shadow-xs hover:bg-emerald-800 transition cursor-pointer"
                                >
                                    حفظ صلاحيات الصفحات
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- Create New User Modal --}}
        <div
            x-show="createModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div @click.away="createModalOpen = false" class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl border-2 border-slate-900 bg-white shadow-2xl">
                <div class="sticky top-0 z-10 flex items-center justify-between bg-slate-950 px-6 py-4 text-white">
                    <h3 class="text-base sm:text-lg font-black">إضافة مستخدم جديد وتحديد صفحاته</h3>
                    <button type="button" @click="createModalOpen = false" class="rounded-lg p-1 text-slate-300 hover:bg-slate-800 hover:text-white cursor-pointer">✕</button>
                </div>

                <form method="POST" action="{{ route('users.store') }}" class="p-6 space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">الاسم الكامل *</label>
                            <input type="text" name="name" required placeholder="مثال: أحمد محمد" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">البريد الإلكتروني (لتسجيل الدخول) *</label>
                            <input type="email" name="email" required dir="ltr" placeholder="user@fleet.local" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">كلمة المرور *</label>
                            <input type="password" name="password" required minlength="6" dir="ltr" placeholder="••••••••" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">نوع الصلاحية داخل الصفحات *</label>
                            <select name="role" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                                @foreach ($editableRoles as $roleOption)
                                    <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">المسمى الوظيفي</label>
                            <input type="text" name="job_title" placeholder="مثال: مشرف متابعة الأعطال" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-black text-slate-800 cursor-pointer w-full">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>تفعيل الحساب مباشرة للدخول للنظام</span>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-black text-slate-950">تشك لست الصفحات المسموحة لهذا المستخدم</p>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="createPages = [...allPageKeys]" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 cursor-pointer">تحديد الكل</button>
                                <button type="button" @click="createPages = []" class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-black text-slate-700 cursor-pointer">إلغاء الكل</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($systemPages as $pageKey => $pageMeta)
                                <label
                                    :class="createPages.includes(@js($pageKey)) ? 'border-emerald-600 bg-emerald-50/80 text-emerald-950' : 'border-slate-200 bg-white text-slate-700'"
                                    class="flex items-center gap-2.5 rounded-xl border-2 px-3 py-2 text-xs font-extrabold cursor-pointer select-none"
                                >
                                    <input type="checkbox" name="allowed_pages[]" value="{{ $pageKey }}" x-model="createPages" class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                                    <span class="truncate">{{ $pageMeta['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <button type="button" @click="createModalOpen = false" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-black text-slate-700 hover:bg-slate-100 cursor-pointer">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-slate-950 px-6 py-2.5 text-xs sm:text-sm font-black text-white hover:bg-emerald-700 transition cursor-pointer">حفظ وإنشاء المستخدم</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit User Modal --}}
        <div
            x-show="editModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div @click.away="editModalOpen = false" class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl border-2 border-slate-900 bg-white shadow-2xl">
                <div class="sticky top-0 z-10 flex items-center justify-between bg-slate-950 px-6 py-4 text-white">
                    <h3 class="text-base sm:text-lg font-black">تعديل بيانات المستخدم: <span x-text="editUser.name"></span></h3>
                    <button type="button" @click="editModalOpen = false" class="rounded-lg p-1 text-slate-300 hover:bg-slate-800 hover:text-white cursor-pointer">✕</button>
                </div>

                <form method="POST" :action="editUser.actionUrl" class="p-6 space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">الاسم الكامل *</label>
                            <input type="text" name="name" x-model="editUser.name" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">البريد الإلكتروني *</label>
                            <input type="email" name="email" x-model="editUser.email" required dir="ltr" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">كلمة مرور جديدة (اتركها فارغة للإبقاء على الحالية)</label>
                            <input type="password" name="password" minlength="6" dir="ltr" placeholder="••••••••" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-slate-700 mb-1.5">المسمى الوظيفي</label>
                            <input type="text" name="job_title" x-model="editUser.job_title" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                        </div>

                        <template x-if="!editUser.is_locked_admin">
                            <div>
                                <label class="block text-xs font-black text-slate-700 mb-1.5">الدور الوظيفي داخل الصفحات</label>
                                <select name="role" x-model="editUser.role" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-bold focus:border-slate-900 focus:outline-none">
                                    @foreach ($editableRoles as $roleOption)
                                        <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>

                        <template x-if="!editUser.is_locked_admin">
                            <div class="flex items-end pb-2">
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-black text-slate-800 cursor-pointer w-full">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" x-model="editUser.is_active" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>الحساب نشط ويحق له الدخول</span>
                                </label>
                            </div>
                        </template>
                    </div>

                    <template x-if="!editUser.is_locked_admin">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-black text-slate-950">تشك لست الصفحات المسموحة</p>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="editUser.allowed_pages = [...allPageKeys]" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 cursor-pointer">تحديد الكل</button>
                                    <button type="button" @click="editUser.allowed_pages = []" class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-black text-slate-700 cursor-pointer">إلغاء الكل</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($systemPages as $pageKey => $pageMeta)
                                    <label
                                        :class="editUser.allowed_pages.includes(@js($pageKey)) ? 'border-emerald-600 bg-emerald-50/80 text-emerald-950' : 'border-slate-200 bg-white text-slate-700'"
                                        class="flex items-center gap-2.5 rounded-xl border-2 px-3 py-2 text-xs font-extrabold cursor-pointer select-none"
                                    >
                                        <input type="checkbox" name="allowed_pages[]" value="{{ $pageKey }}" x-model="editUser.allowed_pages" class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                                        <span class="truncate">{{ $pageMeta['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </template>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                        <button type="button" @click="editModalOpen = false" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-black text-slate-700 hover:bg-slate-100 cursor-pointer">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-slate-950 px-6 py-2.5 text-xs sm:text-sm font-black text-white hover:bg-emerald-700 transition cursor-pointer">حفظ التعديلات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

