<?php

declare(strict_types=1);

use App\Models\EquipmentRepair;
use App\Models\User;
use Database\Seeders\NovemberEquipmentRepairsSeeder;
use Database\Seeders\OctoberEquipmentRepairsSeeder;
use Illuminate\Http\UploadedFile;

it('seeds both october (456) and november (534) equipment repair records, filters by month, and renders analytics', function (): void {
    $admin = User::factory()->admin()->create();

    $this->seed(OctoberEquipmentRepairsSeeder::class);
    $this->seed(NovemberEquipmentRepairsSeeder::class);

    expect(EquipmentRepair::query()->where('report_month', '2026-10')->count())->toBe(456)
        ->and(EquipmentRepair::query()->where('report_month', '2026-11')->count())->toBe(534)
        ->and(EquipmentRepair::query()->count())->toBe(990)
        ->and((float) EquipmentRepair::query()->sum('repair_cost'))->toBe(0.0);

    // 1. Default combined view & month filter
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index'))
        ->assertOk()
        ->assertSee('إصلاح المعدات والسيارات')
        ->assertSee('990')
        ->assertSee('أكتوبر 2026')
        ->assertSee('نوفمبر 2026')
        ->assertSee('تاريخ الإصلاح')
        ->assertDontSee('تاريخ البلاغ')
        ->assertDontSee('تكلفة الإصلاح');

    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['report_month' => '2026-10']))
        ->assertOk()
        ->assertSee('456')
        ->assertSee('TR_000075');

    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['report_month' => '2026-11']))
        ->assertOk()
        ->assertSee('534')
        ->assertSee('GNT_001');

    // 2. Top broken equipment view across both months & filtered for October
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'top_equipment', 'report_month' => '2026-10']))
        ->assertOk()
        ->assertSee('TR_000047')
        ->assertSee('7×')
        ->assertSee('EXT-00008');

    $topResponse = $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'top_equipment']))
        ->assertOk()
        ->assertSee('TR_000047')
        ->assertSee('2026-11-23')
        ->assertSee('2026-11-01')
        ->assertSee('2026-10-07')
        ->assertSee('تم تغير جلبة دقاق داخلية')
        ->assertDontSee('إجمالي التكلفة')
        ->assertDontSee('متوسط الإصلاح');

    $topHtml = $topResponse->getContent();
    expect(strpos($topHtml, '2026-10-07'))->toBeLessThan(strpos($topHtml, '2026-11-23'));

    // 3. Recurring faults view
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'recurring_faults']))
        ->assertOk()
        ->assertSee('تكرار إصلاح المعدات والسيارات حسب الورشة')
        ->assertSee('شهر 10')
        ->assertSee('شهر 11')
        ->assertSee('EXT-00008')
        ->assertSee('إطارات وبنشر')
        ->assertSee('هيدروليك وليات ومعدات حفر')
        ->assertSee('معدات وسيارات تكرر فيها نفس نوع العطل');

    // 4. Technical reports view & print view
    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'technical_reports']))
        ->assertOk()
        ->assertSee('التقرير الفني الهندسي')
        ->assertSee('توزيع الأعطال والإصلاحات حسب الفرع')
        ->assertSee('توزيع الأعطال حسب نوع المعدة والسيارة')
        ->assertDontSee('متوسط الإصلاح')
        ->assertDontSee('إجمالي التكلفة');

    $this->actingAs($admin)
        ->get(route('equipment-repairs.technical-report.print'))
        ->assertOk()
        ->assertSee('التقرير الفني الشامل لإصلاح المعدات والسيارات')
        ->assertSee('TR_000047');

    // 4b. Heavy faults & overhauls tab ordered chronologically from Month 10 to Month 11
    $heavyResponse = $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'heavy_faults']))
        ->assertOk()
        ->assertSee('إصلاح الأعطال الثقيلة')
        ->assertSee('كود المعدة')
        ->assertSee('النوع')
        ->assertSee('الفرع')
        ->assertSee('ملخص الأعمال المسجلة (مرتبة زمنياً حسب الأشهر)')
        ->assertSee('WL_000003')
        ->assertSee('WL_000008');

    $heavyHtml = $heavyResponse->getContent();
    $tableBodyHtml = substr($heavyHtml, (int) strpos($heavyHtml, '<tbody'));
    expect(strpos($tableBodyHtml, 'WL_000003'))->toBeLessThan(strpos($tableBodyHtml, 'RH-14'))
        ->and(strpos($tableBodyHtml, 'RH-14'))->toBeLessThan(strpos($tableBodyHtml, 'AR_000014'));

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

    $xlsxRecurringEquipment = $this->actingAs($admin)
        ->get(route('equipment-repairs.export', ['view' => 'recurring_faults', 'section' => 'equipment']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($xlsxRecurringEquipment, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsxRecurringEquipment))->toContain('EXT-00008');

    $xlsxHeavy = $this->actingAs($admin)
        ->get(route('equipment-repairs.export', ['view' => 'heavy_faults']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($xlsxHeavy, 'PK'))->toBeTrue()
        ->and(extractExportText($xlsxHeavy))->toContain('WL_000003');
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

    // Non-destructive import: existing records remain intact, Arabic DD/MM/YYYY ص/م timestamps parse accurately, and months order chronologically
    $csv = "\xEF\xBB\xBF"
        ."م,الفرع,الموقع,الكود,تاريخ البلاغ,تقرير الاصلاح\n"
        ."1,فرع حائل,مشروع شبكات حائل,WL_000099,30/09/2026 02:44:02 م,كبس لي هيدروليك\n"
        ."2,فرع نجران,الورشة المركزية بنجران,CR_000004,30/09/2026 07:26:04 ص,تغيير كفر امامي\n";

    $this->actingAs($admin)
        ->post(route('equipment-repairs.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('repairs-sep.csv', $csv),
        ])
        ->assertRedirect(route('equipment-repairs.index'));

    $importedWl = EquipmentRepair::query()->where('equipment_code', 'WL_000099')->first();
    expect(EquipmentRepair::query()->count())->toBe(4)
        ->and($importedWl)->not->toBeNull()
        ->and($importedWl->report_month)->toBe('2026-09')
        ->and($importedWl->reported_at?->format('Y-m-d H:i:s'))->toBe('2026-09-30 14:44:02')
        ->and($importedWl->extra_columns)->toBeNull()
        ->and($importedWl->fault_category)->toBe('هيدروليك وليات ومعدات حفر');

    // Re-importing same file skips exact duplicates cleanly without deleting anything
    $this->actingAs($admin)
        ->post(route('equipment-repairs.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('repairs-sep.csv', $csv),
        ])
        ->assertRedirect(route('equipment-repairs.index'));

    expect(EquipmentRepair::query()->count())->toBe(4);
});
