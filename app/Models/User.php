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
