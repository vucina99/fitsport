<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Complaints and contact messages. Created only through the public forms
 * (services), never from the admin. Admins may read, update workflow fields
 * and delete (e.g. GDPR erasure requests).
 */
class InboxPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->canAccessAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return $user->canAccessAdmin();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->canAccessAdmin();
    }
}
