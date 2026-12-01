<?php

declare(strict_types=1);

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\FinancialSupportMonth;
use App\Models\FinancialSupportTransfer;
use App\Models\User;
use App\Services\DashboardService;
use Database\Seeders\FinancialSupportRealDataSeeder;

it('seeds all 4 monthly summaries and 110 transfer records matching official pdf totals', function (): void {
    $this->seed(FinancialSupportRealDataSeeder::class);

    expect(FinancialSupportMonth::query()->count())->toBe(4)
        ->and(FinancialSupportTransfer::query()->count())->toBe(110)
        ->and((int) round((float) FinancialSupportTransfer::query()->where('support_month', 8)->sum('amount')))->toBe(132066)
        ->and((int) round((float) FinancialSupportTransfer::query()->where('support_month', 9)->sum('amount')))->toBe(106621)
        ->and((int) round((float) FinancialSupportTransfer::query()->where('support_month', 10)->sum('amount')))->toBe(118747)
        ->and((int) round((float) FinancialSupportMonth::query()->sum('repair_support_amount')))->toBe(406629)
        ->and((int) round((float) FinancialSupportMonth::query()->sum('custody_amount')))->toBe(298354)
        ->and((int) round((float) FinancialSupportMonth::query()->sum('not_transferred_amount')))->toBe(56608)
        ->and((int) round((float) FinancialSupportTransfer::query()->where('support_month', 11)->where('transfer_stage', 'لم يتم التحويل')->sum('amount')))->toBe(56608)
        ->and((int) FinancialSupportMonth::query()->sum('total_equipment_count'))->toBe(90)
        ->and((int) FinancialSupportMonth::query()->sum('repaired_count'))->toBe(80)
        ->and((int) FinancialSupportMonth::query()->sum('under_repair_count'))->toBe(10);
});

