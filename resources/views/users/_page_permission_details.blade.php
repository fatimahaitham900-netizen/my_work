{{--
    Fine-grained permission details for a single system page:
    every summary card ("المربعات") of the page + the shared data actions.

    @param string $pageKey   Registry key from App\Support\SystemPages
    @param string $stateVar  Alpine expression holding granted values (e.g. pageDetails / editUser.page_details)
    @param string $pagesVar  Alpine expression holding the allowed pages array (e.g. selectedPages)
--}}
@php
    $stateVar = $stateVar ?? 'pageDetails';
    $pagesVar = $pagesVar ?? 'selectedPages';
    $cards = \App\Support\SystemPages::cards()[$pageKey] ?? [];
    $actions = \App\Support\SystemPages::actions();
@endphp

<div
    x-show="{{ $pagesVar }}.includes(@js($pageKey))"
    x-cloak
    class="mt-1 space-y-1.5 border-t border-dashed border-slate-200 bg-slate-50/70 px-3 pb-2.5 pt-2"
>
    <p class="text-[10px] font-black tracking-wide text-slate-500">تفصيل الصلاحيات داخل الصفحة</p>

    {{-- Always submits this page's key so "nothing checked" is stored as an empty list --}}
    <input type="hidden" name="page_permissions[{{ $pageKey }}][]" value="__none__">

    @if (count($cards) > 0)
        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
            @foreach ($cards as $index => $cardLabel)
                <label
                    class="flex cursor-pointer select-none items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-bold text-slate-700 transition hover:border-emerald-400 hover:bg-emerald-50/40"
                    title="{{ $cardLabel }}"
                >
                    <input
                        type="checkbox"
                        name="page_permissions[{{ $pageKey }}][]"
                        value="card_{{ $index + 1 }}"
                        x-model="{{ $stateVar }}[@js($pageKey)]"
                        class="h-3.5 w-3.5 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                    >
                    <span class="truncate">{{ $cardLabel }}</span>
                </label>
            @endforeach
        </div>
    @else
        <p class="text-[10px] font-bold text-slate-400">لا توجد مربعات ملخص بعرض في هذه الصفحة.</p>
    @endif

    <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
        @foreach ($actions as $actionKey => $actionLabel)
            <label
                class="flex cursor-pointer select-none items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-bold text-slate-700 transition hover:border-emerald-400 hover:bg-emerald-50/40"
            >
                <input
                    type="checkbox"
                    name="page_permissions[{{ $pageKey }}][]"
                    value="{{ $actionKey }}"
                    x-model="{{ $stateVar }}[@js($pageKey)]"
                    class="h-3.5 w-3.5 shrink-0 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                >
                <span class="truncate">{{ $actionLabel }}</span>
            </label>
        @endforeach
    </div>
</div>
