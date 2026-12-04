<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_active && $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->is_active && $actor->isAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->is_active || ! $actor->isAdmin()) {
            return false;
        }

        if ($target->isProtectedAdmin()) {
            return $actor->id === $target->id;
        }

        return true;
    }

    public function updatePermissions(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->isAdmin() && ! $target->isProtectedAdmin() && $actor->id !== $target->id;
    }

    public function toggleActive(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->isAdmin() && ! $target->isProtectedAdmin() && $actor->id !== $target->id;
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->isAdmin() && ! $target->isProtectedAdmin() && $actor->id !== $target->id;
    }
}
