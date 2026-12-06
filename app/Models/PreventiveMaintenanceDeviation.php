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
    'equipment_type',
    'equipment_code',
    'meter_reading',
    'items_text',
    'notes',
    'report_date',
])]
class PreventiveMaintenanceDeviation extends Model
{
    use Auditable, HasExtraColumns, SoftDeletes;

    protected $table = 'preventive_maintenance_deviations';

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
