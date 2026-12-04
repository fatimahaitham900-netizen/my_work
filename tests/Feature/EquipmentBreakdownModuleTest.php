<?php

declare(strict_types=1);

use App\Enums\AuditEvent;
use App\Enums\BreakdownCategory;
use App\Enums\BreakdownSeverity;
use App\Enums\DriverStoppageStatus;
use App\Enums\RepairStatus;
use App\Models\AuditLog;
use App\Models\BreakdownDriverStoppage;
use App\Models\Driver;
use App\Models\EquipmentBreakdown;
use App\Models\User;
use App\Services\EquipmentBreakdownService;

it('lists, filters by category/severity/spare_parts_delay, and highlights spare parts warning badge', function (): void {
    $user = User::factory()->operationsManager()->create();

    EquipmentBreakdown::factory()->critical()->create([
        'equipment_code' => 'EQ-HYD-700',
        'equipment_name' => 'مولد',
        'brand' => 'CAT',
        'workshop_name' => 'ورشه نجران',
        'workshop_status' => 'دعم مالي',
        'category' => BreakdownCategory::Hydraulic,
        'spare_parts_delay' => true,
    ]);
    EquipmentBreakdown::factory()->minor()->create([
        'equipment_code' => 'EQ-TIR-701',
        'equipment_name' => 'شيول',
        'brand' => 'KOMATSU',
        'workshop_name' => 'ورشه المدينة',
        'workshop_status' => 'قيد الاصلاح',
        'category' => BreakdownCategory::Tires,
        'spare_parts_delay' => false,
    ]);

    $this->actingAs($user)
        ->get(route('equipment-breakdowns.index'))
        ->assertOk()
        ->assertSee('EQ-HYD-700')
        ->assertSee('ورشه نجران')
        ->assertSee('عرض حسب الموقف (الموقف × الورش)')
        ->assertSee('النسبة من الإجمالي')
        ->assertSee('عرض حسب نوع المعدة (المعدة × الورش)')
        ->assertSee('توزيع المعدات المتعطلة حسب الموقف والورش والنسبة من الإجمالي')
        ->assertSee('50%')
        ->assertSee('100%')
        ->assertSee('توزيع المعدات المتعطلة حسب نوع المعدة والورش')
        ->assertSee('تأخر قطع غيار');

    $this->actingAs($user)
        ->withHeaders(['X-Partial' => 'true', 'Accept' => 'application/json'])
        ->get(route('equipment-breakdowns.index', ['workshop_name' => 'ورشه نجران', 'equipment_name' => 'مولد', 'brand' => 'CAT', 'workshop_status' => 'دعم مالي', 'category' => 'hydraulic', 'spare_parts_delay' => '1']))
        ->assertOk()
        ->assertJsonPath('total', 1);
});

it('automatically resolves linked waiting drivers with audit logs when marking breakdown as repaired', function (): void {
    $ops = User::factory()->operationsManager()->create();

    $breakdown = EquipmentBreakdown::factory()->critical()->create([
        'equipment_code' => 'EQ-CAS-500',
        'repair_status' => RepairStatus::WaitingParts,
    ]);
    $waitingStoppage = BreakdownDriverStoppage::factory()->forBreakdown($breakdown)->waiting(8)->create();
    $alreadyReassigned = BreakdownDriverStoppage::factory()->forBreakdown($breakdown)->reassigned()->create();

    // Show endpoint surfaces linked waiting stoppages for the prompt UI
    $this->actingAs($ops)
        ->getJson(route('equipment-breakdowns.show', $breakdown))
        ->assertOk()
        ->assertJsonPath('record.waiting_stoppages_count', 1);

    // Mark repaired with resolve_linked_stoppages = true
    $this->actingAs($ops)
        ->putJson(route('equipment-breakdowns.update', $breakdown), [
            'equipment_code' => $breakdown->equipment_code,
            'category' => $breakdown->category->value,
            'severity' => $breakdown->severity->value,
            'breakdown_date' => $breakdown->breakdown_date->format('Y-m-d'),
            'workshop_entry_date' => $breakdown->workshop_entry_date?->format('Y-m-d'),
            'expected_repair_date' => today()->format('Y-m-d'),
            'repair_status' => RepairStatus::Repaired->value,
            'spare_parts_delay' => false,
            'estimated_cost' => 12500,
            'notes' => 'تم الإصلاح والتسليم',
            'resolve_linked_stoppages' => true,
            'linked_stoppage_status' => DriverStoppageStatus::Resolved->value,
        ])
        ->assertOk()
        ->assertJsonPath('resolved_stoppages_count', 1);

    expect($breakdown->fresh()->repair_status)->toBe(RepairStatus::Repaired)
        ->and($waitingStoppage->fresh()->status)->toBe(DriverStoppageStatus::Resolved)
        ->and($alreadyReassigned->fresh()->status)->toBe(DriverStoppageStatus::Reassigned)
        ->and($waitingStoppage->auditLogs()->where('event', AuditEvent::Updated)->count())->toBe(1);
});

