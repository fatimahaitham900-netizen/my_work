<?php

declare(strict_types=1);

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\DailyMaintenanceDeviation;
use App\Models\MaintenanceDeviation;
use App\Models\PreventiveMaintenanceDeviation;
use App\Models\User;
use App\Services\DailyMaintenanceDeviationService;
use App\Services\MaintenanceDeviationService;
use App\Services\PreventiveMaintenanceDeviationService;
use Database\Seeders\MaintenanceDeviationsRealDataSeeder;
use Illuminate\Http\UploadedFile;

it('seeds all 30 month days (17 filled + 13 open rows to end of month) and computes 99% / 68% / 1% / 32% averages accurately', function (): void {
    $this->seed(MaintenanceDeviationsRealDataSeeder::class);

    $summary = app(MaintenanceDeviationService::class)->summaryAverages();

    expect(MaintenanceDeviation::query()->count())->toBe(30)
        ->and($summary['active_days'])->toBe(11)
        ->and($summary['daily_maintenance_rate'])->toBe(99)
        ->and($summary['preventive_maintenance_rate'])->toBe(68)
        ->and($summary['daily_deviation_rate'])->toBe(1)
        ->and($summary['preventive_deviation_rate'])->toBe(32);
});

it('renders maintenance deviations page and dashboard box with regular and preventive deviation percentages', function (): void {
    $this->seed(MaintenanceDeviationsRealDataSeeder::class);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('انحراف الصيانات')
        ->assertSee('الصيانة العادية')
        ->assertSee('الصيانة الوقائية')
        ->assertSee('1%')
        ->assertSee('32%');

    $this->actingAs($admin)
        ->get(route('maintenance-deviations.index'))
        ->assertOk()
        ->assertSee('انحراف الصيانات')
        ->assertSee('مسؤول الصيانة مجاز')
        ->assertSee('99%')
        ->assertSee('68%')
        ->assertSee('32%')
        ->assertDontSee('تحليل انحراف الصيانة وطرق المعالجة')
        ->assertDontSee('الأسباب الجذرية المرصودة لانحراف الصيانة')
        ->assertDontSee('خطة وطرق معالجة انحراف الصيانة');

    MaintenanceDeviation::query()->first()?->update([
        'extra_columns' => [
            '__exact__' => [
                'التاريخ' => '1',
                'نسبة انحراف الصيانة الوقائية' => 'مسؤول الصيانة مجاز',
            ],
        ],
    ]);

    $this->actingAs($admin)
        ->get(route('maintenance-deviations.index'))
        ->assertOk()
        ->assertSee('مسؤول الصيانة مجاز');
});

it('creates, updates, exports csv, logs audits, and soft-deletes maintenance deviation records', function (): void {
    $this->seed(MaintenanceDeviationsRealDataSeeder::class);
    $admin = User::factory()->admin()->create();
    $viewer = User::factory()->executiveViewer()->create();

    $createResponse = $this->actingAs($admin)
        ->postJson(route('maintenance-deviations.store'), [
            'day_number' => 18,
            'row_type' => 'active',
            'daily_maintenance_rate' => 98,
            'preventive_maintenance_rate' => 80,
        ])
        ->assertCreated();

    $record = MaintenanceDeviation::query()->findOrFail($createResponse->json('data.id'));

    expect((int) round((float) $record->daily_deviation_rate))->toBe(2)
        ->and((int) round((float) $record->preventive_deviation_rate))->toBe(20);

    $this->actingAs($admin)
        ->putJson(route('maintenance-deviations.update', $record), [
            'day_number' => 18,
            'row_type' => 'active',
            'daily_maintenance_rate' => 99,
            'preventive_maintenance_rate' => 75,
        ])
        ->assertOk();

    expect((int) round((float) $record->fresh()->preventive_deviation_rate))->toBe(25)
        ->and($record->auditLogs()->where('event', AuditEvent::Updated)->count())->toBe(1);

    $csv = $this->actingAs($admin)
        ->get(route('maintenance-deviations.export'))
        ->assertOk()
        ->streamedContent();

    expect(extractExportText($csv))->toContain('مسؤول الصيانة مجاز')
        ->and(AuditLog::query()->where('event', AuditEvent::Exported)->where('auditable_type', MaintenanceDeviation::class)->count())->toBe(1);

    $this->actingAs($viewer)->deleteJson(route('maintenance-deviations.destroy', $record))->assertForbidden();
    $this->actingAs($admin)->deleteJson(route('maintenance-deviations.destroy', $record))->assertOk();

    expect($record->fresh()->trashed())->toBeTrue();
});

