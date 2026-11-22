<?php

namespace Tests\Feature\Domain;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_skips_without_credentials(): void
    {
        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_skips_with_short_password_or_invalid_email(): void
    {
        config(['fitsport.admin_seed.email' => 'admin@example.com', 'fitsport.admin_seed.password' => 'short']);
        $this->seed(AdminUserSeeder::class);

        config(['fitsport.admin_seed.email' => 'not-an-email', 'fitsport.admin_seed.password' => 'a-long-enough-password']);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_creates_active_admin_from_config(): void
    {
        config(['fitsport.admin_seed.email' => 'admin@example.com', 'fitsport.admin_seed.password' => 'a-long-enough-password', 'fitsport.admin_seed.name' => 'Uprava']);

        $this->seed(AdminUserSeeder::class);

        $user = User::query()->sole();
        $this->assertSame('admin@example.com', $user->email);
        $this->assertSame('Uprava', $user->name);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('a-long-enough-password', $user->password));
        $this->assertTrue($user->canAccessAdmin());
    }

    public function test_rerun_does_not_reset_existing_password(): void
    {
        $existing = User::factory()->inactive()->create(['email' => 'admin@example.com', 'password' => Hash::make('original-password-123')]);
        config(['fitsport.admin_seed.email' => 'admin@example.com', 'fitsport.admin_seed.password' => 'a-different-password']);

        $this->seed(AdminUserSeeder::class);

        $existing->refresh();
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('original-password-123', $existing->password));
        $this->assertTrue($existing->is_active);
    }

    public function test_seeders_and_factories_contain_no_hardcoded_passwords(): void
    {
        foreach (array_merge(File::allFiles(database_path('seeders')), File::allFiles(database_path('factories'))) as $file) {
            $this->assertDoesNotMatchRegularExpression("/Hash::make\\('[^']+'\\)/", $file->getContents(), $file->getFilename());
            $this->assertDoesNotMatchRegularExpression("/'password'\\s*=>\\s*'[^']+'/", $file->getContents(), $file->getFilename());
        }
    }
}
