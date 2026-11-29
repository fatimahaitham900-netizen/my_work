<?php

declare(strict_types=1);

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\MaintenanceDeviation;
use App\Models\User;
use App\Services\MaintenanceDeviationService;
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
        ->assertSee('32%');

    $this->actingAs($admin)
        ->get(route('maintenance-deviations.index', ['view' => 'analysis']))
        ->assertOk()
        ->assertSee('تحليل انحراف الصيانة وطرق المعالجة')
        ->assertSee('الأسباب الجذرية المرصودة لانحراف الصيانة')
        ->assertSee('خطة وطرق معالجة انحراف الصيانة');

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
