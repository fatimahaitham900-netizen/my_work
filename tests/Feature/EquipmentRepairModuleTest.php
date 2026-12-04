<?php

declare(strict_types=1);

use App\Models\EquipmentRepair;
use App\Models\User;
use Database\Seeders\OctoberEquipmentRepairsSeeder;
use Illuminate\Http\UploadedFile;

it('seeds all 456 october equipment repair records and renders sidebar page, top broken equipment, recurring faults, and technical reports', function (): void {
    $admin = User::factory()->admin()->create();

    $this->seed(OctoberEquipmentRepairsSeeder::class);

    expect(EquipmentRepair::query()->count())->toBe(456)
        ->and((float) EquipmentRepair::query()->sum('repair_cost'))->toBe(513150.0);

    // 1. Default list view & sidebar label
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index'))
        ->assertOk()
        ->assertSee('إصلاح المعدات والسيارات')
        ->assertSee('سجل الإصلاحات الكامل')
        ->assertSee('المعدات الأكثر عطلاً')
        ->assertSee('الأعطال المتكررة')
        ->assertSee('التقارير الفنية')
        ->assertSee('TR_000075');

    // 2. Top broken equipment view ranks TR_000047 first with 7x
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'top_equipment']))
        ->assertOk()
        ->assertSee('TR_000047')
        ->assertSee('7×')
        ->assertSee('EXT-00008');

    // 3. Recurring faults view
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'recurring_faults']))
        ->assertOk()
        ->assertSee('إطارات وبنشر')
        ->assertSee('هيدروليك وليات ومعدات حفر')
        ->assertSee('معدات وسيارات تكرر فيها نفس نوع العطل');

    // 4. Technical reports view & print view
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'technical_reports']))
        ->assertOk()
        ->assertSee('التقرير الفني الهندسي')
        ->assertSee('توزيع الإصلاحات والتكلفة حسب الفرع')
        ->assertSee('توزيع الأعطال والتكلفة حسب نوع المعدة والسيارة')
        ->assertSee('أعلى 15 عملية إصلاح تكلفة خلال الفترة');

    $this->actingAs($admin)
        ->get(route('equipment-repairs.technical-report.print'))
        ->assertOk()
        ->assertSee('التقرير الفني الشامل لإصلاح المعدات والسيارات')
        ->assertSee('TR_000047');

    // 5. Excel exports work across views
    $xlsxTop = $this->actingAs($admin)
        ->get(route('equipment-repairs.export', ['view' => 'top_equipment']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($xlsxTop, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsxTop))->toContain('TR_000047');

    $xlsxRecurring = $this->actingAs($admin)
        ->get(route('equipment-repairs.export', ['view' => 'recurring_faults']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($xlsxRecurring, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsxRecurring))->toContain('إطارات وبنشر');
});

it('enforces rbac permissions and supports json crud and spreadsheet import/purge on equipment repairs', function (): void {
    $viewer = User::factory()->executiveViewer()->create();
    $supervisor = User::factory()->fleetSupervisor()->create();
    $admin = User::factory()->admin()->create();
    $repair = EquipmentRepair::factory()->create();

    $this->actingAs($viewer)
        ->get(route('equipment-repairs.index'))
        ->assertOk();

    $this->actingAs($viewer)
        ->postJson(route('equipment-repairs.store'), ['equipment_code' => 'TR_999'])
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->postJson(route('equipment-repairs.store'), [
            'branch' => 'فرع نجران',
            'equipment_code' => 'TR_999',
            'repair_cost' => 850,
            'repair_report' => 'تغيير كفر امامي',
        ])
        ->assertCreated()
        ->assertJsonPath('data.fault_category', 'إطارات وبنشر');

    $this->actingAs($supervisor)
        ->deleteJson(route('equipment-repairs.destroy', $repair))
        ->assertForbidden();

    // Scoped import
    $csv = "\xEF\xBB\xBF"
        ."م,الفرع,الموقع,الكود,تاريخ البلاغ,تكلفة الاصلاح,تقرير الاصلاح\n"
        ."1,فرع حائل,مشروع شبكات حائل,WL_000099,2026-10-15,900,كبس لي هيدروليك\n";

    $this->actingAs($admin)
        ->post(route('equipment-repairs.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('repairs.csv', $csv),
        ])
        ->assertRedirect(route('equipment-repairs.index'));

    expect(EquipmentRepair::query()->count())->toBe(1)
        ->and(EquipmentRepair::query()->first()->fault_category)->toBe('هيدروليك وليات ومعدات حفر');
});
