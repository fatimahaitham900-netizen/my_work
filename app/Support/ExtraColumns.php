<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

final class ExtraColumns
{
    public const EXACT_KEY = '__exact__';

    /**
     * Collect exact ordered headers from an imported spreadsheet, if present.
     *
     * @param  iterable<int, object>  $records
     * @return list<string>
     */
    public static function exactHeaders(iterable $records): array
    {
        $headers = [];

        foreach ($records as $record) {
            $extra = self::decodeExtra($record->extra_columns ?? null);
            if ($extra === null) {
                continue;
            }

            $exact = $extra[self::EXACT_KEY] ?? null;
            if (! is_array($exact)) {
                continue;
            }

            foreach (array_keys($exact) as $header) {
                $label = trim((string) $header);
                if ($label !== '' && ! in_array($label, $headers, true)) {
                    $headers[] = $label;
                }
            }
        }

        // If the spreadsheet has "تاريخ التوقف" but omitted "أيام التوقف", inject "أيام التوقف" right after it
        $hasStoppageDateHeader = false;
        $hasStoppageDaysHeader = false;
        $stoppageDateIndex = null;
        foreach ($headers as $idx => $h) {
            if (self::isStoppageDaysHeader($h)) {
                $hasStoppageDaysHeader = true;
            }
            if ($stoppageDateIndex === null && (mb_stripos($h, 'تاريخ التوقف') !== false || mb_stripos($h, 'تاريخ العطل') !== false || mb_stripos($h, 'آخر تشغيل') !== false || mb_stripos($h, 'اخر تشغيل') !== false)) {
                $hasStoppageDateHeader = true;
                $stoppageDateIndex = $idx;
            }
        }

        if ($hasStoppageDateHeader && ! $hasStoppageDaysHeader && $stoppageDateIndex !== null) {
            array_splice($headers, $stoppageDateIndex + 1, 0, ['أيام التوقف']);
        }

        return $headers;
    }

    /**
     * Get the exact cell value for a given imported header, formatting currency numbers when appropriate.
     */
    public static function exactValue(object $record, string $header): string
    {
        $extra = self::decodeExtra($record->extra_columns ?? null);
        if ($extra === null) {
            return '—';
        }

        $exact = $extra[self::EXACT_KEY] ?? null;
        if (! is_array($exact)) {
            return '—';
        }

        // Live-compute "تاريخ اليوم" dynamically
        if (self::isTodayDateHeader($header)) {
            return today()->format('Y-m-d');
        }

        // Live-compute "أيام التوقف / عدد أيام التوقف / مدة التوقف" dynamically from the stoppage date
        if (self::isStoppageDaysHeader($header)) {
            $computedDays = self::computeLiveStoppageDays($record, $exact);
            if ($computedDays !== null) {
                return (string) $computedDays;
            }
        }

        if (! array_key_exists($header, $exact)) {
            return '—';
        }

        $value = trim((string) ($exact[$header] ?? ''));
        if ($value === '' || $value === '-' || $value === '—') {
            return '—';
        }

        // Convert 5-digit Excel serial dates in date/expiry columns (e.g. "46154" -> "2026-05-12")
        if (is_numeric($value) && self::isDateHeader($header)) {
            $serial = (int) round((float) $value);
            if ($serial > 20000 && $serial < 65000) {
                $dt = Carbon::create(1899, 12, 30)?->addDays($serial);
                if ($dt instanceof Carbon) {
                    return $dt->format('Y-m-d');
                }
            }
        }

        // Clean up Excel blank-date formula artifacts like "-46355" in remaining-days columns
        if (is_numeric($value) && (mb_stripos($header, 'باقي') !== false || mb_stripos($header, 'أيام') !== false || mb_stripos($header, 'ايام') !== false)) {
            if ((float) $value < -10000) {
                return 'منتهي (بدون تاريخ)';
            }
        }

        // Translate English enum values (e.g. critical / medium / minor) to clean Arabic labels
        if (self::isSeverityHeader($header)) {
            return match (mb_strtolower($value, 'UTF-8')) {
                'critical', 'high', 'heavy', 'major' => 'ثقيل',
                'medium', 'moderate' => 'متوسط',
                'minor', 'low', 'light' => 'خفيف',
                default => $value,
            };
        }

        if (is_numeric($value) && self::isMoneyHeader($header)) {
            $num = (float) $value;
            if (abs($num) < 0.0001) {
                return '—';
            }

            return fmod($num, 1.0) === 0.0
                ? number_format($num, 0)
                : number_format($num, 2);
        }

        return $value;
    }

