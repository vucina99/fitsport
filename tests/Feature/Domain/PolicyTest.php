<?php

namespace Tests\Feature\Domain;

use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_admin_gate_requires_active_admin(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->create())->allows('access-admin'));
        $this->assertFalse(Gate::forUser(User::factory()->inactive()->create())->allows('access-admin'));
    }

    public function test_unknown_roles_cannot_be_assigned(): void
    {
        // Role is a backed enum with a single case; there is no member/public role.
        $this->expectException(\ValueError::class);

        User::factory()->make()->forceFill(['role' => 'member']);
    }

    public function test_role_and_active_flag_are_not_mass_assignable(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-password', 'role' => 'admin', 'is_active' => false]);

        $this->assertNull($user->getAttributes()['role'] ?? null);
        $this->assertNull($user->getAttributes()['is_active'] ?? null);
    }

    public function test_content_policy(): void
    {
        $admin = User::factory()->create();
        $inactive = User::factory()->inactive()->create();
        $location = Location::factory()->create();

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $location));
            $this->assertFalse(Gate::forUser($inactive)->allows($ability, $location));
        }

        $this->assertTrue(Gate::forUser($admin)->allows('create', Location::class));
        $this->assertFalse(Gate::forUser($inactive)->allows('viewAny', Location::class));
    }

    public function test_inbox_items_cannot_be_created_from_admin(): void
    {
        $admin = User::factory()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('create', Complaint::class));
        $this->assertFalse(Gate::forUser($admin)->allows('create', ContactMessage::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', Complaint::factory()->create()));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', ContactMessage::factory()->create()));
        $this->assertFalse(Gate::forUser(User::factory()->inactive()->create())->allows('viewAny', Complaint::class));
    }

    public function test_admin_cannot_delete_or_deactivate_self(): void
    {
        $admin = User::factory()->create();
        $other = User::factory()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $admin));
        $this->assertFalse(Gate::forUser($admin)->allows('deactivate', $admin));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $other));
    }

    public function test_activity_log_is_read_only(): void
    {
        $admin = User::factory()->create();
        $log = ActivityLog::query()->create(['action' => 'test']);

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', ActivityLog::class));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $log));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $log));
    }
}
