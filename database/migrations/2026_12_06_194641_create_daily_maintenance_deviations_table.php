<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_maintenance_deviations', function (Blueprint $table): void {
            $table->id();
            $table->string('branch')->nullable()->index();
            $table->string('site_location')->nullable()->index();
            $table->string('equipment_type')->nullable()->index();
            $table->string('equipment_code')->nullable()->index();
            $table->string('working_hours')->nullable();
            $table->date('report_date')->nullable()->index();
            $table->text('maintenance_response')->nullable();
            $table->json('extra_columns')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_maintenance_deviations');
    }
};