it('imports maintenance deviations CSV without status_note column and classifies on_leave rows safely', function (): void {
    $admin = User::factory()->admin()->create();

    $csv = implode("\n", [
        'التاريخ,نسبة الصيانة اليومية,نسبة الصيانة الوقائية,نسبة انحراف الصيانة اليومية,نسبة انحراف الصيانة الوقائية,ملاحظات',
        '1,,,,مسؤول الصيانة مجاز,',
        '2,0.99,0.65,0.01,0.35,',
        '3,1,0.75,0,0.25,',
        'الإجمالي,0.995,0.70,0.005,0.30,',
    ]);

    $file = UploadedFile::fake()->createWithContent('deviations.csv', $csv);

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.import.direct'), [
            'file' => $file,
            'import_mode' => 'replace',
        ])
        ->assertRedirect();

    $day1 = MaintenanceDeviation::query()->where('day_number', 1)->first();
    $day2 = MaintenanceDeviation::query()->where('day_number', 2)->first();
    $day3 = MaintenanceDeviation::query()->where('day_number', 3)->first();
    $summary = app(MaintenanceDeviationService::class)->summaryAverages();

    expect(MaintenanceDeviation::query()->count())->toBe(3)
        ->and($day1)->not->toBeNull()
        ->and($day1->row_type)->toBe('on_leave')
        ->and($day1->status_note)->toBe('مسؤول الصيانة مجاز')
        ->and($day2)->not->toBeNull()
        ->and($day2->row_type)->toBe('active')
        ->and((int) round((float) $day2->daily_maintenance_rate))->toBe(99)
        ->and((int) round((float) $day2->preventive_maintenance_rate))->toBe(65)
        ->and((int) round((float) $day2->daily_deviation_rate))->toBe(1)
        ->and((int) round((float) $day2->preventive_deviation_rate))->toBe(35)
        ->and((int) round((float) $day3->daily_maintenance_rate))->toBe(100)
        ->and((int) round((float) $day3->preventive_maintenance_rate))->toBe(75)
        ->and($summary['daily_maintenance_rate'])->toBe(100)
        ->and($summary['preventive_maintenance_rate'])->toBe(70)
        ->and($summary['preventive_deviation_rate'])->toBe(30);
});

it('supports cumulative daily maintenance deviations sub-page imports without deleting previous days', function (): void {
    $admin = User::factory()->admin()->create();

    $day1Csv = "\xEF\xBB\xBF"
        ."م,الفرع,الموقع,النوع,الكود,ساعات العمل,التاريخ,رد الصيانة\n"
        ."1,المدينة المنورة,AL Madinah housing/ارض النقل,مولدات كهرباء,GN_000057,8,5\\12\\2026,يوم بعد يوم\n"
        ."2,فرع نجران,Aldaqia Workshop/ورشة الضيقة,شيولات,WL_000012,8,5\\12\\2026,توقف دينا الصيانة للفحص الدورية\n";

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.daily.import'), [
            'file' => UploadedFile::fake()->createWithContent('daily-day1.csv', $day1Csv),
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'daily']));

    expect(DailyMaintenanceDeviation::query()->count())->toBe(2)
        ->and(DailyMaintenanceDeviation::query()->where('equipment_code', 'GN_000057')->firstOrFail()->report_date?->toDateString())->toBe('2026-12-05');

    // Day 2 import MUST accumulate (total becomes 3, Day 1 stays intact!)
    $day2Csv = "\xEF\xBB\xBF"
        ."م,الفرع,الموقع,النوع,الكود,ساعات العمل,التاريخ,رد الصيانة\n"
        ."1,فرع جدة,Jeddah Maintenance/تشغيل وصيانة جدة,باك هو لودر,BL_000002,8,6/12/2026,عدم توفر فرقة صيانة\n";

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.daily.import'), [
            'file' => UploadedFile::fake()->createWithContent('daily-day2.csv', $day2Csv),
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'daily']));

    expect(DailyMaintenanceDeviation::query()->count())->toBe(3);

    // Re-importing Day 1 skips exact duplicates cleanly
    $this->actingAs($admin)
        ->post(route('maintenance-deviations.daily.import'), [
            'file' => UploadedFile::fake()->createWithContent('daily-day1.csv', $day1Csv),
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'daily']));

    expect(DailyMaintenanceDeviation::query()->count())->toBe(3);

    $this->actingAs($admin)
        ->get(route('maintenance-deviations.index', ['view' => 'daily']))
        ->assertOk()
        ->assertSee('انحراف الصيانة اليومية')
        ->assertSee('GN_000057')
        ->assertSee('BL_000002')
        ->assertSee('05/12/2026')
        ->assertSee('06/12/2026');
});

