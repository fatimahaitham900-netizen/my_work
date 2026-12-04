<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_repairs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('row_no')->nullable()->index();
            $table->string('branch', 120)->nullable()->index();
            $table->string('site_location', 220)->nullable()->index();
            $table->string('equipment_code', 80)->nullable()->index();
            $table->dateTime('reported_at')->nullable()->index();
            $table->string('report_month', 20)->nullable()->index();
            $table->decimal('repair_cost', 12, 2)->default(0);
            $table->string('fault_category', 120)->nullable()->index();
            $table->text('repair_report')->nullable();
            $table->json('extra_columns')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_repairs');
    }
};

