<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use App\Support\SystemPages;

it('shows user management link only to admin and blocks non-admin access', function (): void {
    $haithemAdmin = User::factory()->admin()->create([
        'name' => 'هيثم',
        'email' => 'admin@fleet.local',
    ]);

    $supervisor = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
    ]);

    $this->actingAs($haithemAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('إدارة المستخدمين');

    $this->actingAs($haithemAdmin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('قائمة المستخدمين وصلاحيات الصفحات')
        ->assertSee('هيثم (الأدمن)');

    $this->actingAs($supervisor)
        ->get(route('equipment-breakdowns.index'))
        ->assertOk()
        ->assertDontSee('إدارة المستخدمين');

    $this->actingAs($supervisor)
        ->get(route('users.index'))
        ->assertForbidden();
});

it('creates a user with checklist permissions, filters sidebar links, and enforces route access', function (): void {
    $haithemAdmin = User::factory()->admin()->create([
        'name' => 'هيثم',
        'email' => 'admin@fleet.local',
    ]);

    $this->actingAs($haithemAdmin)
        ->post(route('users.store'), [
            'name' => 'أحمد المتابع',
            'password' => 'secret123',
            'job_title' => 'مشرف ورشة',
            'is_active' => '1',
            'allowed_pages' => ['equipment_breakdowns', 'financial_support'],
        ])
        ->assertRedirect(route('users.index'));

    $ahmad = User::query()->where('name', 'أحمد المتابع')->firstOrFail();

    expect($ahmad->role)->toBe(UserRole::ExecutiveViewer)
        ->and($ahmad->allowed_pages)->toBe(['equipment_breakdowns', 'financial_support']);

    // Visiting '/' redirects to first permitted page since 'dashboard' is unchecked
    $this->actingAs($ahmad)
        ->get(route('dashboard'))
        ->assertRedirect(route('equipment-breakdowns.index'));

    // Sidebar only renders permitted modules
    $this->actingAs($ahmad)
        ->get(route('equipment-breakdowns.index'))
        ->assertOk()
        ->assertSee('معدات متعطلة بالورش')
        ->assertSee('الدعم المالي')
        ->assertDontSee('الأوراق النظامية')
        ->assertDontSee('إدارة المستخدمين');

    $this->actingAs($ahmad)
        ->get(route('financial-support.index'))
        ->assertOk();

    // Unchecked pages return 403 Forbidden
    $this->actingAs($ahmad)
        ->get(route('regulatory-documents.index'))
        ->assertForbidden();

    // Admin updates checklist permissions to allow dashboard & regulatory documents
    $this->actingAs($haithemAdmin)
        ->patch(route('users.permissions.update', $ahmad), [
            'allowed_pages' => ['dashboard', 'regulatory_documents'],
        ])
        ->assertRedirect(route('users.index'));

    $ahmad->refresh();
    expect($ahmad->allowed_pages)->toBe(['dashboard', 'regulatory_documents']);

    $this->actingAs($ahmad)
        ->get(route('dashboard'))
        ->assertOk();

    $this->actingAs($ahmad)
        ->get(route('regulatory-documents.index'))
        ->assertOk();

    $this->actingAs($ahmad)
        ->get(route('equipment-breakdowns.index'))
        ->assertForbidden();

    // User can sign in directly by name without ever needing an email field
    auth()->logout();
    $this->post(route('login.store'), [
        'email' => 'أحمد المتابع',
        'password' => 'secret123',
    ])->assertRedirect(route('dashboard'));
});

it('keeps haithem admin protected from demotion, deactivation, or deletion', function (): void {
    $haithemAdmin = User::factory()->admin()->create([
        'name' => 'هيثم',
        'email' => 'admin@fleet.local',
        'is_active' => true,
    ]);

    $this->actingAs($haithemAdmin)
        ->put(route('users.update', $haithemAdmin), [
            'name' => 'هيثم',
            'email' => 'admin@fleet.local',
            'role' => UserRole::ExecutiveViewer->value,
            'is_active' => '0',
            'allowed_pages' => ['equipment_breakdowns'],
        ])
        ->assertRedirect(route('users.index'));

    $haithemAdmin->refresh();

    expect($haithemAdmin->role)->toBe(UserRole::Admin)
        ->and($haithemAdmin->is_active)->toBeTrue()
        ->and($haithemAdmin->allowed_pages)->toBeNull();

    foreach (SystemPages::keys() as $pageKey) {
        expect($haithemAdmin->canAccessPage($pageKey))->toBeTrue();
    }

    $this->actingAs($haithemAdmin)
        ->delete(route('users.destroy', $haithemAdmin))
        ->assertRedirect(route('users.index'));

    expect(User::query()->whereKey($haithemAdmin->id)->exists())->toBeTrue();
});
