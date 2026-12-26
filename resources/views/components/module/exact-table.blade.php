@props([
    'records',
    'headers' => [],
    'emptyMessage' => 'لا توجد سجلات مطابقة لمعايير البحث',
    'footerTotalLabel' => null,
    'footerTotalValue' => null,
    'greenHeaders' => [],
])

@php
    $classifyHeader = static function (string $header): string {
        $clean = trim($header);
        $lower = mb_strtolower($clean, 'UTF-8');

        if (in_array($lower, ['م', 'م.', '#', 'ت', 'تسلسل', 'no', 'no.', 'sn', 's/n'], true)) {
            return 'serial';
        }
        foreach (['الكود', 'كود المعدة', 'كود السيارة', 'كود المركبة', 'كود', 'code'] as $k) {
            if (mb_stripos($clean, $k) !== false) {
                return 'code';
            }
        }
        foreach (['الورشة', 'الورشه', 'الفرع', 'branch', 'workshop'] as $k) {
            if (mb_stripos($clean, $k) !== false) {
                return 'badge_location';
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
        foreach (['العطل', 'وصف', 'ملاحظ', 'السبب', 'التشخيص', 'notes', 'description'] as $k) {
            if (mb_stripos($clean, $k) !== false) {
                return 'long_text';
            }
        }

        return 'default';
    };

    if ($headers !== []) {
        $firstHeaderLower = mb_strtolower(trim((string) ($headers[0] ?? '')), 'UTF-8');
        if (! in_array($firstHeaderLower, ['م', 'م.', '#', 'ت', 'تسلسل', 'no', 'no.', 'sn', 's/n'], true)) {
            array_unshift($headers, 'م');
        }
    }

    $headerKinds = [];
    $isGreenHeader = [];
    foreach ($headers as $h) {
        $headerKinds[$h] = $classifyHeader((string) $h);
        $matchedGreen = false;
        foreach ((array) $greenHeaders as $g) {
            if ($g !== '' && mb_stripos((string) $h, (string) $g) !== false) {
                $matchedGreen = true;
                break;
            }
        }
        $isGreenHeader[$h] = $matchedGreen;
    }
@endphp

<div class="max-h-[76vh] overflow-auto bg-white">
    <table class="executive-excel-table min-w-max w-full text-sm">
        <thead class="sticky top-0 z-20 bg-slate-950 text-xs sm:text-sm font-black text-white shadow-md">
            <tr>
                @foreach ($headers as $header)
                    @php
                        $hKind = $headerKinds[$header] ?? 'default';
                        $hGreen = $isGreenHeader[$header] ?? false;
                        $thAccent = match (true) {
                            $hGreen => 'bg-emerald-900 text-emerald-100',
                            $hKind === 'days' => 'bg-rose-950 text-rose-200',
                            default => 'bg-slate-950 text-white',
                        };
                    @endphp
                    <th
                        scope="col"
                        class="sticky top-0 z-20 {{ $thAccent }} px-3.5 py-3.5 whitespace-nowrap text-center align-middle tracking-tight"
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
                <tr class="odd:bg-white even:bg-slate-50/90 hover:bg-sky-50/70 transition-colors">
                    @foreach ($headers as $header)
                        @php
                            $kind = $headerKinds[$header] ?? 'default';
                            $displayValue = $kind === 'serial'
                                ? (string) $autoRowNumber
                                : \App\Support\ExtraColumns::exactValue($record, $header);

                            $isLtr = $kind !== 'serial' && $displayValue !== '—' && (bool) preg_match('/^[A-Za-z0-9_\-\/\.,:\s%]+$/', $displayValue);

                            $wrapClass = match ($kind) {
                                'long_text' => 'min-w-[230px] max-w-[360px] whitespace-normal break-words text-start leading-relaxed',
                                'serial', 'code', 'badge_location', 'days', 'severity', 'status', 'money' => 'whitespace-nowrap text-center',
                                default => ($displayValue === '—' || mb_strlen($displayValue, 'UTF-8') <= 24)
                                    ? 'whitespace-nowrap text-center'
                                    : 'min-w-[160px] max-w-[260px] whitespace-normal break-words text-center leading-relaxed',
                            };

                            $isGreenCol = $isGreenHeader[$header] ?? false;
                            $cellAccent = match (true) {
                                $kind === 'serial' => 'bg-slate-100 text-slate-950 font-black',
                                $kind === 'money' && $displayValue !== '—' => 'bg-emerald-50/50 text-emerald-950 font-black',
                                $kind === 'days' && $displayValue !== '—' => 'bg-rose-50/80 text-rose-700 font-black',
                                default => 'text-slate-900',
                            };

                            $statusPillClass = null;
                            if ($kind === 'status' && $displayValue !== '—') {
                                $statusPillClass = match (true) {
                                    str_contains($displayValue, 'تم الاصلاح') || str_contains($displayValue, 'تم الإصلاح') || str_contains($displayValue, 'نشط') || str_contains($displayValue, 'تشغيل') || str_contains($displayValue, 'مكتمل') || str_contains($displayValue, 'تم التعويض') => 'bg-emerald-100 text-emerald-900 ring-1 ring-inset ring-emerald-600/35',
                                    str_contains($displayValue, 'دعم مالي') || str_contains($displayValue, 'متعطل') || str_contains($displayValue, 'منتهي') || str_contains($displayValue, 'متأخر') || str_contains($displayValue, 'مرفوض') => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/35',
                                    str_contains($displayValue, 'متوقف تسعير') => 'bg-orange-100 text-orange-900 ring-1 ring-inset ring-orange-600/35',
                                    str_contains($displayValue, 'توريد قطع') || str_contains($displayValue, 'بانتظار') || str_contains($displayValue, 'انتظار') || str_contains($displayValue, 'متوقف') || str_contains($displayValue, 'بدون') || str_contains($displayValue, 'تحت') || str_contains($displayValue, 'قيد') => 'bg-amber-100 text-amber-950 ring-1 ring-inset ring-amber-600/35',
                                    str_contains($displayValue, 'كشف') => 'bg-indigo-100 text-indigo-900 ring-1 ring-inset ring-indigo-600/35',
                                    str_contains($displayValue, 'نقل') => 'bg-purple-100 text-purple-900 ring-1 ring-inset ring-purple-600/35',
                                    str_contains($displayValue, 'مؤجل') => 'bg-slate-200 text-slate-800 ring-1 ring-inset ring-slate-500/30',
                                    default => 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-600/30',
                                };
                            }

                            $severityPillClass = null;
                            if ($kind === 'severity' && $displayValue !== '—') {
                                $severityPillClass = match (true) {
                                    str_contains($displayValue, 'ثقيل') || str_contains($displayValue, 'حرج') => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/35',
                                    str_contains($displayValue, 'متوسط') => 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-600/35',
                                    default => 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-600/30',
                                };
                            }
                        @endphp
                        <td
                            @if ($isLtr && $kind !== 'code') dir="ltr" @endif
                            class="{{ $cellAccent }} {{ $wrapClass }} px-3.5 py-3 text-sm font-bold align-middle tabular-nums"
                        >
                            @if ($displayValue === '—')
                                <span class="font-bold text-slate-400">—</span>
                            @elseif ($isGreenCol)
                                <span class="inline-block rounded-lg bg-emerald-100/95 px-3 py-1.5 text-xs sm:text-sm font-extrabold leading-relaxed text-emerald-950 ring-1 ring-inset ring-emerald-600/35">
                                    {{ $displayValue }}
                                </span>
                            @elseif ($kind === 'code')
                                <code dir="ltr" class="inline-block rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs sm:text-sm font-black text-slate-950 ring-1 ring-inset ring-slate-300">
                                    {{ $displayValue }}
                                </code>
                            @elseif ($kind === 'badge_location')
                                <span class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-xs sm:text-sm font-extrabold text-sky-900 ring-1 ring-inset ring-sky-600/25">
                                    {{ $displayValue }}
                                </span>
                            @elseif ($kind === 'days')
                                <span class="inline-flex items-center justify-center rounded-lg bg-rose-100 px-3 py-1 text-sm font-black text-rose-700 ring-1 ring-inset ring-rose-600/35 tabular-nums">
                                    {{ $displayValue }}
                                </span>
                            @elseif ($severityPillClass !== null)
                                <span class="inline-flex items-center justify-center rounded-full px-3 py-1 text-xs sm:text-sm font-black {{ $severityPillClass }}">
                                    {{ $displayValue }}
                                </span>
                            @elseif ($statusPillClass !== null)
                                <span class="inline-flex items-center justify-center rounded-full px-3 py-1 text-xs sm:text-sm font-extrabold leading-snug {{ $statusPillClass }}">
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
                <tr>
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