it('validates, creates, soft-deletes, and exports filtered equipment breakdowns csv', function (): void {
    $admin = User::factory()->admin()->create();

    // Invalid numeric payload rejected, while minimal/blank fields succeed
    $this->actingAs($admin)
        ->postJson(route('equipment-breakdowns.store'), [
            'equipment_code' => '',
            'estimated_cost' => -100,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['estimated_cost']);

    $this->actingAs($admin)
        ->postJson(route('equipment-breakdowns.store'), [
            'notes' => 'سجل عطل سريع بدون حقول إلزامية',
        ])
        ->assertCreated();

    // Valid creation
    $this->actingAs($admin)
        ->postJson(route('equipment-breakdowns.store'), [
            'equipment_code' => 'EQ-NEW-808',
            'category' => BreakdownCategory::Electrical->value,
            'severity' => BreakdownSeverity::Medium->value,
            'breakdown_date' => today()->subDays(2)->format('Y-m-d'),
            'workshop_entry_date' => today()->subDay()->format('Y-m-d'),
            'expected_repair_date' => today()->addDays(3)->format('Y-m-d'),
            'repair_status' => RepairStatus::InWorkshop->value,
            'spare_parts_delay' => true,
            'estimated_cost' => 6400.50,
            'notes' => 'عطل كهربائي بالضفيرة',
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'تمت الإضافة بنجاح');

    $breakdown = EquipmentBreakdown::query()->where('equipment_code', 'EQ-NEW-808')->firstOrFail();

    $csv = $this->actingAs($admin)
        ->get(route('equipment-breakdowns.export', ['search' => 'EQ-NEW-808']))
        ->assertOk()
        ->streamedContent();

    expect(extractExportText($csv))->toContain('EQ-NEW-808')
        ->and(AuditLog::query()->where('event', AuditEvent::Exported)->where('auditable_type', EquipmentBreakdown::class)->count())->toBe(1);

    $this->actingAs($admin)
        ->deleteJson(route('equipment-breakdowns.destroy', $breakdown))
        ->assertOk()
        ->assertJsonPath('message', 'تم الحذف بنجاح');

    expect($breakdown->fresh()->trashed())->toBeTrue();
});

it('groups workshops consecutively (Najran then Madinah then others) sorted by highest downtime days within each workshop', function (): void {
    EquipmentBreakdown::factory()->create(['equipment_code' => 'MD-2', 'workshop_name' => 'ورشه المدينة', 'breakdown_date' => '2026-04-01']);
    EquipmentBreakdown::factory()->create(['equipment_code' => 'NJ-2', 'workshop_name' => 'ورشة نجران', 'breakdown_date' => '2025-10-09']);
    EquipmentBreakdown::factory()->create(['equipment_code' => 'JN-1', 'workshop_name' => 'ورشه الجنادريه', 'breakdown_date' => '2025-05-01']);
    EquipmentBreakdown::factory()->create(['equipment_code' => 'NJ-1', 'workshop_name' => 'ورشه نجران', 'breakdown_date' => '2025-07-07']);
    EquipmentBreakdown::factory()->create(['equipment_code' => 'MD-1', 'workshop_name' => 'ورشة المدينة', 'breakdown_date' => '2025-12-03']);

    $orderedCodes = app(EquipmentBreakdownService::class)
        ->filteredQuery([])
        ->pluck('equipment_code')
        ->all();

    expect($orderedCodes)->toBe(['NJ-1', 'NJ-2', 'MD-1', 'MD-2', 'JN-1']);
});

it('exports status pivot matrix as styled xlsx and renders ready A4 landscape print view', function (): void {
    $admin = User::factory()->admin()->create();
    EquipmentBreakdown::factory()->create([
        'equipment_code' => 'NJ-PRINT-1',
        'workshop_name' => 'ورشه نجران',
        'workshop_status' => 'دعم مالي',
    ]);

    $xlsxBinary = $this->actingAs($admin)
        ->get(route('equipment-breakdowns.matrix.export', ['dimension' => 'workshop_status']))
        ->assertOk()
        ->streamedContent();

    expect(str_starts_with($xlsxBinary, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsxBinary))->toContain('دعم مالي')
        ->and(extractExportText($xlsxBinary))->toContain('ورشه نجران');

    $this->actingAs($admin)
        ->get(route('equipment-breakdowns.matrix.print', ['dimension' => 'workshop_status']))
        ->assertOk()
        ->assertSee('A4 landscape')
        ->assertSee('دعم مالي')
        ->assertSee('ورشه نجران');
});

it('displays stopped equipment linked with drivers including branch, employee id, fault, stop date, downtime days, and workshop response', function (): void {
    $admin = User::factory()->admin()->create();

    $stoppedWithDriver = EquipmentBreakdown::factory()->create([
        'equipment_code' => 'EX_000032',
        'equipment_name' => 'حفار',
        'brand' => 'CAT',
        'workshop_name' => 'ورشه مكة المكرمة',
        'fault_description' => 'عطل هيدروليك رئيسي',
        'breakdown_date' => today()->subDays(12)->format('Y-m-d'),
        'workshop_status' => 'توريد قطع',
        'repair_status' => RepairStatus::WaitingParts,
    ]);

    Driver::factory()->create([
        'staff_category' => Driver::CATEGORY_DRIVER,
        'equipment_code' => 'ex_000032',
        'branch' => 'مكة',
        'driver_name' => 'صدام الزوقري',
        'employee_id' => '6908',
    ]);

    // Same employee also present in waiting stoppage -> must merge into 1 row, not duplicate
    BreakdownDriverStoppage::factory()->forBreakdown($stoppedWithDriver)->waiting(12)->create([
        'equipment_code' => 'EX_000032',
        'branch' => 'مكة',
        'driver_name' => 'صدام الزوقري',
        'employee_id' => '6908',
    ]);

    // Stopped equipment WITHOUT driver -> should NOT appear in driver-linked rows
    EquipmentBreakdown::factory()->create([
        'equipment_code' => 'NO-DRV-01',
        'repair_status' => RepairStatus::InWorkshop,
    ]);

    // Repaired equipment WITH driver -> should NOT appear in stopped driver-linked rows
    EquipmentBreakdown::factory()->create([
        'equipment_code' => 'REP-DRV-02',
        'repair_status' => RepairStatus::Repaired,
    ]);
    Driver::factory()->create([
        'staff_category' => Driver::CATEGORY_DRIVER,
        'equipment_code' => 'REP-DRV-02',
        'branch' => 'الرياض',
        'driver_name' => 'سائق معدة مصلحة',
        'employee_id' => '9999',
    ]);

    $rows = app(EquipmentBreakdownService::class)->buildDriverLinkedBreakdowns();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['equipment_code'])->toBe('EX_000032')
        ->and($rows[0]['branch'])->toBe('مكة')
        ->and($rows[0]['driver_name'])->toBe('صدام الزوقري')
        ->and($rows[0]['employee_id'])->toBe('6908')
        ->and($rows[0]['fault_description'])->toBe('عطل هيدروليك رئيسي')
        ->and($rows[0]['downtime_days'])->toBe(12)
        ->and($rows[0]['workshop_status'])->toBe('توريد قطع');

    $this->actingAs($admin)
        ->get(route('equipment-breakdowns.index', ['view_mode' => 'with_drivers']))
        ->assertOk()
        ->assertSee('الأعطال والسائقين (معدات بسائق)')
        ->assertSee('EX_000032')
        ->assertSee('صدام الزوقري')
        ->assertSee('6908')
        ->assertSee('عطل هيدروليك رئيسي')
        ->assertSee('توريد قطع')
        ->assertSee('رد موقف الورش')
        ->assertDontSee('سائق معدة مصلحة');

    $this->actingAs($admin)
        ->get(route('equipment-breakdowns.drivers.print'))
        ->assertOk()
        ->assertSee('EX_000032')
        ->assertSee('صدام الزوقري')
        ->assertSee('6908');

    $xlsx = $this->actingAs($admin)
        ->get(route('equipment-breakdowns.drivers.export'))
        ->assertOk()
        ->streamedContent();

    expect(str_starts_with($xlsx, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsx))->toContain('EX_000032')
        ->and(extractExportText($xlsx))->toContain('6908');
});
