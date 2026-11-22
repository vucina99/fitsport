<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * CMS user (administrator, editor or reception). There is no public
 * registration; accounts are created by AdminUserSeeder (from env) or by an
 * administrator. `role` and `is_active` are intentionally not mass assignable.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * The role, or null when the stored value is unknown. Reads the raw
     * attribute: an unknown role in the database must deny access, not crash.
     */
    public function currentRole(): ?UserRole
    {
        return UserRole::tryFrom((string) ($this->getAttributes()['role'] ?? ''));
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $current = $this->currentRole();

        if ($current === null) {
            return false;
        }

        foreach ($roles as $role) {
            if ($current === ($role instanceof UserRole ? $role : UserRole::tryFrom($role))) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    /**
     * Any known role may enter the CMS while the account is active. What
     * the user may do inside is decided by the helpers below and the policies.
     */
    public function canAccessAdmin(): bool
    {
        return $this->currentRole() !== null && (bool) $this->is_active;
    }

    public function canManageContent(): bool
    {
        return $this->canAccessAdmin() && (bool) $this->currentRole()?->canManageContent();
    }

    public function canUseInbox(): bool
    {
        return $this->canAccessAdmin() && (bool) $this->currentRole()?->canUseInbox();
    }

    public function canManageUsers(): bool
    {
        return $this->canAccessAdmin() && (bool) $this->currentRole()?->canManageUsers();
    }

    /** Site settings, redirects and the activity log. */
    public function canManageSettings(): bool
    {
        return $this->canAccessAdmin() && (bool) $this->currentRole()?->canManageSettings();
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeActiveAdmins(Builder $query): void
    {
        $query->where('role', UserRole::Admin->value)->where('is_active', true);
    }

    /**
     * Active accounts that may be assigned inbox work.
     *
     * @param  Builder<User>  $query
     */
    public function scopeInboxStaff(Builder $query): void
    {
        $query->where('is_active', true)->whereIn('role', UserRole::inboxValues());
    }
}