it('supports cumulative preventive maintenance deviations imports with multi-line items and repeat tracking', function (): void {
    $admin = User::factory()->admin()->create();

    $day1Csv = "\xEF\xBB\xBF"
        ."تقرير المعدات التي ضمن خطة الصيانة الحالية في تاريخ 21/11/2026\n"
        ."م,الفرع,نوع المعدة,الكود,العداد,الاصناف,الملاحظات\n"
        ."1,فرع احد رفيدة,جريدرات,GR_000003,5495,SWING MOTOR GEAR OIL TRANS DRIVE 50,تاخر توريد موازنة زيت الماكينه\n"
        .",,,,,ENGINE OIL SAE 15W40,\n"
        ."2,فرع مكة المكرمة,رصاصات ترابية,SC_000025,12197,HYDRAULIC OIL ISO 46,عدم توفر دعم مالى\n";

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.preventive.import'), [
            'file' => UploadedFile::fake()->createWithContent('preventive-day1.csv', $day1Csv),
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'preventive']));

    expect(PreventiveMaintenanceDeviation::query()->count())->toBe(2);

    $gr = PreventiveMaintenanceDeviation::query()->where('equipment_code', 'GR_000003')->firstOrFail();
    expect($gr->report_date?->toDateString())->toBe('2026-11-21')
        ->and($gr->items_text)->toContain('SWING MOTOR GEAR OIL TRANS DRIVE 50')
        ->and($gr->items_text)->toContain('ENGINE OIL SAE 15W40');

    // Day 2: GR_000003 repeats again on 22/11/2026
    $day2Csv = "\xEF\xBB\xBF"
        ."م,الفرع,نوع المعدة,الكود,العداد,الاصناف,الملاحظات\n"
        ."1,فرع احد رفيدة,جريدرات,GR_000003,5510,ENGINE OIL SAE 15W40,تاخر توريد موازنة زيت الماكينه\n";

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.preventive.import'), [
            'file' => UploadedFile::fake()->createWithContent('preventive-day2.csv', $day2Csv),
            'report_date' => '2026-11-22',
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'preventive']));

    expect(PreventiveMaintenanceDeviation::query()->count())->toBe(3);

    $this->actingAs($admin)
        ->get(route('maintenance-deviations.index', ['view' => 'preventive', 'repeated_only' => '1']))
        ->assertOk()
        ->assertSee('انحراف الصيانة الوقائية')
        ->assertSee('GR_000003')
        ->assertSee('2×')
        ->assertDontSee('SC_000025');
});

