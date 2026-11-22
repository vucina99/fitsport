<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Complaints and contact messages. Created only through the public forms
 * (services), never from the admin. Every CMS role may read them and work
 * the workflow; permanent deletion (e.g. GDPR erasure) is for administrators only.
 */
class InboxPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canUseInbox();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->canUseInbox();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return $user->canUseInbox();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->canAccessAdmin() && $user->isAdmin();
    }
}
