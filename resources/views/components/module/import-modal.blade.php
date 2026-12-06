@props([
    'action',
    'templateUrl',
    'title' => 'استيراد وتحديث البيانات',
    'badge' => 'تحديث مباشر بالملف',
    'hiddenFields' => [],
])

<div
    x-data="{ open: false }"
    x-show="open"
    x-cloak
    @open-import-modal.window="open = true"
    @keydown.escape.window="open = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs overflow-y-auto"
>
    {{-- Dialog Card --}}
    <div
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
    >
        {{-- Dark Navy Header --}}
        <div class="flex items-center justify-between bg-slate-950 px-5 py-4 text-white">
            <h3 class="text-base font-black">{{ $title }}</h3>
            <button type="button" @click="open = false" class="text-slate-300 hover:text-white transition cursor-pointer">✕</button>
        </div>

        {{-- Upload Form --}}
        <form
            method="POST"
            action="{{ parse_url($action, PHP_URL_PATH) ?: $action }}"
            enctype="multipart/form-data"
            class="space-y-4 p-5"
            x-data="{ submitting: false }"
            @submit="submitting = true"
        >
            @csrf

            @foreach ($hiddenFields as $fieldName => $fieldValue)
                @if ($fieldValue !== null && $fieldValue !== '')
                    <input type="hidden" name="{{ $fieldName }}" value="{{ $fieldValue }}">
                @endif
            @endforeach

            @if ($errors->has('file'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-800">
                    {{ $errors->first('file') }}
                </div>
            @endif

            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-950">
                ارفع ملف <strong>Excel أو CSV</strong> لتحديث وإسقاط البيانات مباشرة على الجدول حسب الأعمدة والصفوف.
            </div>

            <div>
                <label class="block text-xs font-black text-slate-700 mb-1.5">تاريخ التقرير (اختياري — يُقرأ تلقائياً من الملف أو يُستخدم هذا التاريخ)</label>
                <input
                    type="date"
                    name="report_date"
                    value="{{ now()->subDay()->format('Y-m-d') }}"
                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none"
                >
            </div>

            <div>
                <label class="block text-xs font-black text-slate-700 mb-1.5">اختر ملف Excel أو CSV</label>
                <input
                    type="file"
                    name="file"
                    required
                    accept=".xlsx,.xls,.csv,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none"
                >
                <p class="mt-1.5 text-[11px] font-bold text-slate-500">الصيغ المدعومة: XLSX، XLS، CSV حتى 20 ميجابايت</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                <a href="{{ $templateUrl }}" class="text-xs font-black text-indigo-700 hover:underline">تحميل نموذج Excel الجاهز</a>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="open = false"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                    >
                        إلغاء
                    </button>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-950 px-5 py-2 text-xs font-black text-white hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                        <svg x-show="submitting" x-cloak class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'جاري الاستيراد...' : 'استيراد وتحديث البيانات'">استيراد وتحديث البيانات</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