it('renders financial support monthly tabs, deep-links under-repair counts per month, and displays dashboard summary table', function (): void {
    $this->seed(FinancialSupportRealDataSeeder::class);
    $user = User::factory()->operationsManager()->create();

    $month10Link = route('financial-support.index', ['month' => 10, 'repair_status' => 'لم يتم الاصلاح']);
    $month11Link = route('financial-support.index', ['month' => 11, 'repair_status' => 'لم يتم الاصلاح']);
    $month11NotTransferredLink = route('financial-support.index', ['month' => 11, 'transfer_stage' => 'لم يتم التحويل']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('موقف الدعم المالي للمعدات 2026')
        ->assertSee('شهر 8')
        ->assertSee('شهر 9')
        ->assertSee('شهر 10')
        ->assertSee('شهر 11')
        ->assertSee('110,525')
        ->assertSee('766,313')
        ->assertSee('467,959')
        ->assertSee('298,354')
        ->assertSee('56,608')
        ->assertSee($month10Link)
        ->assertSee($month11Link)
        ->assertSee($month11NotTransferredLink);

    // Inline manual update of total_equipment_count & repaired_count auto-calculates remaining under_repair_count
    $month10 = FinancialSupportMonth::query()->where('month', 10)->firstOrFail();
    $this->actingAs($user)
        ->patchJson(route('financial-support.months.custody.update', $month10), [
            'total_equipment_count' => 30,
            'repaired_count' => 24,
        ])
        ->assertOk()
        ->assertJsonPath('data.total_equipment_count', 30)
        ->assertJsonPath('data.repaired_count', 24)
        ->assertJsonPath('data.under_repair_count', 6);

    // Adding a "لم يتم التحويل" transfer in month 9 automatically surfaces its amount on the dashboard
    FinancialSupportTransfer::factory()->create([
        'support_year' => 2026,
        'support_month' => 9,
        'amount' => 14500,
        'transfer_stage' => 'لم يتم التحويل',
    ]);
    DashboardService::clearCache();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('14,500')
        ->assertSee('71,108');

    $this->actingAs($user)
        ->get(route('financial-support.index', ['month' => 9]))
        ->assertOk()
        ->assertSee('الدعم المالي')
        ->assertSee('PO-0005542')
        ->assertSee('121,121');

    // Clicking Month 10 under-repair count (3) auto-filters to Month 10's 3 under-repair items
    $this->actingAs($user)
        ->withHeaders(['X-Partial' => 'true', 'Accept' => 'application/json'])
        ->get($month10Link)
        ->assertOk()
        ->assertJsonPath('total', 3);

    // Clicking Month 11 under-repair count auto-filters to Month 11's under-repair items
    $this->actingAs($user)
        ->withHeaders(['X-Partial' => 'true', 'Accept' => 'application/json'])
        ->get($month11Link)
        ->assertOk()
        ->assertJsonPath('total', 7);

    $this->actingAs($user)
        ->withHeaders(['X-Partial' => 'true', 'Accept' => 'application/json'])
        ->get(route('financial-support.index', ['month' => 11, 'transfer_stage' => 'لم يتم التحويل']))
        ->assertOk()
        ->assertJsonPath('total', 9);
});

it('creates with optional fields, updates transfer and month summary, logs audits, exports csv, and soft deletes', function (): void {
    $this->seed(FinancialSupportRealDataSeeder::class);
    $admin = User::factory()->admin()->create();

    // Blank/minimal creation succeeds
    $this->actingAs($admin)
        ->postJson(route('financial-support.store'), [
            'support_month' => 11,
            'branch' => 'نجران',
        ])
        ->assertCreated();

    $createResponse = $this->actingAs($admin)
        ->postJson(route('financial-support.store'), [
            'support_month' => 11,
            'equipment_type' => 'شيول',
            'equipment_code' => 'WL-999',
            'amount' => 4500,
            'beneficiary_name' => 'اتحاد الخير',
            'branch' => 'نجران',
            'transfer_stage' => 'تم التحويل',
            'repair_status' => 'تم الاصلاح',
        ])
        ->assertCreated();

    $transfer = FinancialSupportTransfer::query()->findOrFail($createResponse->json('data.id'));

    $this->actingAs($admin)
        ->putJson(route('financial-support.update', $transfer), [
            'support_month' => 11,
            'equipment_code' => 'WL-999',
            'amount' => 5200,
        ])
        ->assertOk();

    expect((float) $transfer->fresh()->amount)->toBe(5200.0)
        ->and($transfer->auditLogs()->where('event', AuditEvent::Updated)->count())->toBe(1);

    // Update monthly summary custody amount
    $month11 = FinancialSupportMonth::query()->where('month', 11)->firstOrFail();

    $this->actingAs($admin)
        ->putJson(route('financial-support.months.update', $month11), [
            'repair_support_amount' => 49195,
            'custody_amount' => 50000,
            'total_equipment_count' => 13,
            'repaired_count' => 8,
            'under_repair_count' => 5,
        ])
        ->assertOk();

    expect((float) $month11->fresh()->custody_amount)->toBe(50000.0);

    // Inline custody update recalculates row total and dashboard grand totals automatically without touching other columns
    $this->actingAs($admin)
        ->patchJson(route('financial-support.months.custody.update', $month11), [
            'custody_amount' => 55000,
        ])
        ->assertOk()
        ->assertJsonPath('data.custody_amount', 55000)
        ->assertJsonPath('data.total_amount', 170725)
        ->assertJsonPath('totals.custody_amount', 308354)
        ->assertJsonPath('totals.total_amount', 781513);

    expect((float) $month11->fresh()->custody_amount)->toBe(55000.0)
        ->and((float) $month11->fresh()->repair_support_amount)->toBe(49195.0);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('55,000')
        ->assertSee('170,725')
        ->assertSee('308,354')
        ->assertSee('781,513');

    $csv = $this->actingAs($admin)
        ->get(route('financial-support.export', ['month' => 11, 'search' => 'WL-999']))
        ->assertOk()
        ->streamedContent();

    expect(extractExportText($csv))->toContain('WL-999')
        ->and(AuditLog::query()->where('event', AuditEvent::Exported)->where('auditable_type', FinancialSupportTransfer::class)->count())->toBe(1);

    $this->actingAs($admin)
        ->deleteJson(route('financial-support.destroy', $transfer))
        ->assertOk();

    expect($transfer->fresh()->trashed())->toBeTrue();

    // Purging a specific month also resets its FinancialSupportMonth summary row to zeros
    $this->actingAs($admin)
        ->post(route('financial-support.purge-all'), [
            'month' => 11,
            'year' => 2026,
        ])
        ->assertRedirect();

    $purgedMonth11 = FinancialSupportMonth::query()->where('month', 11)->firstOrFail();
    expect(FinancialSupportTransfer::query()->where('support_month', 11)->count())->toBe(0)
        ->and((float) $purgedMonth11->repair_support_amount)->toBe(0.0)
        ->and((float) $purgedMonth11->custody_amount)->toBe(0.0)
        ->and($purgedMonth11->total_equipment_count)->toBe(0)
        ->and($purgedMonth11->repaired_count)->toBe(0)
        ->and($purgedMonth11->under_repair_count)->toBe(0);
    $this->actingAs($admin)
        ->get(route('financial-support.index', ['view' => 'grouped_codes']))
        ->assertOk()
        ->assertSee('تجميع الأكواد (شهر 8 – 12)')
        ->assertSee('شهر 8')
        ->assertSee('شهر 9')
        ->assertSee('شهر 10')
        ->assertSee('شهر 11')
        ->assertSee('شهر 12');
});

it('enforces rbac permissions on financial support endpoints', function (): void {
    $this->seed(FinancialSupportRealDataSeeder::class);
    $viewer = User::factory()->executiveViewer()->create();
    $supervisor = User::factory()->fleetSupervisor()->create();
    $transfer = FinancialSupportTransfer::query()->firstOrFail();

    $this->actingAs($viewer)
        ->get(route('financial-support.index'))
        ->assertOk();

    $this->actingAs($viewer)
        ->postJson(route('financial-support.store'), ['equipment_code' => 'WL-777'])
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->postJson(route('financial-support.store'), ['equipment_code' => 'WL-778'])
        ->assertCreated();

    $this->actingAs($supervisor)
        ->deleteJson(route('financial-support.destroy', $transfer))
        ->assertForbidden();
});

it('orders grouped equipment codes with matching code families stacked together', function (): void {
    $admin = User::factory()->executiveViewer()->create();

    FinancialSupportTransfer::factory()->create([
        'support_month' => 8,
        'equipment_code' => 'TR-112',
        'amount' => 18000,
    ]);
    FinancialSupportTransfer::factory()->create([
        'support_month' => 9,
        'equipment_code' => 'EX-031',
        'amount' => 5000,
    ]);
    FinancialSupportTransfer::factory()->create([
        'support_month' => 10,
        'equipment_code' => 'EX-026',
        'amount' => 1500,
    ]);
    FinancialSupportTransfer::factory()->create([
        'support_month' => 11,
        'equipment_code' => 'EX_000026',
        'amount' => 2250,
    ]);
    FinancialSupportTransfer::factory()->create([
        'support_month' => 8,
        'equipment_code' => 'DT-029',
        'amount' => 1000,
    ]);

    $this->actingAs($admin)
        ->get(route('financial-support.index', ['view' => 'grouped_codes']))
        ->assertOk()
        ->assertSeeInOrder(['DT-029', 'EX-026', 'EX_000026', 'EX-031', 'TR-112'])
        ->assertSee('مرتبة بالأكواد المتشابهة تحت بعض');
});
