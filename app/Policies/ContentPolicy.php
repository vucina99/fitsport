<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Publishing\PublishGuard;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared policy for CMS content models (locations, prices, trainings, pages,
 * news, FAQ, partners, media, settings, redirects). Only active admins may
 * manage content; publishing additionally passes PublishGuard.
 */
class ContentPolicy
{
    public function __construct(private readonly PublishGuard $guard) {}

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
        return $user->canAccessAdmin();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->canAccessAdmin();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->canAccessAdmin();
    }

    public function publish(User $user, Model $model): Response
    {
        if (! $user->canAccessAdmin()) {
            return Response::deny();
        }

        $decision = $this->guard->check($model);

        return $decision->allowed ? Response::allow() : Response::deny($decision->reason);
    }
}
