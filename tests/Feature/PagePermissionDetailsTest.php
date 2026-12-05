<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\SystemPages;

it('grants everything on a page when it was never customized', function (): void {
    $user = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
    ]);

    expect($user->canViewPageCard('equipment_breakdowns', 0))->toBeTrue()
        ->and($user->canViewPageCard('equipment_breakdowns', 3))->toBeTrue()
        ->and($user->canUsePageAction('equipment_breakdowns', 'delete'))->toBeTrue()
        ->and($user->visiblePageCardIndexes('equipment_breakdowns'))->toBe([0, 1, 2, 3]);
});

it('only grants the exact card and action values stored for a page', function (): void {
    $user = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
        'page_permissions' => [
            'equipment_breakdowns' => ['card_1', 'export'],
        ],
    ]);

    expect($user->canViewPageCard('equipment_breakdowns', 0))->toBeTrue()
        ->and($user->canViewPageCard('equipment_breakdowns', 1))->toBeFalse()
        ->and($user->canUsePageAction('equipment_breakdowns', 'export'))->toBeTrue()
        ->and($user->canUsePageAction('equipment_breakdowns', 'delete'))->toBeFalse()
        ->and($user->canUsePageAction('equipment_breakdowns', 'import'))->toBeFalse()
        ->and($user->canUsePageAction('equipment_breakdowns', 'add'))->toBeFalse()
        ->and($user->visiblePageCardIndexes('equipment_breakdowns'))->toBe([0]);
});

it('hides every card and action when a page was customized to an empty list', function (): void {
    $user = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
        'page_permissions' => [
            'equipment_breakdowns' => [],
        ],
    ]);

    expect($user->canViewPageCard('equipment_breakdowns', 0))->toBeFalse()
        ->and($user->canUsePageAction('equipment_breakdowns', 'export'))->toBeFalse()
        ->and($user->visiblePageCardIndexes('equipment_breakdowns'))->toBe([]);
});

it('denies card and action access on pages the user cannot open at all', function (): void {
    $user = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['drivers'],
        'page_permissions' => [
            'equipment_breakdowns' => ['card_1', 'export'],
        ],
    ]);

    expect($user->canAccessPage('equipment_breakdowns'))->toBeFalse()
        ->and($user->canViewPageCard('equipment_breakdowns', 0))->toBeFalse()
        ->and($user->canUsePageAction('equipment_breakdowns', 'export'))->toBeFalse();
});

it('sanitizes incoming page permissions down to known pages and values', function (): void {
    $clean = SystemPages::sanitizePermissions([
        'equipment_breakdowns' => ['card_1', 'export', 'not-a-permission', 'card_99'],
        'unknown_page' => ['card_1'],
        'drivers' => ['__none__'],
    ]);

    expect($clean)->toBe([
        'equipment_breakdowns' => ['card_1', 'export'],
        'drivers' => [],
    ])
        ->and(SystemPages::sanitizePermissions(null))->toBe([])
        ->and(SystemPages::permissionValues('equipment_breakdowns'))
        ->toBe(['card_1', 'card_2', 'card_3', 'card_4', 'import', 'delete', 'add', 'export']);
});

it('keeps fully granted pages at the default so cards added later are granted automatically', function (): void {
    $clean = SystemPages::sanitizePermissions([
        'equipment_breakdowns' => array_merge(['__none__'], SystemPages::permissionValues('equipment_breakdowns')),
        'drivers' => ['__none__'],
    ]);

    expect($clean)->toBe(['drivers' => []]);
});

it('persists sanitized page permissions through the per-user permissions form', function (): void {
    $admin = User::factory()->admin()->create();
    $viewer = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
    ]);

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->patch(route('users.permissions.update', $viewer), [
            'allowed_pages' => ['equipment_breakdowns'],
            'page_permissions' => [
                'equipment_breakdowns' => ['__none__', 'card_1', 'export', 'bogus'],
                'drivers' => ['__none__'],
            ],
        ])
        ->assertRedirect(route('users.index'));

    $viewer->refresh();

    expect($viewer->page_permissions)->toBe([
        'equipment_breakdowns' => ['card_1', 'export'],
        'drivers' => [],
    ]);
});

it('stores null permissions when every page detail was left at the default', function (): void {
    $admin = User::factory()->admin()->create();
    $viewer = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
    ]);

    $this->actingAs($admin)
        ->patch(route('users.permissions.update', $viewer), [
            'allowed_pages' => ['equipment_breakdowns'],
        ])
        ->assertRedirect(route('users.index'));

    expect($viewer->refresh()->page_permissions)->toBeNull();
});

it('stores null permissions when every page was granted all of its values', function (): void {
    $admin = User::factory()->admin()->create();
    $viewer = User::factory()->fleetSupervisor()->create([
        'allowed_pages' => ['equipment_breakdowns'],
    ]);

    $payload = [];
    foreach (SystemPages::keys() as $pageKey) {
        $payload[$pageKey] = array_merge(['__none__'], SystemPages::permissionValues($pageKey));
    }

    $this->actingAs($admin)
        ->patch(route('users.permissions.update', $viewer), [
            'allowed_pages' => ['equipment_breakdowns'],
            'page_permissions' => $payload,
        ])
        ->assertRedirect(route('users.index'));

    expect($viewer->refresh()->page_permissions)->toBeNull();
});

it('renders the per-page card and action checkboxes on the user management screen', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('تفصيل الصلاحيات داخل الصفحة')
        ->assertSee('استيراد البيانات')
        ->assertSee('حذف البيانات')
        ->assertSee('إضافة سجل')
        ->assertSee('تصدير Excel')
        ->assertSee('العرض التفصيلي')
        ->assertSee('name="page_permissions[equipment_breakdowns][]"', false);
});

it('registers card labels for every page that renders a card strip and none for the rest', function (): void {
    $pages = SystemPages::all();
    $cards = SystemPages::cards();

    expect(array_keys($cards))->toBe(array_keys($pages));

    $withoutCards = [
        'ownership_transfers',
        'breakdown_driver_stoppages',
        'unassigned_drivers',
        'car_breakdowns',
        'idle_project_equipment',
        'registration_amendments',
    ];

    foreach ($withoutCards as $pageKey) {
        expect($cards[$pageKey])->toBe([])
            ->and(SystemPages::permissionValues($pageKey))->toBe(array_keys(SystemPages::actions()));
    }

    foreach (array_diff(array_keys($pages), $withoutCards) as $pageKey) {
        expect($cards[$pageKey])->not->toBe([]);
    }
});
