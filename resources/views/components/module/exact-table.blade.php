@props([
    'records',
    'headers' => [],
    'emptyMessage' => 'لا توجد سجلات مطابقة لمعايير البحث',
    'footerTotalLabel' => null,
    'footerTotalValue' => null,
])

@php
    $colCount = count($headers);
    $density = match (true) {
        $colCount >= 11 => 'compact',
        $colCount >= 7 => 'medium',
        default => 'spacious',
    };

    $thPadding = match ($density) {
        'compact' => 'px-2.5 py-3 text-[11px] sm:text-xs leading-snug',
        'medium' => 'px-3 py-3.5 text-xs leading-snug',
        default => 'px-4 py-4 text-[13px]',
    };

    $tdPadding = match ($density) {
        'compact' => 'px-2.5 py-2.5 text-[11px] sm:text-xs leading-relaxed',
        'medium' => 'px-3 py-3 text-xs sm:text-[13px] leading-relaxed',
        default => 'px-4 py-3.5 text-sm leading-relaxed',
    };

    $maxCellWidth = match ($density) {
        'compact' => 'max-w-[170px]',
        'medium' => 'max-w-[210px]',
        default => 'max-w-[290px]',
    };

    $classifyHeader = static function (string $header): string {
        $clean = trim($header);
        $lower = mb_strtolower($clean, 'UTF-8');
        if (in_array($lower, ['م', 'م.', '#', 'ت', 'تسلسل', 'no', 'no.', 'sn', 's/n'], true)) {
            return 'serial';
        }
        foreach (['الموقف', 'حالة', 'الحالة', 'الحاله', 'status'] as $k) {
            if (mb_stripos($clean, $k) !== false && mb_stripos($clean, 'ملاحظ') === false) {
                return 'status';
            }
        }
        foreach (['مبلغ', 'قيمة', 'القيمة', 'راتب', 'الراتب', 'تكلفة', 'التكلفة', 'تعويض', 'الإيجار', 'الايجار', 'amount', 'salary', 'cost'] as $k) {
            if (mb_stripos($clean, $k) !== false) {
                return 'money';
            }
        }
        foreach (['أيام', 'ايام', 'مدة التوقف', 'days'] as $k) {
            if (mb_stripos($clean, $k) !== false) {
                return 'days';
            }
        }
        foreach (['حجم العطل', 'درجة العطل', 'الخطورة', 'severity'] as $k) {
            if (mb_stripos($clean, $k) !== false) {
                return 'severity';
            }
        }

        return 'default';
    };

    $headerKinds = [];
    foreach ($headers as $h) {
        $headerKinds[$h] = $classifyHeader((string) $h);
    }
@endphp

