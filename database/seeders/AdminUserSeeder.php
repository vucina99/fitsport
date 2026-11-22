<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD. Skips with a
 * warning when either is missing or the password is too short. Never
 * hardcodes credentials and never resets the password of an existing user.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('fitsport.admin_seed');
        $email = is_string($config['email'] ?? null) ? trim($config['email']) : '';
        $password = is_string($config['password'] ?? null) ? $config['password'] : '';

        if ($email === '' || $password === '') {
            $this->warn('AdminUserSeeder skipped: set ADMIN_EMAIL and ADMIN_PASSWORD in .env to create the first admin.');

            return;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->warn('AdminUserSeeder skipped: ADMIN_EMAIL is not a valid e-mail address.');

            return;
        }

        if (mb_strlen($password) < (int) ($config['min_password_length'] ?? 12)) {
            $this->warn('AdminUserSeeder skipped: ADMIN_PASSWORD must be at least '.($config['min_password_length'] ?? 12).' characters.');

            return;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
            $this->info("Admin {$email} already exists; role and active flag ensured, password unchanged.");

            return;
        }

        $user = new User(['name' => $config['name'] ?: 'Administrator', 'email' => $email, 'password' => Hash::make($password)]);
        $user->forceFill(['role' => UserRole::Admin, 'is_active' => true, 'email_verified_at' => now()])->save();

        $this->info("Admin {$email} created.");
    }

    private function warn(string $message): void
    {
        $this->command?->warn($message);
    }

    private function info(string $message): void
    {
        $this->command?->info($message);
    }
}
