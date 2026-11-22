<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Writes to CMS accounts. Authorization (who may do what) lives in UserPolicy;
 * this service keeps the data rules: role and is_active are never mass
 * assigned, the last active administrator survives every change (checked
 * again under a row lock so two concurrent demotions cannot both succeed),
 * and every change is logged without passwords or e-mail addresses.
 */
class UserAccountService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password: string}  $data
     */
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->forceFill(['role' => UserRole::from($data['role']), 'is_active' => $data['is_active']])->save();

            $this->activity->log('user.created', $user, 'Novi nalog: '.$user->name, [
                'role' => $data['role'],
                'active' => $data['is_active'],
            ], $actor);

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password?: string|null}  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            $role = UserRole::from($data['role']);
            $active = $data['is_active'];
            $previousRole = $user->currentRole();
            $wasActive = (bool) $user->is_active;

            $this->ensureAnotherAdminRemains($user, $role === UserRole::Admin && $active, $role !== $previousRole ? 'role' : 'is_active');

            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->forceFill(['role' => $role, 'is_active' => $active]);

            $passwordChanged = filled($data['password'] ?? null);
            if ($passwordChanged) {
                $user->password = (string) $data['password'];
                $user->setRememberToken(Str::random(60));
            }

            $changed = array_values(array_diff(array_keys($user->getDirty()), ['password', 'remember_token', 'updated_at']));
            $user->save();

            if ($wasActive && ! $active) {
                $this->endSessions($user);
            }

            $this->activity->log('user.updated', $user, 'Izmenjen nalog: '.$user->name, array_filter([
                'changed' => $changed,
                'role_from' => $role !== $previousRole ? $previousRole?->value : null,
                'role_to' => $role !== $previousRole ? $role->value : null,
                'active' => $wasActive !== $active ? $active : null,
                'password_changed' => $passwordChanged ?: null,
            ], fn ($value) => $value !== null && $value !== []), $actor);

            return $user;
        });
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        DB::transaction(function () use ($user, $active, $actor): void {
            if (! $active) {
                $this->ensureAnotherAdminRemains($user, false, 'is_active');
            }

            $user->forceFill(['is_active' => $active]);
            if (! $active) {
                // A "remember me" cookie must not outlive the deactivation.
                $user->setRememberToken(Str::random(60));
            }
            $user->save();

            if (! $active) {
                $this->endSessions($user);
            }

            $this->activity->log($active ? 'user.activated' : 'user.deactivated', $user, ($active ? 'Aktiviran nalog: ' : 'Deaktiviran nalog: ').$user->name, [], $actor);
        });
    }

    /**
     * Only accounts that never signed in are deleted (UserPolicy::delete);
     * used accounts are deactivated so the audit trail keeps its author.
     */
    public function delete(User $user, User $actor): void
    {
        DB::transaction(function () use ($user, $actor): void {
            $this->ensureAnotherAdminRemains($user, false, 'account');

            $this->activity->log('user.deleted', $user, 'Obrisan nalog: '.$user->name, ['role' => $user->currentRole()?->value], $actor);
            $user->delete();
        });
    }

    /**
     * "Moj nalog": a signed-in user changes their own name and, optionally, password.
     * Other sessions of the same account are ended when the password changes.
     */
    public function updateOwnAccount(User $user, string $name, ?string $password, ?string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $name, $password, $currentSessionId): void {
            $user->fill(['name' => $name]);

            $passwordChanged = filled($password);
            if ($passwordChanged) {
                $user->password = (string) $password;
                $user->setRememberToken(Str::random(60));
            }

            $changed = array_values(array_diff(array_keys($user->getDirty()), ['password', 'remember_token', 'updated_at']));
            $user->save();

            if ($passwordChanged) {
                $this->endSessions($user, $currentSessionId);
            }

            $this->activity->log('account.updated', $user, 'Izmena sopstvenog naloga', array_filter([
                'changed' => $changed,
                'password_changed' => $passwordChanged ?: null,
            ], fn ($value) => $value !== null && $value !== []), $user);
        });
    }

    /**
     * Throws when $user is an active administrator, would stop being one and
     * no other active administrator exists. Locks every active admin row so
     * two administrators cannot demote each other at the same moment.
     */
    private function ensureAnotherAdminRemains(User $user, bool $staysActiveAdmin, string $field): void
    {
        if ($staysActiveAdmin || ! $user->canManageUsers()) {
            return;
        }

        $activeAdminIds = User::query()->activeAdmins()->lockForUpdate()->pluck('id');

        if ($activeAdminIds->reject(fn ($id) => (int) $id === (int) $user->getKey())->isEmpty()) {
            throw ValidationException::withMessages([$field => UserPolicy::LAST_ADMIN_MESSAGE]);
        }
    }

    /**
     * EnsureUserIsAdmin already logs an inactive account out on its next
     * request; with database sessions the stored sessions are removed too.
     */
    private function endSessions(User $user, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $deleted = DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->when($exceptSessionId !== null, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();

        if ($deleted > 0) {
            Log::info('CMS sessions ended for account.', ['user_id' => $user->getKey(), 'sessions' => $deleted]);
        }
    }
}
