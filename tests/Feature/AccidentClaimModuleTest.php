<?php

declare(strict_types=1);

use App\Models\AccidentClaim;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\UploadedFile;

it('manages separate accidents and insurance claims tabs with scoped import and purge', function (): void {
    $admin = User::factory()->admin()->create();

    // 1. Default tab is حوادث سيارات alongside حوادث معدات، تحقيقات، مطالبات التأمين
    $this->actingAs($admin)
        ->get(route('accident-claims.index'))
        ->assertOk()
        ->assertSee('الحوادث ومطالبة التأمين')
        ->assertSee('حوادث سيارات')
        ->assertSee('حوادث معدات')
        ->assertSee('تحقيقات')
        ->assertSee('جدول سجل حوادث السيارات')
        ->assertSee('كود المستخدم')
        ->assertSee('السجل')
        ->assertSee('سجل حوادث السيارات نظيف ولا توجد حوادث مسجلة');

    // 2. Scoped import into حوادث سيارات, حوادث معدات, تحقيقات tabs
    $accidentsCsv = "\xEF\xBB\xBF"
        ."م,كود المستخدم,الفرع,السجل,ملاحظات\n"
        ."1,USR-101,الرياض,شركة المقاولات,حادث سيارة بسيط\n"
        ."2,USR-202,مكة,المؤسسة,تم التقييم\n";

    $this->actingAs($admin)
        ->post(route('accident-claims.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('car-accidents.csv', $accidentsCsv),
            'record_type' => AccidentClaim::TYPE_CAR_ACCIDENT,
        ])
        ->assertRedirect(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_CAR_ACCIDENT]));

    $equipCsv = "\xEF\xBB\xBF"
        ."م,كود المستخدم,الفرع,السجل,ملاحظات\n"
        ."1,EQP-303,جدة,المشروع الشمالي,حادث معدة\n";

    $this->actingAs($admin)
        ->post(route('accident-claims.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('equip-accidents.csv', $equipCsv),
            'record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT,
        ])
        ->assertRedirect(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT]));

    $investigationsCsv = "\xEF\xBB\xBF"
        ."م,كود المستخدم,الفرع,السجل,ملاحظات\n"
        ."1,INV-404,الدمام,إدارة التشغيل,تحقيق مفتوح\n";

    $this->actingAs($admin)
        ->post(route('accident-claims.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('investigations.csv', $investigationsCsv),
            'record_type' => AccidentClaim::TYPE_INVESTIGATION,
        ])
        ->assertRedirect(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_INVESTIGATION]));

    // 3. Scoped import into مطالبات التأمين tab
    $claimsCsv = "\xEF\xBB\xBF"
        ."كود السيارة,رقم اللوحة,تاريخ الحادث,موقع الحادث,الفرع,السائق,رقم تقرير نجم,رقم المطالبة,شركة التأمين,نسبة المسؤولية,التكلفة التقديرية,مبلغ التعويض,حالة الحادث\n"
        ."C_000120,أ ب ج 4521,2026-11-10,طريق الملك فهد,الرياض,أحمد محمد,NJM-884120,CLM-55210,التعاونية,0,12500,12500,تم التعويض\n"
        ."C_000250,د هـ و 7711,2026-11-20,مشروع ولي العهد,مكة,سعيد علي,NJM-991002,CLM-66120,ولاء,50,8000,,تحت الإجراء\n";

    $this->actingAs($admin)
        ->post(route('accident-claims.import.direct'), [
            'file' => UploadedFile::fake()->createWithContent('claims.csv', $claimsCsv),
            'record_type' => AccidentClaim::TYPE_INSURANCE_CLAIM,
        ])
        ->assertRedirect(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_INSURANCE_CLAIM]));

    expect(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_CAR_ACCIDENT)->count())->toBe(2)
        ->and(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_EQUIPMENT_ACCIDENT)->count())->toBe(1)
        ->and(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_INVESTIGATION)->count())->toBe(1)
        ->and(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_INSURANCE_CLAIM)->count())->toBe(2);

    // 4. Each tab renders ONLY its own records
    $this->actingAs($admin)
        ->get(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_CAR_ACCIDENT]))
        ->assertOk()
        ->assertSee('USR-101')
        ->assertDontSee('EQP-303')
        ->assertDontSee('INV-404')
        ->assertDontSee('NJM-884120');

    $this->actingAs($admin)
        ->get(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT]))
        ->assertOk()
        ->assertSee('EQP-303')
        ->assertSee('جدول سجل حوادث المعدات')
        ->assertDontSee('USR-101');

    $this->actingAs($admin)
        ->get(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_INVESTIGATION]))
        ->assertOk()
        ->assertSee('INV-404')
        ->assertSee('جدول سجل التحقيقات')
        ->assertDontSee('USR-101');

    $this->actingAs($admin)
        ->get(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_INSURANCE_CLAIM]))
        ->assertOk()
        ->assertSee('NJM-884120')
        ->assertSee('20,500')
        ->assertDontSee('USR-101');

    // 5. Scoped purge of حوادث سيارات does NOT delete other tabs
    $this->actingAs($admin)
        ->post(route('accident-claims.purge-all'), ['record_type' => AccidentClaim::TYPE_CAR_ACCIDENT])
        ->assertRedirect(route('accident-claims.index', ['record_type' => AccidentClaim::TYPE_CAR_ACCIDENT]));

    expect(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_CAR_ACCIDENT)->count())->toBe(0)
        ->and(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_EQUIPMENT_ACCIDENT)->count())->toBe(1)
        ->and(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_INVESTIGATION)->count())->toBe(1)
        ->and(AccidentClaim::query()->where('record_type', AccidentClaim::TYPE_INSURANCE_CLAIM)->count())->toBe(2);
});