    /**
     * Collect unique ordered legacy dynamic column headers (excluding the exact-layout key).
     *
     * @param  iterable<int, object>  $records
     * @return list<string>
     */
    public static function headers(iterable $records): array
    {
        $headers = [];

        foreach ($records as $record) {
            $extra = self::decodeExtra($record->extra_columns ?? null);
            if ($extra === null) {
                continue;
            }

            foreach (array_keys($extra) as $header) {
                $label = trim((string) $header);
                if ($label !== '' && $label !== self::EXACT_KEY && ! str_starts_with($label, '__') && ! in_array($label, $headers, true)) {
                    $headers[] = $label;
                }
            }
        }

        return $headers;
    }

    /**
     * Safely decode extra_columns whether Eloquent cast returned an array or MariaDB/MySQL returned a JSON string.
     *
     * @return array<string, mixed>|null
     */
    private static function decodeExtra(mixed $extra): ?array
    {
        if (is_array($extra)) {
            return $extra;
        }

        if (is_string($extra) && trim($extra) !== '') {
            $decoded = json_decode($extra, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private static function isMoneyHeader(string $header): bool
    {
        foreach (['مبلغ', 'المبلغ', 'قيمة', 'القيمة', 'تكلفة', 'التكلفة', 'الإيجار', 'الايجار', 'الغرامة', 'راتب', 'الراتب', 'amount', 'cost', 'salary'] as $needle) {
            if (mb_stripos($header, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function isSeverityHeader(string $header): bool
    {
        foreach (['حجم العطل', 'درجة العطل', 'الخطورة', 'severity'] as $needle) {
            if (mb_stripos($header, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function isTodayDateHeader(string $header): bool
    {
        $clean = trim($header);

        return in_array($clean, ['تاريخ اليوم', 'اليوم', 'today'], true);
    }

    private static function isDateHeader(string $header): bool
    {
        foreach (['تاريخ', 'انتهاء', 'الميلادي', 'ميلادي', 'date', 'expiry'] as $needle) {
            if (mb_stripos($header, $needle) !== false && mb_stripos($header, 'هجري') === false && mb_stripos($header, 'باقي') === false) {
                return true;
            }
        }

        return false;
    }

    private static function isStoppageDaysHeader(string $header): bool
    {
        $clean = trim($header);
        foreach (['أيام التوقف', 'ايام التوقف', 'عدد أيام التوقف', 'عدد ايام التوقف', 'مدة التوقف', 'أيام الخمول', 'ايام الخمول', 'idle_days', 'downtime_days'] as $needle) {
            if (mb_stripos($clean, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $exact
     */
    private static function computeLiveStoppageDays(object $record, array $exact): ?int
    {
        // 1. Prefer structured model date attributes
        foreach (['stoppage_start_date', 'breakdown_date', 'unassigned_since', 'idle_since'] as $prop) {
            $val = $record->{$prop} ?? null;
            if ($val instanceof DateTimeInterface) {
                return max(0, (int) Carbon::instance($val)->startOfDay()->diffInDays(today(), false));
            }
        }

        // 2. Fallback to any stoppage/last-operation date column inside the imported exact columns
        foreach ($exact as $colHeader => $rawDate) {
            $h = trim((string) $colHeader);
            $isStopDateHeader = false;
            foreach (['تاريخ التوقف', 'آخر تشغيل', 'اخر تشغيل', 'أخر تشغيل', 'تاريخ العطل', 'تاريخ التعطل', 'تاريخ الدخول', 'بدون معدة منذ'] as $needle) {
                if (mb_stripos($h, $needle) !== false) {
                    $isStopDateHeader = true;
                    break;
                }
            }

            if (! $isStopDateHeader) {
                continue;
            }

            $dateStr = trim((string) ($rawDate ?? ''));
            if ($dateStr === '' || $dateStr === '—' || $dateStr === '-') {
                continue;
            }

            try {
                if (is_numeric($dateStr) && (int) $dateStr > 20000 && (int) $dateStr < 65000) {
                    $dt = Carbon::create(1899, 12, 30)?->addDays((int) $dateStr);
                } else {
                    $dt = Carbon::parse($dateStr);
                }

                if ($dt instanceof Carbon) {
                    return max(0, (int) $dt->startOfDay()->diffInDays(today(), false));
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }
}
