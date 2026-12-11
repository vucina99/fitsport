<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Publishing\PublishGuard;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy for news posts and their cover images. Active administrators and
 * editors may manage them; reception may not. Publishing additionally passes
 * PublishGuard.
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
