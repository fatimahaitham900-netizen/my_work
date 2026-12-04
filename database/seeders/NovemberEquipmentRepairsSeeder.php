<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EquipmentRepair;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NovemberEquipmentRepairsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{0: int, 1: string, 2: string, 3: string, 4: string, 5: int|float, 6: string}> $rows */
        $rows = require database_path('seeders/data/november_2026_repairs.php');

        $now = now();
        $payload = [];

        foreach ($rows as [$rowNo, $branch, $siteLocation, $code, $dateRaw, $cost, $report]) {
            $reportedAt = OctoberEquipmentRepairsSeeder::parseArabicDateTime($dateRaw);
            $cleanReport = trim($report) !== '' ? trim($report) : null;

            $payload[] = [
                'row_no' => $rowNo,
                'branch' => trim($branch) !== '' ? trim($branch) : null,
                'site_location' => trim($siteLocation) !== '' ? trim($siteLocation) : null,
                'equipment_code' => strtoupper(trim($code)) ?: null,
                'reported_at' => $reportedAt?->format('Y-m-d H:i:s'),
                'report_month' => '2026-11',
                'repair_cost' => (float) $cost,
                'fault_category' => EquipmentRepair::classifyFault($cleanReport),
                'repair_report' => $cleanReport,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(static function () use ($payload): void {
            EquipmentRepair::query()->where('report_month', '2026-11')->forceDelete();

            foreach (array_chunk($payload, 100) as $chunk) {
                EquipmentRepair::query()->insert($chunk);
            }
        });
    }
}

