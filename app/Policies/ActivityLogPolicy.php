<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

/**
 * The audit log is read-only and visible to administrators only.
 */
class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageSettings();
    }

    public function view(User $user, ActivityLog $log): bool
    {
        return $user->canManageSettings();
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
