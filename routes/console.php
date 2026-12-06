<?php

declare(strict_types=1);

use App\Services\IdleProjectEquipmentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('idle-equipment:sync-daily {--date= : Optional date YYYY-MM-DD}', function (IdleProjectEquipmentService $service): void {
    $date = $this->option('date');
    $result = $service->syncDailyFromSources(is_string($date) && $date !== '' ? $date : null);

    if ($result['preserved']) {
        $this->info("Equipment distributions empty — preserved existing daily snapshots ({$result['date']}).");

        return;
    }

    $this->info("Synced {$result['synced']} idle equipment with drivers for {$result['date']}.");
})->purpose('Sync daily snapshot of idle project equipment with drivers from equipment distributions');

Schedule::command('idle-equipment:sync-daily')->daily();
