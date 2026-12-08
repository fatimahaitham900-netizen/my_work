<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Driver;
use App\Models\EquipmentBreakdown;
use App\Models\EquipmentDistribution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('badoun mining page separates production units and links distributions, drivers, and workshop breakdowns', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);

    EquipmentDistribution::create([
        'equipment_code' => 'WL_000101',
        'equipment_type' => 'شيولات',
        'branch' => 'نجران',
        'site_location' => 'كسارة الضيقة',
        'equipment_status' => 'تم تشغيلها ساعة أو أكثر',
    ]);

    EquipmentDistribution::create([
        'equipment_code' => 'DT_000202',
        'equipment_type' => 'قلابات',
        'branch' => 'الرياض',
        'site_location' => 'خلاطة اسفلت الجنادرية',
        'equipment_status' => 'متعطلة في الورشة',
    ]);

    // Non-mining project should not appear
    EquipmentDistribution::create([
        'equipment_code' => 'EX_000999',
        'equipment_type' => 'حفارات',
        'branch' => 'مكة',
        'site_location' => 'مشروع ولي العهد',
        'equipment_status' => 'تم تشغيلها ساعة أو أكثر',
    ]);

    Driver::create([
        'equipment_code' => 'WL_000101',
        'branch' => 'نجران',
        'site_location' => 'كسارة الضيقة',
        'driver_name' => 'أحمد محمد السائق',
        'nationality' => 'اليمن',
        'sponsor' => 'كفالة شركة',
        'staff_category' => 'driver',
    ]);

    EquipmentBreakdown::create([
        'equipment_code' => 'DT_000202',
        'equipment_name' => 'قلاب',
        'workshop_name' => 'ورشة الرياض',
        'fault_description' => 'عطل هيدروليك رئيسي',
        'repair_status' => 'in_workshop',
        'workshop_status' => 'بانتظار قطع',
        'breakdown_date' => now()->subDays(5),
    ]);

    $response = $this->actingAs($admin)->get(route('badoun-mining.index'));

    $response->assertOk()
        ->assertSee('معدات شركة بادون للتعدين')
        ->assertSee('كسارة الضيقة')
        ->assertSee('خلاطة اسفلت الجنادرية')
        ->assertSee('WL_000101')
        ->assertSee('DT_000202')
        ->assertSee('أحمد محمد السائق')
        ->assertSee('ورشة الرياض')
        ->assertSee('عطل هيدروليك رئيسي')
        ->assertDontSee('EX_000999');

    $exportResponse = $this->actingAs($admin)->get(route('badoun-mining.export'));
    $exportResponse->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
        ->assertSee('كسارة الضيقة')
        ->assertSee('أحمد محمد السائق');
});

