<?php

namespace Tests\Feature\Domain;

use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\NewsPost;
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
        // Role is a backed enum of CMS roles only; there is no member/public role.
        $this->expectException(\ValueError::class);

        User::factory()->make()->forceFill(['role' => 'member']);
    }

    public function test_role_and_active_flag_are_not_mass_assignable(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-password', 'role' => 'admin', 'is_active' => false]);

        $this->assertNull($user->getAttributes()['role'] ?? null);
        $this->assertNull($user->getAttributes()['is_active'] ?? null);
    }

    public function test_content_policy_covers_news_and_media(): void
    {
        $admin = User::factory()->create();
        $editor = User::factory()->editor()->create();
        $inactive = User::factory()->inactive()->create();
        $reception = User::factory()->reception()->create();

        foreach ([NewsPost::factory()->create(), Media::factory()->create()] as $model) {
            foreach (['view', 'update', 'delete'] as $ability) {
                $this->assertTrue(Gate::forUser($admin)->allows($ability, $model), $ability);
                $this->assertTrue(Gate::forUser($editor)->allows($ability, $model), $ability);
                $this->assertFalse(Gate::forUser($inactive)->allows($ability, $model), $ability);
                $this->assertFalse(Gate::forUser($reception)->allows($ability, $model), $ability);
            }
        }

        foreach ([NewsPost::class, Media::class] as $class) {
            $this->assertTrue(Gate::forUser($admin)->allows('create', $class));
            $this->assertTrue(Gate::forUser($editor)->allows('viewAny', $class));
            $this->assertFalse(Gate::forUser($inactive)->allows('viewAny', $class));
            $this->assertFalse(Gate::forUser($reception)->allows('create', $class));
        }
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

    public function test_reception_works_the_inbox_but_cannot_delete(): void
    {
        $reception = User::factory()->reception()->create();
        $complaint = Complaint::factory()->create();

        $this->assertTrue(Gate::forUser($reception)->allows('viewAny', Complaint::class));
        $this->assertTrue(Gate::forUser($reception)->allows('update', $complaint));
        $this->assertFalse(Gate::forUser($reception)->allows('delete', $complaint));
        $this->assertFalse(Gate::forUser(User::factory()->editor()->create())->allows('delete', ContactMessage::factory()->create()));
    }

    public function test_admin_cannot_delete_or_deactivate_self(): void
    {
        $admin = User::factory()->create();
        $other = User::factory()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $admin));
        $this->assertFalse(Gate::forUser($admin)->allows('deactivate', $admin));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $other));
    }
}
