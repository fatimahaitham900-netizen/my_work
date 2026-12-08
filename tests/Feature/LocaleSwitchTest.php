<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('switching language to english translates the entire dashboard and flips direction to ltr', function (): void {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);

    // Switch to English
    $this->actingAs($admin)
        ->get(route('locale.switch', ['locale' => 'en']))
        ->assertRedirect();

    $enResponse = $this->actingAs($admin)->get(route('dashboard'));
    $enResponse->assertOk()
        ->assertSee('lang="en" dir="ltr"', false)
        ->assertSee('Executive Office')
        ->assertSee('Executive Dashboard')
        ->assertSee('Badoun Mining Equipment')
        ->assertSee('Haithem Nabil')
        ->assertSee('Language')
        ->assertSee('Total Company Equipment');

    // Switch back to Arabic
    $this->actingAs($admin)
        ->get(route('locale.switch', ['locale' => 'ar']))
        ->assertRedirect();

    $arResponse = $this->actingAs($admin)->get(route('dashboard'));
    $arResponse->assertOk()
        ->assertSee('lang="ar" dir="rtl"', false)
        ->assertSee('المكتب التنفيذي')
        ->assertSee('هيثم نبيل');
});