<div class="max-h-[76vh] overflow-auto bg-white">
    <table class="w-full min-w-full border-collapse border-2 border-slate-900 text-sm">
        <thead class="sticky top-0 z-20 bg-slate-950 font-black text-white shadow-md">
            <tr>
                @foreach ($headers as $header)
                    <th
                        scope="col"
                        class="sticky top-0 z-20 border-b-2 border-slate-600 {{ ! $loop->last ? 'border-e-2 border-slate-600' : '' }} bg-slate-950 {{ $thPadding }} {{ $colCount >= 7 ? 'whitespace-normal' : 'whitespace-nowrap' }} text-center align-middle tracking-tight"
                    >
                        {{ $header }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody class="bg-white">
            @forelse ($records as $record)
                @php
                    $autoRowNumber = ($records->firstItem() ?? 1) + $loop->index;
                @endphp
                <tr class="border-b-2 border-slate-700 odd:bg-white even:bg-slate-100/75 hover:bg-sky-50/80 transition-colors">
                    @foreach ($headers as $header)
                        @php
                            $kind = $headerKinds[$header] ?? 'default';
                            $displayValue = $kind === 'serial'
                                ? (string) $autoRowNumber
                                : \App\Support\ExtraColumns::exactValue($record, $header);
                            $isLtr = $kind !== 'serial' && $displayValue !== '—' && (bool) preg_match('/^[A-Za-z0-9_\-\/\.,:\s%]+$/', $displayValue);
                            $isShortCodeOrDate = $kind === 'serial'
                                || $displayValue === '—'
                                || ($isLtr && mb_strlen($displayValue, 'UTF-8') <= 20)
                                || (bool) preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}$/', $displayValue);
                            $wrapClass = $isShortCodeOrDate
                                ? 'whitespace-nowrap'
                                : "whitespace-normal break-words {$maxCellWidth}";

                            $cellAccent = match (true) {
                                $kind === 'serial' || $loop->first => 'bg-slate-200/70 text-slate-950 font-black',
                                $kind === 'money' && $displayValue !== '—' => 'bg-emerald-50/40 text-emerald-950',
                                $kind === 'days' && $displayValue !== '—' => 'bg-rose-50/75 text-rose-700 font-black',
                                default => 'text-slate-950',
                            };

                            $statusPillClass = null;
                            if ($kind === 'status' && $displayValue !== '—') {
                                $statusPillClass = match (true) {
                                    str_contains($displayValue, 'نشط') || str_contains($displayValue, 'تشغيل') || str_contains($displayValue, 'مكتمل') || str_contains($displayValue, 'تم التعويض') || str_contains($displayValue, 'تم الاصلاح') || str_contains($displayValue, 'تم الإصلاح') => 'bg-emerald-100/90 text-emerald-950 ring-1 ring-inset ring-emerald-600/30',
                                    str_contains($displayValue, 'متعطل') || str_contains($displayValue, 'منتهي') || str_contains($displayValue, 'متأخر') || str_contains($displayValue, 'مرفوض') => 'bg-rose-100/90 text-rose-950 ring-1 ring-inset ring-rose-600/30',
                                    str_contains($displayValue, 'بانتظار') || str_contains($displayValue, 'انتظار') || str_contains($displayValue, 'متوقف') || str_contains($displayValue, 'بدون') || str_contains($displayValue, 'تحت') || str_contains($displayValue, 'قيد') => 'bg-amber-100/90 text-amber-950 ring-1 ring-inset ring-amber-600/35',
                                    default => 'bg-sky-100/80 text-sky-950 ring-1 ring-inset ring-sky-600/25',
                                };
                            }
                            $severityPillClass = null;
                            if ($kind === 'severity' && $displayValue !== '—') {
                                $severityPillClass = match (true) {
                                    str_contains($displayValue, 'ثقيل') || str_contains($displayValue, 'حرج') => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/30',
                                    str_contains($displayValue, 'متوسط') => 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-600/30',
                                    default => 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-600/25',
                                };
                            }
                        @endphp
                        <td
                            @if ($isLtr) dir="ltr" @endif
                            class="{{ ! $loop->last ? 'border-e-2 border-slate-500' : '' }} {{ $cellAccent }} {{ $tdPadding }} {{ $wrapClass }} text-center align-middle font-bold tabular-nums"
                        >
                            @if ($displayValue === '—')
                                <span class="font-semibold text-slate-300">—</span>
                            @elseif ($kind === 'days')
                                <span class="inline-flex items-center justify-center rounded-lg bg-rose-100 px-2.5 py-0.5 text-xs sm:text-sm font-black text-rose-700 ring-1 ring-inset ring-rose-600/30 tabular-nums">
                                    {{ $displayValue }}
                                </span>
                            @elseif ($severityPillClass !== null)
                                <span class="inline-flex items-center justify-center rounded-full px-2.5 py-0.5 text-[11px] sm:text-xs font-black {{ $severityPillClass }}">
                                    {{ $displayValue }}
                                </span>
                            @elseif ($statusPillClass !== null)
                                <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-0.5 text-[11px] sm:text-xs font-extrabold leading-snug {{ $statusPillClass }}">
                                    {{ $displayValue }}
                                </span>
                            @else
                                {{ $displayValue }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($headers)) }}" class="px-6 py-12 text-center">
                        <p class="text-base font-black text-slate-900">{{ $emptyMessage }}</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($footerTotalLabel !== null && $footerTotalValue !== null && $records->total() > 0)
            <tfoot class="sticky bottom-0 z-10 bg-slate-950 text-sm font-black text-white shadow-inner">
                <tr class="border-t-2 border-slate-700">
                    <td colspan="{{ max(1, count($headers)) }}" class="px-4 py-3.5 text-center">
                        <span>{{ $footerTotalLabel }}:</span>
                        <span class="ms-2 inline-flex items-center rounded-lg bg-emerald-700 px-3 py-1 text-sm font-black text-white tabular-nums">
                            {{ $footerTotalValue }}
                        </span>
                    </td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>

<x-module.pagination :paginator="$records" />
