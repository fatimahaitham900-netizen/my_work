<?php

declare(strict_types=1);

use App\Models\EquipmentDistribution;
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
        ->assertDontSee('تكلفة الإصلاح')
        ->assertDontSee('التقارير الفنية')
        ->assertDontSee('إصلاح الأعطال الثقيلة');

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
        ->assertDontSee('متوسط الإصلاح')
        ->assertDontSee('العطل الأبرز')
        ->assertDontSee('إجمالي المعدات والسيارات المخدومة')
        ->assertDontSee('معدات متكررة الأعطال (مرتين فأكثر)')
        ->assertDontSee('إجمالي بلاغات المعدات المتكررة')
        ->assertDontSee('جميع المواقع')
        ->assertDontSee('جميع التصنيفات')
        ->assertDontSee('جميع الأكواد');

    $topHtml = $topResponse->getContent();
    expect(strpos($topHtml, '2026-10-07'))->toBeLessThan(strpos($topHtml, '2026-11-23'));

    // 3. Recurring faults view (with equipment_type linked from توزيعة المعدات in its own column)
    EquipmentDistribution::factory()->create([
        'equipment_code' => 'EXT-00008',
        'equipment_type' => 'حفار مجنزر دقاق',
    ]);

    $this->actingAs($admin)
        ->get(route('equipment-repairs.index', ['view' => 'recurring_faults']))
        ->assertOk()
        ->assertSee('تكرار إصلاح المعدات والسيارات حسب الورشة')
        ->assertSee('كود المعدة')
        ->assertSee('نوع المعدة')
        ->assertSee('حفار مجنزر دقاق')
        ->assertSee('شهر 10')
        ->assertSee('شهر 11')
        ->assertSee('EXT-00008')
        ->assertDontSee('كود المعدة والنوع')
        ->assertDontSee('الورشة / الموقع والفرع')
        ->assertDontSee('أبرز الأعطال المتكررة')
        ->assertDontSee('تحليل الأعطال المتكررة حسب التصنيف الفني')
        ->assertDontSee('معدات وسيارات تكرر فيها نفس نوع العطل');

    // 4. Excel exports work across views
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