it('enforces rbac permissions on accident claims endpoints', function (): void {
    $viewer = User::factory()->executiveViewer()->create();
    $supervisor = User::factory()->fleetSupervisor()->create();
    $claim = AccidentClaim::factory()->create();

    $this->actingAs($viewer)
        ->get(route('accident-claims.index'))
        ->assertOk();

    $this->actingAs($viewer)
        ->postJson(route('accident-claims.store'), ['user_code' => 'USR-1'])
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->postJson(route('accident-claims.store'), ['user_code' => 'USR-1', 'record_type' => AccidentClaim::TYPE_ACCIDENT])
        ->assertCreated();

    $this->actingAs($supervisor)
        ->deleteJson(route('accident-claims.destroy', $claim))
        ->assertForbidden();
});

it('displays live unclosed car accidents, equipment accidents, and investigations counts on the executive dashboard', function (): void {
    $admin = User::factory()->admin()->create();

    // 2 unclosed + 1 closed car accidents -> should display 2
    $carOpen = AccidentClaim::factory()->create([
        'record_type' => AccidentClaim::TYPE_CAR_ACCIDENT,
        'claim_status' => 'تحت الإجراء',
    ]);
    AccidentClaim::factory()->create([
        'record_type' => AccidentClaim::TYPE_CAR_ACCIDENT,
        'claim_status' => null,
    ]);
    AccidentClaim::factory()->create([
        'record_type' => AccidentClaim::TYPE_CAR_ACCIDENT,
        'claim_status' => 'مغلق',
    ]);

    // 1 unclosed + 1 closed equipment accident -> should display 1
    AccidentClaim::factory()->create([
        'record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT,
        'claim_status' => 'مفتوح',
    ]);
    AccidentClaim::factory()->create([
        'record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT,
        'claim_status' => 'تم الإغلاق',
    ]);

    // 3 unclosed investigations -> should display 3
    AccidentClaim::factory()->count(3)->create([
        'record_type' => AccidentClaim::TYPE_INVESTIGATION,
        'claim_status' => 'قيد التحقيق',
    ]);

    DashboardService::clearCache();

    $summary = app(DashboardService::class)->getSummary();
    $accidentsCard = collect($summary['executive_cards'])->firstWhere('key', 'accidents_and_insurance_status');

    expect($accidentsCard)->not->toBeNull()
        ->and($accidentsCard['title'])->toBe('حوادث وتحقيقات لم تغلق')
        ->and($accidentsCard['cells'][0]['label'])->toBe('حوادث سيارات')
        ->and($accidentsCard['cells'][0]['value'])->toBe('2')
        ->and($accidentsCard['cells'][0]['params'])->toBe(['record_type' => AccidentClaim::TYPE_CAR_ACCIDENT])
        ->and($accidentsCard['cells'][1]['label'])->toBe('حوادث معدات')
        ->and($accidentsCard['cells'][1]['value'])->toBe('1')
        ->and($accidentsCard['cells'][1]['params'])->toBe(['record_type' => AccidentClaim::TYPE_EQUIPMENT_ACCIDENT])
        ->and($accidentsCard['cells'][2]['label'])->toBe('تحقيقات')
        ->and($accidentsCard['cells'][2]['value'])->toBe('3')
        ->and($accidentsCard['cells'][2]['params'])->toBe(['record_type' => AccidentClaim::TYPE_INVESTIGATION]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('حوادث وتحقيقات لم تغلق')
        ->assertSee('حوادث سيارات')
        ->assertSee('حوادث معدات')
        ->assertSee('تحقيقات')
        ->assertSee('record_type=car_accident')
        ->assertSee('record_type=equipment_accident')
        ->assertSee('record_type=investigation')
        ->assertDontSee('موقف الحوادث والتأمينات')
        ->assertDontSee('مبالغ من التأمين غير مستردة');

    // Closing a car accident live updates dashboard count from 2 to 1
    $this->actingAs($admin)
        ->putJson(route('accident-claims.update', $carOpen), [
            'record_type' => AccidentClaim::TYPE_CAR_ACCIDENT,
            'claim_status' => 'مغلق',
        ])
        ->assertOk();

    $updatedSummary = app(DashboardService::class)->getSummary();
    $updatedCard = collect($updatedSummary['executive_cards'])->firstWhere('key', 'accidents_and_insurance_status');
    expect($updatedCard['cells'][0]['value'])->toBe('1');
});
