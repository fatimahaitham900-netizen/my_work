<?php

declare(strict_types=1);

use App\Enums\BreakdownCategory;
use App\Enums\BreakdownSeverity;
use App\Enums\RepairStatus;
use App\Models\EquipmentBreakdown;
use App\Models\EquipmentRepair;
use App\Models\User;
use App\Support\SystemPages;
use Database\Seeders\NovemberEquipmentRepairsSeeder;
use Database\Seeders\OctoberEquipmentRepairsSeeder;

it('renders heavy overhauls page combining workshop critical overhauls and executed engine/gearbox repairs', function (): void {
    $admin = User::factory()->admin()->create();

    $this->seed(OctoberEquipmentRepairsSeeder::class);
    $this->seed(NovemberEquipmentRepairsSeeder::class);

    EquipmentBreakdown::factory()->create([
        'equipment_code' => 'WL_000014',
        'equipment_name' => 'شيول',
        'brand' => 'KOMATSU',
        'workshop_name' => 'ورشه نجران',
        'category' => BreakdownCategory::Hydraulic,
        'severity' => BreakdownSeverity::Critical,
        'breakdown_date' => '2026-08-22',
        'fault_description' => 'عمرة محرك+عمرة جير',
        'repair_status' => RepairStatus::InWorkshop,
    ]);

    EquipmentBreakdown::factory()->create([
        'equipment_code' => 'BU_000027',
        'equipment_name' => 'بلدوزر',
        'workshop_name' => 'ورشه نجران',
        'severity' => BreakdownSeverity::Critical,
        'breakdown_date' => '2026-09-01',
        'fault_description' => 'عمرة ماكينة',
        'repair_status' => RepairStatus::InWorkshop,
    ]);

    // 1. All view
    $this->actingAs($admin)
        ->get(route('heavy-overhauls.index'))
        ->assertOk()
        ->assertSee('عمرات المكائن وتوضيب الجيرات (الأعطال الثقيلة)')
        ->assertSee('WL_000014')
        ->assertSee('BU_000027')
        ->assertSee('BUT_004')
        ->assertSee('عمرة مزدوجة (ماكينة + جير)');

    // 2. Workshops-only view
    $this->actingAs($admin)
        ->get(route('heavy-overhauls.index', ['view' => 'workshops']))
        ->assertOk()
        ->assertSee('WL_000014')
        ->assertDontSee('توضيبها بورشة خارجية');

    // 3. Executed repairs-only view
    $this->actingAs($admin)
        ->get(route('heavy-overhauls.index', ['view' => 'repairs']))
        ->assertOk()
        ->assertSee('BUT_004')
        ->assertSee('LT_000029')
        ->assertDontSee('عمرة محرك+عمرة جير');

    // 4. Summary view
    $this->actingAs($admin)
        ->get(route('heavy-overhauls.index', ['view' => 'summary']))
        ->assertOk()
        ->assertSee('توزيع الأعطال الثقيلة حسب نوع العمرة / التوضيب')
        ->assertSee('توزيع العمرات والأعطال الثقيلة حسب الورشة والفرع')
        ->assertSee('معدات تكررت فيها الأعطال الثقيلة أو العمرات');

    // 5. Partial JSON filter response
    $this->actingAs($admin)
        ->getJson(route('heavy-overhauls.index', ['category' => 'عمرة مزدوجة (ماكينة + جير)']), ['X-Partial' => 'true'])
        ->assertOk()
        ->assertJsonStructure(['kpis', 'table_html', 'export_url', 'total']);

    // 6. A4 Print & Excel Export
    $this->actingAs($admin)
        ->get(route('heavy-overhauls.print'))
        ->assertOk()
        ->assertSee('تقرير عمرات المكائن وتوضيب الجيرات (الأعطال الثقيلة)')
        ->assertSee('WL_000014');

    $xlsx = $this->actingAs($admin)
        ->get(route('heavy-overhauls.export'))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($xlsx, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsx))->toContain('WL_000014');

    $xlsxSummary = $this->actingAs($admin)
        ->get(route('heavy-overhauls.export', ['view' => 'summary']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($xlsxSummary, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsxSummary))->toContain('عمرات وتوضيب المكائن والمحركات');
});

it('keeps heavy overhauls out of sidebar while enforcing equipment_repairs access permission', function (): void {
    expect(SystemPages::keys())->not->toContain('heavy_overhauls');

    EquipmentRepair::factory()->create(['repair_report' => 'عمرة ماكينة كاملة']);
    $restricted = User::factory()->executiveViewer()->create(['allowed_pages' => ['dashboard']]);
    $viewer = User::factory()->executiveViewer()->create();

    $this->actingAs($restricted)
        ->get(route('heavy-overhauls.index'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->get(route('heavy-overhauls.index'))
        ->assertOk();

    $this->actingAs($viewer)
        ->get(route('equipment-repairs.index'))
        ->assertOk()
        ->assertDontSee('إصلاح الأعطال الثقيلة')
        ->assertDontSee('التقارير الفنية');
});
