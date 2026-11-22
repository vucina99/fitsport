<?php

namespace Tests\Feature\Admin;

use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\PricePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocationAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $base = [
            'slug' => 'big-fashion',
            'accent' => 'orange',
            'sort_order' => 1,
            'name' => ['sr' => 'Big Fashion', 'en' => 'Big Fashion'],
            'tagline' => ['sr' => 'Teretana u tržnom centru', 'en' => 'Gym in the shopping centre'],
            'intro' => ['sr' => 'Uvod', 'en' => 'Intro'],
            'story' => ['sr' => '<p>Priča</p>', 'en' => '<p>Story</p>'],
            'highlights' => [
                'sr' => [['title' => 'Prostor', 'text' => 'Veliki prostor']],
                'en' => [['title' => 'Space', 'text' => 'Large space']],
            ],
            'amenities' => ['sr' => ['Parking', 'Svlačionice'], 'en' => ['Parking', 'Locker rooms']],
            'address_line' => 'Test adresa 1',
            'city' => 'Pančevo',
            'postal_code' => '26000',
            'phone' => '+381 13 000 000',
            'email' => 'info@example.com',
            'map_url' => '',
            'latitude' => '',
            'longitude' => '',
            'seo_title' => ['sr' => 'SEO SR', 'en' => 'SEO EN'],
            'seo_description' => ['sr' => 'Opis SR', 'en' => 'Description EN'],
            'is_demo' => false,
            'is_indexable' => false,
            'status' => 'draft',
            'english_confirmed' => false,
        ];

        foreach ($overrides as $key => $value) {
            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * Payload that mirrors an existing location exactly (no text changes).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payloadFor(Location $location, array $overrides = []): array
    {
        $texts = fn (string $f) => ['sr' => (string) $location->getTranslation($f, 'sr', false), 'en' => (string) $location->getTranslation($f, 'en', false)];

        return $this->payload(array_merge([
            'slug' => $location->slug,
            'name' => $texts('name'),
            'tagline' => $texts('tagline'),
            'intro' => $texts('intro'),
            'story' => $texts('story'),
            'highlights' => ['sr' => $location->getTranslation('highlights', 'sr', false), 'en' => $location->getTranslation('highlights', 'en', false)],
            'amenities' => ['sr' => $location->getTranslation('amenities', 'sr', false), 'en' => $location->getTranslation('amenities', 'en', false)],
            'seo_title' => $texts('seo_title'),
            'seo_description' => $texts('seo_description'),
            'address_line' => $location->address_line,
            'city' => $location->city,
            'is_demo' => $location->is_demo,
            'is_indexable' => $location->is_indexable,
            'status' => $location->status->value,
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $location = Location::factory()->create();

        $this->get('/admin/locations')->assertRedirect('/admin/login');
        $this->post('/admin/locations', $this->payload())->assertRedirect('/admin/login');
        $this->put("/admin/locations/{$location->slug}", $this->payload())->assertRedirect('/admin/login');
        $this->post("/admin/locations/{$location->slug}/verify", ['confirmed' => true, 'note' => 'Potvrdio vlasnik'])->assertRedirect('/admin/login');
        $this->assertDatabaseCount('locations', 1);
    }

    public function test_inactive_admin_is_rejected(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get('/admin/locations')
            ->assertRedirect('/admin/login');
    }

    public function test_index_lists_locations_with_flags_and_preview_links(): void
    {
        Location::factory()->verified()->create(['slug' => 'big-fashion', 'sort_order' => 1]);
        Location::factory()->demo()->create(['slug' => 'nova-misa', 'sort_order' => 2]);

        $this->actingAs($this->admin())
            ->get('/admin/locations')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/locations/Index')
                ->has('locations', 2)
                ->where('locations.0.slug', 'big-fashion')
                ->where('locations.0.is_indexable', true)
                ->where('locations.1.is_demo', true)
                ->where('locations.1.is_indexable', false)
                ->where('locations.1.preview_url', fn ($url) => str_ends_with((string) $url, '/lokacije/nova-misa')));
    }

    public function test_edit_shows_checklist_hours_and_internal_note(): void
    {
        $location = Location::factory()->demo()->create(['phone' => null]);
        $location->forceFill(['verification_note' => 'Interna napomena'])->save();
        PricePlan::factory()->count(2)->create(['location_id' => $location->id, 'is_demo' => true]);

        $this->actingAs($this->admin())
            ->get("/admin/locations/{$location->slug}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/locations/Form')
                ->where('location.verification_note', 'Interna napomena')
                ->has('hours', 7)
                ->where('hours.0.label', 'Ponedeljak')
                ->where('checklist', fn ($items) => collect($items)->firstWhere('key', 'phone')['ok'] === false
                    && collect($items)->firstWhere('key', 'demo')['ok'] === false
                    && str_contains(collect($items)->firstWhere('key', 'prices')['detail'], 'Demo cena: 2')));
    }

    public function test_store_validates_fields(): void
    {
        Location::factory()->create(['slug' => 'zauzet']);

        $this->actingAs($this->admin())
            ->post('/admin/locations', $this->payload([
                'slug' => 'zauzet',
                'name' => ['sr' => '', 'en' => ''],
                'accent' => 'pink',
                'latitude' => '95',
                'longitude' => '20.6',
                'phone' => 'pozovite nas',
                'map_url' => 'javascript:alert(1)',
                'highlights' => ['sr' => [['title' => '', 'text' => 'x']], 'en' => []],
                'seo_title' => ['sr' => str_repeat('a', 71), 'en' => ''],
            ]))
            ->assertSessionHasErrors(['slug', 'name.sr', 'accent', 'latitude', 'phone', 'map_url', 'highlights.sr.0.title', 'seo_title.sr']);

        $this->actingAs($this->admin())
            ->post('/admin/locations', $this->payload(['slug' => 'Ćevapi Lokacija', 'latitude' => '44.87']))
            ->assertSessionHasErrors(['slug', 'longitude']);

        $this->assertDatabaseCount('locations', 1);
    }

    public function test_store_persists_copy_lists_and_starts_as_draft(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/locations', $this->payload(['latitude' => '44.8711', 'longitude' => '20.6403']))
            ->assertRedirect('/admin/locations/big-fashion/edit')
            ->assertSessionHas('success');

        $location = Location::query()->sole();
        $this->assertSame('draft', $location->status->value);
        $this->assertFalse($location->is_verified);
        $this->assertSame([['title' => 'Prostor', 'text' => 'Veliki prostor']], $location->getTranslation('highlights', 'sr'));
        $this->assertSame(['Parking', 'Locker rooms'], $location->getTranslation('amenities', 'en'));
        $this->assertSame('44.8711000', (string) $location->latitude);
        // English was typed but not confirmed by the editor.
        $this->assertSame(TranslationStatus::NeedsReview, $location->translation_status);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.created')->where('subject_id', $location->id)->exists());
    }

    public function test_editing_serbian_text_sets_needs_translation(): void
    {
        $location = Location::factory()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, [
                'intro' => ['sr' => 'Potpuno novi uvod', 'en' => (string) $location->getTranslation('intro', 'en')],
            ]))
            ->assertRedirect();

        $location->refresh();
        $this->assertSame('Potpuno novi uvod', $location->getTranslation('intro', 'sr'));
        $this->assertSame(TranslationStatus::NeedsTranslation, $location->translation_status);
    }

    public function test_editing_english_with_confirmation_approves(): void
    {
        $admin = $this->admin();
        $location = Location::factory()->create();

        $this->actingAs($admin)
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, [
                'intro' => ['sr' => (string) $location->getTranslation('intro', 'sr'), 'en' => 'Reviewed English intro'],
                'english_confirmed' => true,
            ]))
            ->assertRedirect();

        $location->refresh();
        $this->assertSame(TranslationStatus::Approved, $location->translation_status);
        $this->assertSame($admin->id, $location->translation_reviewed_by);
    }

    public function test_editing_english_without_confirmation_needs_review(): void
    {
        $location = Location::factory()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, [
                'intro' => ['sr' => (string) $location->getTranslation('intro', 'sr'), 'en' => 'Changed English intro'],
            ]))
            ->assertRedirect();

        $this->assertSame(TranslationStatus::NeedsReview, $location->refresh()->translation_status);
    }

    public function test_confirming_unchanged_english_approves_it(): void
    {
        $location = Location::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, ['english_confirmed' => true]))
            ->assertRedirect();

        $this->assertSame(TranslationStatus::Approved, $location->refresh()->translation_status);
    }

    public function test_confirming_english_while_changing_serbian_still_needs_translation(): void
    {
        $location = Location::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, [
                'tagline' => ['sr' => 'Nov srpski slogan', 'en' => (string) $location->getTranslation('tagline', 'en')],
                'english_confirmed' => true,
            ]))
            ->assertRedirect();

        $this->assertSame(TranslationStatus::NeedsTranslation, $location->refresh()->translation_status);
    }

    public function test_publishing_without_approved_translation_keeps_draft_with_error(): void
    {
        $location = Location::factory()->create(['is_verified' => true, 'verified_at' => now()]);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, ['status' => 'published']))
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Engleski prevod nije odobren'));

        $this->assertSame('draft', $location->refresh()->status->value);
    }

    public function test_publishing_unverified_location_keeps_draft_even_with_approved_translation(): void
    {
        $location = Location::factory()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, ['status' => 'published']))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'nije verifikovana'));

        $this->assertSame('draft', $location->refresh()->status->value);
    }

    public function test_verified_approved_location_can_be_published_and_indexed(): void
    {
        $location = Location::factory()->approved()->create(['is_verified' => true, 'verified_at' => now()]);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, ['status' => 'published', 'is_indexable' => true]))
            ->assertSessionHas('success');

        $location->refresh();
        $this->assertSame('published', $location->status->value);
        $this->assertTrue($location->isIndexable());
    }

    public function test_is_indexable_requires_verified_non_demo_location(): void
    {
        $unverified = Location::factory()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$unverified->slug}", $this->payloadFor($unverified, ['is_indexable' => true]))
            ->assertSessionHasErrors('is_indexable');
        $this->assertFalse($unverified->refresh()->is_indexable);

        $this->actingAs($this->admin())
            ->post('/admin/locations', $this->payload(['is_indexable' => true]))
            ->assertSessionHasErrors('is_indexable');

        $demo = Location::factory()->demo()->create(['is_verified' => true]);
        $this->actingAs($this->admin())
            ->put("/admin/locations/{$demo->slug}", $this->payloadFor($demo, ['is_indexable' => true, 'is_demo' => true]))
            ->assertSessionHasErrors('is_indexable');
    }

    public function test_verified_location_cannot_be_turned_into_demo(): void
    {
        $location = Location::factory()->verified()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, ['is_demo' => true, 'is_indexable' => false]))
            ->assertSessionHasErrors('is_demo');

        $this->assertFalse($location->refresh()->is_demo);
    }

    public function test_only_demo_locations_can_be_deleted_with_confirmation(): void
    {
        $real = Location::factory()->create();
        $demo = Location::factory()->demo()->create();
        PricePlan::factory()->create(['location_id' => $demo->id, 'is_demo' => true]);

        $this->actingAs($this->admin())
            ->delete("/admin/locations/{$real->slug}", ['confirmed' => true])
            ->assertForbidden();
        $this->assertModelExists($real);

        $this->actingAs($this->admin())
            ->delete("/admin/locations/{$demo->slug}")
            ->assertSessionHasErrors('confirmed');
        $this->assertModelExists($demo);

        $this->actingAs($this->admin())
            ->delete("/admin/locations/{$demo->slug}", ['confirmed' => true])
            ->assertRedirect('/admin/locations');
        $this->assertModelMissing($demo);
        $this->assertDatabaseCount('price_plans', 0);
        $this->assertTrue(ActivityLog::query()->where('action', 'location.deleted')->exists());
    }

    public function test_demo_location_with_real_prices_or_sessions_is_not_deleted(): void
    {
        $demo = Location::factory()->demo()->create();
        PricePlan::factory()->create(['location_id' => $demo->id, 'is_demo' => false]);

        $this->actingAs($this->admin())
            ->delete("/admin/locations/{$demo->slug}", ['confirmed' => true])
            ->assertSessionHas('error');
        $this->assertModelExists($demo);

        $other = Location::factory()->demo()->create();
        ClassSession::factory()->create(['location_id' => $other->id, 'is_demo' => false]);
        $this->actingAs($this->admin())
            ->delete("/admin/locations/{$other->slug}", ['confirmed' => true])
            ->assertSessionHas('error');
        $this->assertModelExists($other);
    }

    public function test_clearing_english_text_really_clears_it(): void
    {
        $location = Location::factory()->create(['tagline' => ['sr' => 'Slogan', 'en' => 'Old English tagline']]);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}", $this->payloadFor($location, [
                'tagline' => ['sr' => 'Slogan', 'en' => ''],
            ]))
            ->assertSessionHasNoErrors();

        $location->refresh();
        $this->assertSame('', (string) $location->getTranslation('tagline', 'en', false));
        $this->assertSame(TranslationStatus::NeedsReview, $location->translation_status);
    }

    public function test_admin_can_preview_a_draft_demo_location_publicly(): void
    {
        config(['fitsport.show_demo_content' => false, 'fitsport.demo_preview_requires_auth' => true]);
        $demo = Location::factory()->demo()->create(['slug' => 'nova-misa']);

        $this->get('/lokacije/nova-misa')->assertNotFound();
        $this->actingAs($this->admin())->get('/lokacije/nova-misa')->assertOk();
        $this->assertTrue($demo->exists);
    }
}
