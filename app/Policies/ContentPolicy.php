<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Publishing\PublishGuard;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared policy for CMS content models (locations, prices, trainings, pages,
 * news, FAQ, partners, media). Active administrators and editors may manage
 * content; reception may not. Publishing additionally passes PublishGuard.
 * Settings and redirects use SiteSettingsPolicy (administrators only).
 */
class ContentPolicy
{
    public function __construct(private readonly PublishGuard $guard) {}

    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->canManageContent();
    }

    public function create(User $user): bool
    {
        return $user->canManageContent();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->canManageContent();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->canManageContent();
    }

    public function publish(User $user, Model $model): Response
    {
        if (! $user->canManageContent()) {
            return Response::deny();
        }

        $decision = $this->guard->check($model);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
