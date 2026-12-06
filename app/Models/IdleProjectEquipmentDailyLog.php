<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'idle_project_equipment_id',
    'log_date',
    'equipment_status',
    'branch',
    'site_location',
])]
class IdleProjectEquipmentDailyLog extends Model
{
    protected $table = 'idle_project_equipment_daily_logs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'log_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<IdleProjectEquipment, $this>
     */
    public function idleEquipment(): BelongsTo
    {
        return $this->belongsTo(IdleProjectEquipment::class, 'idle_project_equipment_id');
    }
}
