<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * CMS accounts: administrators only. Two safety rules keep the panel from
 * locking itself out:
 *  - the last active administrator can never be demoted, deactivated or deleted;
 *  - nobody can demote, deactivate or delete their own account.
 * UserAccountService re-checks the last-admin rule inside a locked transaction.
 */
class UserPolicy
{
    public const LAST_ADMIN_MESSAGE = 'Ovo je poslednji aktivni administrator. Prvo dodelite ulogu administratora drugom aktivnom nalogu.';

    public const SELF_MESSAGE = 'Ne možete menjati ulogu, deaktivirati ili obrisati sopstveni nalog.';

    public const USED_ACCOUNT_MESSAGE = 'Nalog koji je već korišćen za prijavu ne može se obrisati. Deaktivirajte ga.';

    public function viewAny(User $user): bool
    {
        return $user->canManageUsers();
    }

    public function view(User $user, User $model): bool
    {
        return $user->canManageUsers();
    }

    public function create(User $user): bool
    {
        return $user->canManageUsers();
    }

    public function update(User $user, User $model): bool
    {
        return $user->canManageUsers();
    }

    /** Changing the role of an account (a demotion when the account is an admin). */
    public function changeRole(User $user, User $model): Response
    {
        return $this->guardSensitiveChange($user, $model);
    }

    public function deactivate(User $user, User $model): Response
    {
        return $this->guardSensitiveChange($user, $model);
    }

    public function activate(User $user, User $model): bool
    {
        return $user->canManageUsers();
    }

    public function delete(User $user, User $model): Response
    {
        $decision = $this->guardSensitiveChange($user, $model);

        if ($decision->denied()) {
            return $decision;
        }

        return $model->last_login_at === null ? Response::allow() : Response::deny(self::USED_ACCOUNT_MESSAGE);
    }

    private function guardSensitiveChange(User $user, User $model): Response
    {
        if (! $user->canManageUsers()) {
            return Response::deny();
        }

        if (self::isLastActiveAdmin($model)) {
            return Response::deny(self::LAST_ADMIN_MESSAGE);
        }

        if ($user->is($model)) {
            return Response::deny(self::SELF_MESSAGE);
        }

        return Response::allow();
    }

    public static function isLastActiveAdmin(User $model): bool
    {
        return $model->canManageUsers()
            && User::query()->activeAdmins()->whereKeyNot($model->getKey())->doesntExist();
    }
}