it('imports real xlsx files natively and preserves cumulative monthly history even after purging detailed rows', function (): void {
    $admin = User::factory()->admin()->create();

    // 1. Download real XLSX template for daily deviations and re-upload it directly
    $dailyXlsx = $this->actingAs($admin)
        ->get(route('maintenance-deviations.daily.template'))
        ->assertOk()
        ->streamedContent();

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.daily.import'), [
            'file' => UploadedFile::fake()->createWithContent('daily-day1.xlsx', $dailyXlsx),
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'daily']));

    expect(DailyMaintenanceDeviation::query()->count())->toBe(1);

    // 2. Purge detailed table -> detailed count becomes 0, BUT cumulative matrix keeps GN_000057 on day 5!
    $this->actingAs($admin)
        ->delete(route('maintenance-deviations.daily.purge-all'))
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'daily']));

    expect(DailyMaintenanceDeviation::query()->count())->toBe(0);

    $cumAfterPurge = app(DailyMaintenanceDeviationService::class)->monthlyCumulativeMatrix();
    expect($cumAfterPurge['rows'])->toHaveCount(1)
        ->and($cumAfterPurge['rows'][0]['equipment_code'])->toBe('GN_000057')
        ->and($cumAfterPurge['rows'][0]['total_count'])->toBe(1);

    // 3. Upload Day 2 with same code GN_000057 + new code WL_000099 -> GN_000057 becomes 2 days, WL_000099 added with 1 day!
    $day2Csv = "\xEF\xBB\xBF"
        ."م,الفرع,الموقع,النوع,الكود,ساعات العمل,التاريخ,رد الصيانة\n"
        ."1,المدينة المنورة,ارض النقل,مولدات كهرباء,GN_000057,8,06/12/2026,يوم بعد يوم\n"
        ."2,فرع نجران,ورشة الضيقة,شيولات,WL_000099,8,06/12/2026,عدم توفر فرقة صيانة\n";

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.daily.import'), [
            'file' => UploadedFile::fake()->createWithContent('daily-day2.csv', $day2Csv),
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'daily']));

    $cumAfterDay2 = app(DailyMaintenanceDeviationService::class)->monthlyCumulativeMatrix();
    expect($cumAfterDay2['rows'])->toHaveCount(2)
        ->and($cumAfterDay2['rows'][0]['equipment_code'])->toBe('GN_000057')
        ->and($cumAfterDay2['rows'][0]['total_count'])->toBe(2)
        ->and($cumAfterDay2['rows'][1]['equipment_code'])->toBe('WL_000099')
        ->and($cumAfterDay2['rows'][1]['total_count'])->toBe(1);

    // 4. Same native XLSX + permanent cumulative history check for Preventive Maintenance Deviations
    $prevXlsx = $this->actingAs($admin)
        ->get(route('maintenance-deviations.preventive.template'))
        ->assertOk()
        ->streamedContent();

    $this->actingAs($admin)
        ->post(route('maintenance-deviations.preventive.import'), [
            'file' => UploadedFile::fake()->createWithContent('prev-day1.xlsx', $prevXlsx),
            'report_date' => '2026-11-21',
        ])
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'preventive']));

    expect(PreventiveMaintenanceDeviation::query()->count())->toBe(1);

    $this->actingAs($admin)
        ->delete(route('maintenance-deviations.preventive.purge-all'))
        ->assertRedirect(route('maintenance-deviations.index', ['view' => 'preventive']));

    expect(PreventiveMaintenanceDeviation::query()->count())->toBe(0);

    $prevCum = app(PreventiveMaintenanceDeviationService::class)->monthlyCumulativeMatrix();
    expect($prevCum['rows'])->toHaveCount(1)
        ->and($prevCum['rows'][0]['equipment_code'])->toBe('GR_000003')
        ->and($prevCum['rows'][0]['total_count'])->toBe(1);

    // 5. Cumulative Excel exports for both Daily and Preventive match the 1..31 matrix design
    $dailyCumXlsx = $this->actingAs($admin)
        ->get(route('maintenance-deviations.daily.export', ['mode' => 'cumulative']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($dailyCumXlsx, 'PK'))->toBeTrue()
        ->and(extractExportText($dailyCumXlsx))->toContain('GN_000057')
        ->and(extractExportText($dailyCumXlsx))->toContain('إجمالي التكرار')
        ->and(extractExportText($dailyCumXlsx))->toContain('الإجمالي اليومي');

    $prevCumXlsx = $this->actingAs($admin)
        ->get(route('maintenance-deviations.preventive.export', ['mode' => 'cumulative']))
        ->assertOk()
        ->streamedContent();
    expect(str_starts_with($prevCumXlsx, 'PK'))->toBeTrue()
        ->and(extractExportText($prevCumXlsx))->toContain('GR_000003')
        ->and(extractExportText($prevCumXlsx))->toContain('إجمالي التكرار')
        ->and(extractExportText($prevCumXlsx))->toContain('الإجمالي اليومي');
});
