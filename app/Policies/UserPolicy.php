<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin accounts. Admins cannot delete or deactivate themselves, so the
 * panel can never lock out its last operator by accident.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->canAccessAdmin();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->canAccessAdmin();
    }

    public function deactivate(User $user, User $model): bool
    {
        return $user->canAccessAdmin() && ! $user->is($model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->canAccessAdmin() && ! $user->is($model);
    }
}
