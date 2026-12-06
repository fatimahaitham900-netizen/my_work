<?php

declare(strict_types=1);

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\EquipmentDistribution;
use App\Models\IdleProjectEquipment;
use App\Models\IdleProjectEquipmentDailyLog;
use App\Models\User;
use App\Services\IdleProjectEquipmentService;
use Database\Seeders\IdleProjectEquipmentRealDataSeeder;

it('lists, searches, filters, and totals idle project equipment days', function (): void {
    $user = User::factory()->operationsManager()->create();

    IdleProjectEquipment::factory()->create([
        'equipment_code' => 'AP_000008',
        'equipment_type' => 'فرادات',
        'driver_name' => 'جعفر علي',
        'branch' => 'ابها',
        'site_location' => 'مشروع احد روفيدة',
        'total_idle_days' => 11,
    ]);

    IdleProjectEquipment::factory()->create([
        'equipment_code' => 'WL_000010',
        'equipment_type' => 'شيولات',
        'driver_name' => 'صقيل انصاري',
        'branch' => 'الرياض',
        'site_location' => 'مشروع الحائر',
        'total_idle_days' => 2,
    ]);

    $this->actingAs($user)
        ->get(route('idle-project-equipment.index'))
        ->assertOk()
        ->assertSee('معدات بدون عمل فعلي بالمشاريع')
        ->assertSee('AP_000008')
        ->assertSee('13 يوم');

    $this->actingAs($user)
        ->withHeaders(['X-Partial' => 'true', 'Accept' => 'application/json'])
        ->get(route('idle-project-equipment.index', ['branch' => 'ابها', 'idle_band' => 'high']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('kpis.high_idle_days', 1)
        ->assertJsonPath('kpis.sum_idle_days', 13);
});

it('creates with optional/blank fields, updates, logs audit events, exports csv, and soft deletes', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->postJson(route('idle-project-equipment.store'), [
            'total_idle_days' => -5,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['total_idle_days']);

    $this->actingAs($admin)
        ->postJson(route('idle-project-equipment.store'), [
            'branch' => 'نجران',
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'تمت الإضافة بنجاح');

    $createResponse = $this->actingAs($admin)
        ->postJson(route('idle-project-equipment.store'), [
            'equipment_code' => 'RD_000099',
            'equipment_type' => 'شنيور',
            'driver_name' => 'ارنولد اريزولا',
            'employee_id' => '4303',
            'branch' => 'نجران',
            'site_location' => 'كسارة الضيقة',
            'equipment_status' => 'بدون عمل فعلي',
            'total_idle_days' => 6,
        ])
        ->assertCreated();

    $item = IdleProjectEquipment::query()->findOrFail($createResponse->json('data.id'));

    $this->actingAs($admin)
        ->getJson(route('idle-project-equipment.show', $item))
        ->assertOk()
        ->assertJsonPath('can_view_audit_logs', true)
        ->assertJsonPath('record.equipment_code', 'RD_000099');

    $this->actingAs($admin)
        ->putJson(route('idle-project-equipment.update', $item), [
            'equipment_code' => 'RD_000099',
            'total_idle_days' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('message', 'تم التحديث بنجاح');

    expect($item->fresh()->total_idle_days)->toBe(9)
        ->and($item->auditLogs()->where('event', AuditEvent::Updated)->count())->toBe(1);

    $csv = $this->actingAs($admin)
        ->get(route('idle-project-equipment.export', ['search' => 'RD_000099']))
        ->assertOk()
        ->streamedContent();

    expect(extractExportText($csv))->toContain('RD_000099')
        ->and(AuditLog::query()->where('event', AuditEvent::Exported)->where('auditable_type', IdleProjectEquipment::class)->count())->toBe(1);

    $this->actingAs($admin)
        ->deleteJson(route('idle-project-equipment.destroy', $item))
        ->assertOk()
        ->assertJsonPath('message', 'تم الحذف بنجاح');

    expect($item->fresh()->trashed())->toBeTrue();
});

it('enforces rbac permissions on idle project equipment endpoints', function (): void {
    $viewer = User::factory()->executiveViewer()->create();
    $supervisor = User::factory()->fleetSupervisor()->create();
    $item = IdleProjectEquipment::factory()->create();

    $this->actingAs($viewer)
        ->get(route('idle-project-equipment.index'))
        ->assertOk();

    $this->actingAs($viewer)
        ->postJson(route('idle-project-equipment.store'), ['equipment_code' => 'AP_000900'])
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->postJson(route('idle-project-equipment.store'), ['equipment_code' => 'AP_000901'])
        ->assertCreated();

    $this->actingAs($supervisor)
        ->deleteJson(route('idle-project-equipment.destroy', $item))
        ->assertForbidden();
});

it('seeds all 44 real idle project equipment records accurately', function (): void {
    $this->seed(IdleProjectEquipmentRealDataSeeder::class);

    expect(IdleProjectEquipment::query()->count())->toBe(44)
        ->and((int) IdleProjectEquipment::query()->sum('total_idle_days'))->toBe(269)
        ->and(IdleProjectEquipment::query()->where('equipment_code', 'AP_000008')->exists())->toBeTrue()
        ->and(IdleProjectEquipment::query()->where('equipment_code', 'RD_000003')->exists())->toBeTrue();
});

it('syncs daily idle equipment with drivers from distributions, preserves history when distributions are purged, and updates next day', function (): void {
    $admin = User::factory()->admin()->create();
    $service = app(IdleProjectEquipmentService::class);

    // Drivers assigned to BK_000017 and BU_000005 (NOT to WL_000099)
    Driver::factory()->create([
        'staff_category' => Driver::CATEGORY_DRIVER,
        'equipment_code' => 'BK_000017',
        'driver_name' => 'محمد ساليم سالم',
        'employee_id' => '6975',
    ]);
    Driver::factory()->create([
        'staff_category' => Driver::CATEGORY_DRIVER,
        'equipment_code' => 'BU_000005',
        'driver_name' => 'محمد مهيوب أنعم قحطان',
        'employee_id' => '4107',
    ]);

    // Day 1 distributions:
    // 1) Idle WITH driver -> MUST sync (top of table)
    EquipmentDistribution::factory()->create([
        'equipment_code' => 'BK_000017',
        'equipment_type' => 'بوبكات',
        'branch' => 'الرياض',
        'site_location' => 'مشروع الجنادرية',
        'equipment_status' => 'متوقفة بدون عمل',
    ]);
    // 2) Working status BUT notes = "بدون عمل فعلي" WITH driver -> MUST sync (top of table)
    EquipmentDistribution::factory()->create([
        'equipment_code' => 'BU_000005',
        'equipment_type' => 'بلدوزرات',
        'branch' => 'الرياض',
        'site_location' => 'مشروع الجنادرية',
        'equipment_status' => 'تم تشغيلها ساعة أو أكثر',
        'notes' => 'بدون عمل فعلي',
    ]);
    // 3) Idle ("بدون عمل فعلي") WITHOUT driver -> MUST sync at BOTTOM of table under drivers
    EquipmentDistribution::factory()->create([
        'equipment_code' => 'WL_000099',
        'equipment_type' => 'شيولات',
        'branch' => 'الرياض',
        'site_location' => 'مشروع الجنادرية',
        'equipment_status' => 'تم تشغيلها ساعة أو أكثر',
        'notes' => 'بدون عمل فعلي',
    ]);
    // 4) Working WITHOUT idle note -> MUST NOT sync
    EquipmentDistribution::factory()->create([
        'equipment_code' => 'AC_000015',
        'equipment_type' => 'كمبروسرات',
        'branch' => 'ابها',
        'site_location' => 'مشروع احد روفيدة',
        'equipment_status' => 'تم تشغيلها ساعة أو أكثر',
        'notes' => '0',
    ]);

    $day1 = $service->syncDailyFromSources('2026-12-06');
    expect($day1['synced'])->toBe(3)
        ->and($day1['preserved'])->toBeFalse()
        ->and(IdleProjectEquipment::query()->count())->toBe(3);

    $bk = IdleProjectEquipment::query()->where('equipment_code', 'BK_000017')->firstOrFail();
    $bu = IdleProjectEquipment::query()->where('equipment_code', 'BU_000005')->firstOrFail();
    $wl = IdleProjectEquipment::query()->where('equipment_code', 'WL_000099')->firstOrFail();
    expect($bk->driver_name)->toBe('محمد ساليم سالم')
        ->and($bk->employee_id)->toBe('6975')
        ->and($bk->total_idle_days)->toBe(1)
        ->and($bu->driver_name)->toBe('محمد مهيوب أنعم قحطان')
        ->and($bu->equipment_status)->toBe('بدون عمل فعلي')
        ->and($wl->driver_name)->toBeNull();

    // Purge equipment_distributions completely -> Day 1 snapshot MUST be preserved!
    $this->actingAs($admin)
        ->post(route('equipment-distributions.purge-all'))
        ->assertRedirect(route('equipment-distributions.index'));

    $afterPurge = $service->syncDailyFromSources('2026-12-06');
    expect($afterPurge['preserved'])->toBeTrue()
        ->and(IdleProjectEquipment::query()->count())->toBe(3)
        ->and(IdleProjectEquipmentDailyLog::query()->count())->toBe(3);

    // Day 2: re-import distributions where BK_000017 is still idle
    EquipmentDistribution::factory()->create([
        'equipment_code' => 'BK_000017',
        'equipment_type' => 'بوبكات',
        'branch' => 'الرياض',
        'site_location' => 'مشروع الجنادرية',
        'equipment_status' => 'بدون عمل فعلي',
    ]);

    $day2 = $service->syncDailyFromSources('2026-12-07');
    expect($day2['synced'])->toBe(1)
        ->and(IdleProjectEquipment::query()->count())->toBe(3)
        ->and($bk->fresh()->total_idle_days)->toBe(2)
        ->and($bu->fresh()->total_idle_days)->toBe(1)
        ->and($wl->fresh()->total_idle_days)->toBe(1);

    // Page renders both dates (06/12 and 07/12) and puts equipment with drivers BEFORE equipment without driver
    $response = $this->actingAs($admin)
        ->get(route('idle-project-equipment.index'))
        ->assertOk()
        ->assertSee('06/12')
        ->assertSee('07/12')
        ->assertSee('BK_000017')
        ->assertSee('BU_000005')
        ->assertSee('WL_000099')
        ->assertSee('بدون سائق')
        ->assertDontSee('AC_000015');

    $html = $response->getContent();
    expect(strpos($html, 'BK_000017'))->toBeLessThan(strpos($html, 'WL_000099'))
        ->and(strpos($html, 'BU_000005'))->toBeLessThan(strpos($html, 'WL_000099'));
});
