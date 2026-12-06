<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idle_project_equipment_daily_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idle_project_equipment_id')
                ->constrained('idle_project_equipment')
                ->cascadeOnDelete();
            $table->date('log_date')->index();
            $table->string('equipment_status')->nullable();
            $table->string('branch')->nullable();
            $table->string('site_location')->nullable();
            $table->timestamps();

            $table->unique(['idle_project_equipment_id', 'log_date'], 'idle_eq_daily_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idle_project_equipment_daily_logs');
    }
};
