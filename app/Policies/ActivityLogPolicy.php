<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

/**
 * The audit log is read-only from the admin panel.
 */
class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function view(User $user, ActivityLog $log): bool
    {
        return $user->canAccessAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ActivityLog $log): bool
    {
        return false;
    }

    public function delete(User $user, ActivityLog $log): bool
    {
        return false;
    }
}
