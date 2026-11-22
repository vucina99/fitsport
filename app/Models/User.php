<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Admin panel user. There is no public registration; accounts are created
 * by AdminUserSeeder (from env) or by another admin. `role` and `is_active`
 * are intentionally not mass assignable.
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

    public function isAdmin(): bool
    {
        // Read the raw value: an unknown role stored in the database must deny access, not crash.
        return UserRole::tryFrom((string) ($this->getAttributes()['role'] ?? '')) === UserRole::Admin;
    }

    /**
     * Only active admins may use the admin panel.
     */
    public function canAccessAdmin(): bool
    {
        return $this->isAdmin() && (bool) $this->is_active;
    }
}
