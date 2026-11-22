<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Site-wide configuration (settings, redirects): administrators only. These
 * records affect every page, canonical URLs and the contact details shown
 * publicly, so editors and reception cannot change them.
 */
class SiteSettingsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canManageSettings();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->canManageSettings();
    }

    public function create(User $user): bool
    {
        return $user->canManageSettings();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->canManageSettings();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->canManageSettings();
    }
}
