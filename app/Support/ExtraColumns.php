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

        // If the spreadsheet has an expiry date header (e.g. "انتهاء الفحص الدوري") without a remaining-days column, inject "الأيام المتبقية"
        $hasExpiryDateHeader = false;
        $hasRemainingDaysHeader = false;
        $expiryDateIndex = null;
        foreach ($headers as $idx => $h) {
            if (self::isRemainingDaysHeader($h)) {
                $hasRemainingDaysHeader = true;
            }
            if ($expiryDateIndex === null && mb_stripos($h, 'انتهاء') !== false && mb_stripos($h, 'باقي') === false && mb_stripos($h, 'متبقي') === false) {
                $hasExpiryDateHeader = true;
                $expiryDateIndex = $idx;
            }
        }

        if ($hasExpiryDateHeader && ! $hasRemainingDaysHeader && $expiryDateIndex !== null) {
            array_splice($headers, $expiryDateIndex + 1, 0, ['الأيام المتبقية']);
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

        // Live-compute "باقي ايام للانتهاء / متبقي ايام / الأيام المتبقية" dynamically from the expiry date (Gregorian or Hijri)
        if (self::isRemainingDaysHeader($header)) {
            $computedRemaining = self::computeLiveRemainingDays($record, $exact);

            if ($computedRemaining === null) {
                return 'منتهي (بدون تاريخ)';
            }

            if ($computedRemaining === 0) {
                return 'ينتهي اليوم';
            }

            return $computedRemaining.' يوم';
        }

        if (! array_key_exists($header, $exact)) {
            return '—';
        }

        $value = trim((string) ($exact[$header] ?? ''));
        if ($value === '' || $value === '-' || $value === '—') {
            return '—';
        }

        // Format Hijri or Saudi regulatory expiry columns (e.g. "انتهاء الفحص الدوري") as exact DD/MM/YYYY Hijri matching Excel
        $isNonGregorianExpiry = mb_stripos($header, 'انتهاء') !== false
            && mb_stripos($header, 'ميلادي') === false
            && mb_stripos($header, 'باقي') === false;

        if (self::isHijriHeader($header) || $isNonGregorianExpiry) {
            if (is_numeric($value)) {
                $serial = (int) round((float) $value);
                if ($serial > 20000 && $serial < 65000) {
                    $dt = Carbon::create(1899, 12, 30)?->addDays($serial);
                    if ($dt instanceof Carbon) {
                        return self::gregorianToHijri($dt);
                    }
                }
            } elseif (preg_match('/^(19|20)\d{2}[-\/]\d{1,2}[-\/]\d{1,2}$/', $value)) {
                try {
                    return self::gregorianToHijri(Carbon::parse($value));
                } catch (\Throwable) {
                    // keep original value
                }
            }
        }

        // Convert 5-digit Excel serial dates in general Gregorian date columns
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

    private static function isHijriHeader(string $header): bool
    {
        foreach (['هجري', 'الهجري', 'هـ', 'hijri'] as $needle) {
            if (mb_stripos($header, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function isRemainingDaysHeader(string $header): bool
    {
        foreach (['باقي ايام', 'باقي أيام', 'متبقي ايام', 'متبقي أيام', 'الايام المتبقية', 'الأيام المتبقية', 'ايام متبقية', 'أيام متبقية', 'المتبقي للانتهاء', 'متبقي للانتهاء', 'الأيام وحالة', 'remaining_days'] as $needle) {
            if (mb_stripos($header, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Convert a Gregorian Carbon date to Hijri (DD/MM/YYYY) matching Excel's Saudi Hijri format.
     */
    public static function gregorianToHijri(Carbon $date): string
    {
        if (class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter(
                'en_US@calendar=islamic-umalqura',
                \IntlDateFormatter::NONE,
                \IntlDateFormatter::NONE,
                'Asia/Riyadh',
                \IntlDateFormatter::TRADITIONAL,
                'dd/MM/yyyy',
            );
            $formatted = $formatter->format($date);
            if (is_string($formatted) && $formatted !== '') {
                return $formatted;
            }
        }

        $jd = gregoriantojd($date->month, $date->day, $date->year);
        $l = $jd - 1948440 + 10632;
        $n = (int) floor(($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = ((int) floor((10985 - $l) / 5316)) * ((int) floor((50 * $l) / 17719))
            + ((int) floor($l / 5670)) * ((int) floor((43 * $l) / 15238));
        $l = $l - ((int) floor((30 - $j) / 15)) * ((int) floor((17719 * $j) / 50))
            - ((int) floor($j / 16)) * ((int) floor((15238 * $j) / 43)) + 29;
        $month = (int) floor((24 * $l) / 709);
        $day = $l - (int) floor((709 * $month) / 24);
        $year = 30 * $n + $j - 30;

        return sprintf('%02d/%02d/%04d', $day, $month, $year);
    }

    /**
     * Parse a Hijri date string (e.g. 1447/11/25 or 25/11/1447) into a Gregorian Carbon date.
     */
    public static function hijriStringToGregorian(string $raw): ?Carbon
    {
        $clean = trim($raw);
        if (! preg_match('/^(\d{1,4})[\/\-.](\d{1,2})[\/\-.](\d{1,4})$/', $clean, $m)) {
            return null;
        }

        $a = (int) $m[1];
        $b = (int) $m[2];
        $c = (int) $m[3];

        if ($a >= 1300 && $a <= 1550) {
            [$hy, $hm, $hd] = [$a, $b, $c];
        } elseif ($c >= 1300 && $c <= 1550) {
            [$hy, $hm, $hd] = [$c, $b, $a];
        } else {
            return null;
        }

        if ($hm < 1 || $hm > 12 || $hd < 1 || $hd > 30) {
            return null;
        }

        $jd = (int) floor((11 * $hy + 3) / 30)
            + 354 * $hy
            + 30 * $hm
            - (int) floor(($hm - 1) / 2)
            + $hd + 1948440 - 385;

        [$gm, $gd, $gy] = array_map('intval', explode('/', jdtogregorian($jd)));

        return Carbon::create($gy, $gm, $gd);
    }

    /**
     * Live-compute remaining days until expiry (negative when expired, null when no date exists).
     *
     * @param  array<string, mixed>  $exact
     */
    private static function computeLiveRemainingDays(object $record, array $exact): ?int
    {
        $expiryVal = $record->expiry_date ?? null;
        if ($expiryVal instanceof DateTimeInterface) {
            return (int) today()->diffInDays(Carbon::instance($expiryVal)->startOfDay(), false);
        }

        foreach ($exact as $colHeader => $rawDate) {
            $h = trim((string) $colHeader);
            if (! self::isDateHeader($h) && ! self::isHijriHeader($h)) {
                continue;
            }
            if (mb_stripos($h, 'إصدار') !== false || mb_stripos($h, 'اصدار') !== false) {
                continue;
            }

            $dateStr = trim((string) ($rawDate ?? ''));
            if ($dateStr === '' || $dateStr === '—' || $dateStr === '-') {
                continue;
            }

            try {
                if (is_numeric($dateStr) && (int) round((float) $dateStr) > 20000 && (int) round((float) $dateStr) < 65000) {
                    $dt = Carbon::create(1899, 12, 30)?->addDays((int) round((float) $dateStr));
                } elseif (($hijriDt = self::hijriStringToGregorian($dateStr)) !== null) {
                    $dt = $hijriDt;
                } else {
                    $dt = Carbon::parse($dateStr);
                }

                if ($dt instanceof Carbon) {
                    return (int) today()->diffInDays($dt->startOfDay(), false);
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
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

        // 2. Fallback to any stoppage/start/operation date column inside the imported exact columns
        $parseCandidateDate = static function (mixed $rawDate): ?int {
            $dateStr = trim((string) ($rawDate ?? ''));
            if ($dateStr === '' || $dateStr === '—' || $dateStr === '-' || $dateStr === "'-") {
                return null;
            }

            try {
                if (is_numeric($dateStr) && (int) round((float) $dateStr) > 20000 && (int) round((float) $dateStr) < 65000) {
                    $dt = Carbon::create(1899, 12, 30)?->addDays((int) round((float) $dateStr));
                } elseif (($hijriDt = self::hijriStringToGregorian($dateStr)) !== null) {
                    $dt = $hijriDt;
                } elseif (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $dateStr, $m)) {
                    $dt = Carbon::create((int) $m[3], (int) $m[2], (int) $m[1]);
                } else {
                    $dt = Carbon::parse($dateStr);
                }

                if ($dt instanceof Carbon) {
                    return max(0, (int) $dt->startOfDay()->diffInDays(today(), false));
                }
            } catch (\Throwable) {
                return null;
            }

            return null;
        };

        // Pass A: Preferred stoppage / arrival / start date headers
        foreach ($exact as $colHeader => $rawDate) {
            $h = trim((string) $colHeader);
            $isStopDateHeader = false;
            foreach ([
                'تاريخ التوقف', 'تاريخ المباشرة', 'تاريخ المباشره', 'المباشرة', 'المباشره',
                'آخر تشغيل', 'اخر تشغيل', 'أخر تشغيل', 'تاريخ العطل', 'تاريخ التعطل',
                'تاريخ الدخول', 'تاريخ الوصول', 'تاريخ البدء', 'بدون معدة منذ',
            ] as $needle) {
                if (mb_stripos($h, $needle) !== false) {
                    $isStopDateHeader = true;
                    break;
                }
            }

            if (! $isStopDateHeader) {
                continue;
            }

            $days = $parseCandidateDate($rawDate);
            if ($days !== null) {
                return $days;
            }
        }

        // Pass B: Generic fallback — any other date column written in the row (excluding today/expiry/ID dates)
        foreach ($exact as $colHeader => $rawDate) {
            $h = trim((string) $colHeader);
            if (self::isTodayDateHeader($h) || self::isStoppageDaysHeader($h) || self::isRemainingDaysHeader($h)) {
                continue;
            }
            $isExcluded = false;
            foreach (['انتهاء', 'رخصة', 'رخصه', 'إقامة', 'اقامة', 'اقامه', 'جواز', 'ميلاد'] as $ex) {
                if (mb_stripos($h, $ex) !== false) {
                    $isExcluded = true;
                    break;
                }
            }
            if ($isExcluded) {
                continue;
            }

            if (mb_stripos($h, 'تاريخ') !== false || mb_stripos($h, 'date') !== false) {
                $days = $parseCandidateDate($rawDate);
                if ($days !== null) {
                    return $days;
                }
            }
        }

        return null;
    }
}
