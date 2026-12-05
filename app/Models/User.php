<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Support\SystemPages;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'role',
    'job_title',
    'is_active',
    'allowed_pages',
    'page_permissions',
    'password',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'allowed_pages' => 'array',
            'page_permissions' => 'array',
        ];
    }

    public function isProtectedAdmin(): bool
    {
        return $this->isAdmin()
            && strtolower((string) $this->email) === 'admin@fleet.local';
    }

    public function canAccessPage(string $pageKey): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin() || ! array_key_exists('allowed_pages', $this->getAttributes())) {
            return true;
        }

        $allowedPages = $this->allowed_pages;
        if ($allowedPages === null) {
            return true;
        }

        return in_array($pageKey, $allowedPages, true);
    }

    /**
     * @return list<string>
     */
    public function allowedPageKeys(): array
    {
        if ($this->isAdmin() || ! array_key_exists('allowed_pages', $this->getAttributes()) || $this->allowed_pages === null) {
            return SystemPages::keys();
        }

        return array_values(array_intersect(SystemPages::keys(), $this->allowed_pages));
    }

    /**
     * Fine-grained permission values granted for a single page.
     * Returns null when the page was never customized, which means "everything granted".
     *
     * @return list<string>|null
     */
    public function pagePermissionValues(string $pageKey): ?array
    {
        // Strict mode (Model::shouldBeStrict) throws when reading an attribute that was
        // never loaded onto the instance (e.g. a freshly created/factory user), so only
        // read it when it is actually present on the model.
        if (! array_key_exists('page_permissions', $this->getAttributes())) {
            return null;
        }

        $permissions = $this->page_permissions;

        if (! is_array($permissions) || ! array_key_exists($pageKey, $permissions) || ! is_array($permissions[$pageKey])) {
            return null;
        }

        return array_values($permissions[$pageKey]);
    }

    /**
     * Can this user see a specific summary card ("المربعة") of a page?
     */
    public function canViewPageCard(string $pageKey, int $cardIndex): bool
    {
        if (! $this->is_active || ! $this->canAccessPage($pageKey)) {
            return false;
        }

        $values = $this->pagePermissionValues($pageKey);
        if ($values === null) {
            return true;
        }

        return in_array('card_'.($cardIndex + 1), $values, true);
    }

    /**
     * Can this user use a specific page action (import / delete / add / export)?
     *
     * @param  'import'|'delete'|'add'|'export'  $action
     */
    public function canUsePageAction(string $pageKey, string $action): bool
    {
        if (! $this->is_active || ! $this->canAccessPage($pageKey)) {
            return false;
        }

        $values = $this->pagePermissionValues($pageKey);
        if ($values === null) {
            return true;
        }

        return in_array($action, $values, true);
    }

    /**
     * Zero-based indexes of the cards this user may see on a page (used to hide the rest).
     *
     * @return list<int>
     */
    public function visiblePageCardIndexes(string $pageKey): array
    {
        $cards = SystemPages::cards()[$pageKey] ?? [];
        $visible = [];

        foreach ($cards as $index => $label) {
            if ($this->canViewPageCard($pageKey, $index)) {
                $visible[] = $index;
            }
        }

        return $visible;
    }

    public function defaultLandingRouteName(): ?string
    {
        if ($this->canAccessPage('dashboard')) {
            return 'dashboard';
        }

        foreach (SystemPages::all() as $key => $page) {
            if ($this->canAccessPage($key)) {
                return $page['route'];
            }
        }

        return null;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canManageDeviations(): bool
    {
        return $this->is_active && $this->role->canManageDeviations();
    }

    public function canDeleteDeviations(): bool
    {
        return $this->is_active && $this->role->canDeleteDeviations();
    }

    public function canViewAuditLogs(): bool
    {
        return $this->is_active && $this->role->canViewAuditLogs();
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
