<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasExtraColumns;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'branch',
    'site_location',
    'equipment_type',
    'equipment_code',
    'working_hours',
    'report_date',
    'maintenance_response',
])]
class DailyMaintenanceDeviation extends Model
{
    use Auditable, HasExtraColumns, SoftDeletes;

    protected $table = 'daily_maintenance_deviations';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'report_date' => 'date',
        ];
    }
}
