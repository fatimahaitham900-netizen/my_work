<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EquipmentRepair;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OctoberEquipmentRepairsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{0: int, 1: string, 2: string, 3: string, 4: string, 5: int|float, 6: string}> $rows */
        $rows = require database_path('seeders/data/october_2026_repairs.php');

        $now = now();
        $payload = [];

        foreach ($rows as [$rowNo, $branch, $siteLocation, $code, $dateRaw, $cost, $report]) {
            $reportedAt = self::parseArabicDateTime($dateRaw);
            $cleanReport = trim($report) !== '' ? trim($report) : null;

            $payload[] = [
                'row_no' => $rowNo,
                'branch' => trim($branch) !== '' ? trim($branch) : null,
                'site_location' => trim($siteLocation) !== '' ? trim($siteLocation) : null,
                'equipment_code' => strtoupper(trim($code)) ?: null,
                'reported_at' => $reportedAt?->format('Y-m-d H:i:s'),
                'report_month' => '2026-10',
                'repair_cost' => (float) $cost,
                'fault_category' => EquipmentRepair::classifyFault($cleanReport),
                'repair_report' => $cleanReport,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(static function () use ($payload): void {
            EquipmentRepair::query()->where('report_month', '2026-10')->forceDelete();

            foreach (array_chunk($payload, 100) as $chunk) {
                EquipmentRepair::query()->insert($chunk);
            }
        });
    }

    public static function parseArabicDateTime(?string $raw): ?Carbon
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        $isPm = str_contains($text, 'م');
        $isAm = str_contains($text, 'ص');

        $clean = trim(str_replace(['ص', 'م'], '', $text));
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$/u', $clean, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            $hour = isset($m[4]) ? (int) $m[4] : 0;
            $minute = isset($m[5]) ? (int) $m[5] : 0;
            $second = isset($m[6]) ? (int) $m[6] : 0;

            if ($isPm && $hour < 12) {
                $hour += 12;
            } elseif ($isAm && $hour === 12) {
                $hour = 0;
            }

            return Carbon::create($year, $month, $day, $hour, $minute, $second);
        }

        try {
            return Carbon::parse($clean);
        } catch (\Throwable) {
            return null;
        }
    }
}

