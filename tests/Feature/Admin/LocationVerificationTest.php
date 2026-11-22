<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\OpeningHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function completeLocation(array $attributes = []): Location
    {
        $location = Location::factory()->create(array_merge(['phone' => '+381 13 000 000', 'city' => 'Pančevo'], $attributes));
        OpeningHour::factory()->create(['location_id' => $location->id, 'day_of_week' => 1]);

        return $location;
    }

    public function test_guests_and_inactive_admins_cannot_verify(): void
    {
        $location = $this->completeLocation();

        $this->post("/admin/locations/{$location->slug}/verify", ['confirmed' => true, 'note' => 'Potvrdio vlasnik 21.11.'])
            ->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())
            ->post("/admin/locations/{$location->slug}/verify", ['confirmed' => true, 'note' => 'Potvrdio vlasnik 21.11.'])
            ->assertRedirect('/admin/login');

        $this->assertFalse($location->refresh()->is_verified);
    }

    public function test_verification_requires_confirmation_checkbox_and_note(): void
    {
        $location = $this->completeLocation();

        $this->actingAs($this->admin())
            ->post("/admin/locations/{$location->slug}/verify", ['note' => ''])
            ->assertSessionHasErrors(['confirmed', 'note']);

        $this->assertFalse($location->refresh()->is_verified);
    }

    public function test_demo_location_cannot_be_verified(): void
    {
        $location = $this->completeLocation(['is_demo' => true]);

        $this->actingAs($this->admin())
            ->post("/admin/locations/{$location->slug}/verify", ['confirmed' => true, 'note' => 'Potvrdio vlasnik telefonom'])
            ->assertSessionHasErrors(['confirmed' => 'Demo lokacija ne može biti verifikovana. Prvo uklonite oznaku demo i unesite stvarne podatke.']);

        $this->assertFalse($location->refresh()->is_verified);
    }

    public function test_incomplete_location_cannot_be_verified(): void
    {
        $location = Location::factory()->create(['phone' => null]);

        $this->actingAs($this->admin())
            ->post("/admin/locations/{$location->slug}/verify", ['confirmed' => true, 'note' => 'Potvrdio vlasnik telefonom'])
            ->assertSessionHasErrors('confirmed');

        $this->assertFalse($location->refresh()->is_verified);
    }

    public function test_admin_verifies_location_and_action_is_logged_without_the_note(): void
    {
        $admin = $this->admin();
        $location = $this->completeLocation();

        $this->actingAs($admin)
            ->post("/admin/locations/{$location->slug}/verify", ['confirmed' => true, 'note' => 'Vlasnik potvrdio 21.11.2026. telefonom'])
            ->assertRedirect("/admin/locations/{$location->slug}/edit")
            ->assertSessionHas('success');

        $location->refresh();
        $this->assertTrue($location->is_verified);
        $this->assertNotNull($location->verified_at);
        $this->assertSame($admin->id, $location->verified_by);
        $this->assertSame('Vlasnik potvrdio 21.11.2026. telefonom', $location->getAttribute('verification_note'));

        $log = ActivityLog::query()->where('action', 'location.verified')->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertStringNotContainsString('telefonom', json_encode($log->properties ?? []));
    }

    public function test_unverify_reverts_verification_and_forces_noindex_draft(): void
    {
        $location = Location::factory()->verified()->approved()->create(['verified_by' => $this->admin()->id]);
        $this->assertTrue($location->isIndexable());

        $this->actingAs($this->admin())
            ->post("/admin/locations/{$location->slug}/unverify")
            ->assertRedirect("/admin/locations/{$location->slug}/edit");

        $location->refresh();
        $this->assertFalse($location->is_verified);
        $this->assertNull($location->verified_at);
        $this->assertNull($location->verified_by);
        $this->assertFalse($location->is_indexable);
        $this->assertSame('draft', $location->status->value);
        $this->assertFalse($location->isIndexable());
        $this->assertTrue(ActivityLog::query()->where('action', 'location.unverified')->exists());
    }
}
