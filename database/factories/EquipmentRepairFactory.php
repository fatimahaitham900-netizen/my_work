<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EquipmentRepair;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentRepair>
 */
class EquipmentRepairFactory extends Factory
{
    protected $model = EquipmentRepair::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $report = $this->faker->randomElement([
            'بنشر كفر وتغيير إطار',
            'إصلاح تهريب زيت هيدروليك وكبس لي',
            'إصلاح عطل كهرباء وظفيرة',
            'تغيير قماشات فرامل وضبط ميزانية',
            'إصلاح بخاخات وتغيير فلاتر ديزل',
        ]);

        return [
            'row_no' => $this->faker->numberBetween(1, 500),
            'branch' => $this->faker->randomElement(['فرع نجران', 'المدينة المنورة', 'فرع حائل', 'فرع مكة المكرمة']),
            'site_location' => $this->faker->randomElement(['الورشة المركزية بنجران', 'تشغيل وصيانة المدينة', 'مشروع شبكات حائل']),
            'equipment_code' => $this->faker->randomElement(['TR_000116', 'DT_000033', 'WL_000022', 'C_000192']),
            'reported_at' => now()->subDays($this->faker->numberBetween(1, 25)),
            'report_month' => '2026-10',
            'repair_cost' => $this->faker->randomElement([350, 500, 1000, 1500, 2000]),
            'fault_category' => EquipmentRepair::classifyFault($report),
            'repair_report' => $report,
        ];
    }
}

