<?php

declare(strict_types=1);

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Models\AuditLog;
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

    $this->actingAs($supervisor)
        ->post(route('users.store'), [
            'name' => 'مخترق',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
        ->assertForbidden();
});

it('creates, edits, toggles, deletes users securely with password confirmation and audit logs', function (): void {
    $haithemAdmin = User::factory()->admin()->create([
        'name' => 'هيثم',
        'email' => 'admin@fleet.local',
    ]);

    // Mismatched password confirmation is rejected cleanly
    $this->actingAs($haithemAdmin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'name' => 'أحمد المتابع',
            'password' => 'secret123',
            'password_confirmation' => 'wrong123',
            'allowed_pages' => ['equipment_breakdowns'],
        ])
        ->assertSessionHasErrors('password');

    // Creating user with valid confirmation succeeds and records AuditLog
    $this->actingAs($haithemAdmin)
        ->post(route('users.store'), [
            'name' => 'أحمد المتابع',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'job_title' => 'مشرف ورشة',
            'is_active' => '1',
            'allowed_pages' => ['equipment_breakdowns', 'financial_support'],
        ])
        ->assertRedirect(route('users.index'));

    $ahmad = User::query()->where('name', 'أحمد المتابع')->firstOrFail();

    expect($ahmad->role)->toBe(UserRole::ExecutiveViewer)
        ->and($ahmad->allowed_pages)->toBe(['equipment_breakdowns', 'financial_support'])
        ->and(AuditLog::query()->where('auditable_type', User::class)->where('auditable_id', $ahmad->id)->where('event', AuditEvent::Created->value)->exists())->toBeTrue();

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

    // Unchecked pages return 403 Forbidden
    $this->actingAs($ahmad)
        ->get(route('regulatory-documents.index'))
        ->assertForbidden();

    // Admin updates checklist permissions via inline form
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

    // Admin toggles active state off -> immediately blocks access
    $this->actingAs($haithemAdmin)
        ->patch(route('users.toggle-active', $ahmad))
        ->assertRedirect(route('users.index'));

    expect($ahmad->fresh()->is_active)->toBeFalse();

    // Toggle back on and sign in cleanly by name without email
    $this->actingAs($haithemAdmin)
        ->patch(route('users.toggle-active', $ahmad))
        ->assertRedirect(route('users.index'));

    auth()->logout();
    $this->post(route('login.store'), [
        'email' => 'أحمد المتابع',
        'password' => 'secret123',
    ])->assertRedirect(route('dashboard'));

    // Deleting user permanently removes them cleanly so same username can be reused later
    $this->actingAs($haithemAdmin)
        ->delete(route('users.destroy', $ahmad))
        ->assertRedirect(route('users.index'));

    expect(User::withTrashed()->whereKey($ahmad->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('auditable_type', User::class)->where('auditable_id', $ahmad->id)->where('event', AuditEvent::Deleted->value)->exists())->toBeTrue();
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
        ->patch(route('users.toggle-active', $haithemAdmin))
        ->assertRedirect(route('users.index'));

    expect($haithemAdmin->fresh()->is_active)->toBeTrue();

    $this->actingAs($haithemAdmin)
        ->delete(route('users.destroy', $haithemAdmin))
        ->assertRedirect(route('users.index'));

    expect(User::query()->whereKey($haithemAdmin->id)->exists())->toBeTrue();
});
