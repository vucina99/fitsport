<?php

namespace Tests\Feature\Public;

use App\Models\Location;
use App\Models\OpeningHour;
use App\Models\User;
use App\Support\LocalizedRoutes;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Testing\TestResponse;

class LocationPageTest extends PublicTestCase
{
    private function verifiedLocation(): Location
    {
        $location = Location::factory()->verified()->approved()->create([
            'slug' => 'big-fashion-pancevo',
            'name' => ['sr' => 'Big Fashion', 'en' => 'Big Fashion'],
            'seo_title' => ['sr' => 'Teretana Big Fashion', 'en' => 'Big Fashion gym'],
            'seo_description' => ['sr' => 'Opis lokacije', 'en' => 'Location description'],
            'phone' => '+381 13 000 000',
            'latitude' => 44.8700000,
            'longitude' => 20.6400000,
        ]);

        foreach (range(1, 7) as $day) {
            OpeningHour::factory()->create([
                'location_id' => $location->id,
                'day_of_week' => $day,
                'opens_at' => '07:00:00',
                'closes_at' => '23:00:00',
                'is_closed' => false,
            ]);
        }

        return $location;
    }

    private function demoLocation(): Location
    {
        return Location::factory()->demo()->create([
            'slug' => 'nova-misa-pancevo',
            'name' => ['sr' => 'Nova Misa', 'en' => 'Nova Misa'],
        ]);
    }

    private function show(string $slug, string $locale = 'sr'): TestResponse
    {
        return $this->get(LocalizedRoutes::url('locations.show', $locale, ['location' => $slug]));
    }

    public function test_verified_location_is_indexable_with_exercise_gym_without_geo_or_rating(): void
    {
        config(['seo.allow_indexing' => true]);
        $location = $this->verifiedLocation();

        $response = $this->show($location->slug);

        $response->assertOk();
        $this->assertSame('public/LocationShow', $this->inertiaComponent($response));
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));
        $this->assertSame(LocalizedRoutes::url('locations.show', 'sr', ['location' => $location->slug]), $this->canonical($response));
        $this->assertSame([
            'sr-RS' => LocalizedRoutes::url('locations.show', 'sr', ['location' => $location->slug]),
            'en' => LocalizedRoutes::url('locations.show', 'en', ['location' => $location->slug]),
            'x-default' => LocalizedRoutes::url('locations.show', 'sr', ['location' => $location->slug]),
        ], $this->hreflangs($response));

        $gyms = array_values(array_filter($this->jsonLd($response), fn (array $s) => ($s['@type'] ?? null) === 'ExerciseGym'));
        $this->assertCount(1, $gyms);
        $gym = $gyms[0];
        foreach (['geo', 'aggregateRating', 'review', 'latitude', 'longitude'] as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $gym, "ExerciseGym must not contain {$forbidden}");
        }
        $this->assertSame('RS', $gym['address']['addressCountry']);
        $this->assertCount(7, $gym['openingHoursSpecification']);
        $this->assertFalse($this->props($response)['preview']);
        $this->assertFalse($this->props($response)['location']['demo']);
        $response->assertDontSee('aggregateRating', false);
    }

    public function test_english_location_page_is_noindex_until_translation_approved(): void
    {
        config(['seo.allow_indexing' => true]);
        $location = $this->verifiedLocation();
        $location->forceFill(['translation_status' => 'needs_review'])->save();

        $sr = $this->show($location->slug, 'sr');
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr));
        $this->assertSame([], $this->hreflangs($sr));

        $en = $this->show($location->slug, 'en');
        $en->assertOk();
        $this->assertSame('en', $this->htmlLang($en));
        $this->assertSame('noindex, nofollow', $this->robots($en));
        $this->assertSame([], $this->hreflangs($en));
    }

    public function test_unknown_location_returns_404(): void
    {
        $this->show('does-not-exist')->assertNotFound();
    }

    public function test_demo_location_is_404_when_demo_content_is_off(): void
    {
        config(['fitsport.show_demo_content' => false, 'fitsport.demo_preview_requires_auth' => false]);
        $demo = $this->demoLocation();

        $this->show($demo->slug)->assertNotFound();
        $this->show($demo->slug, 'en')->assertNotFound();
    }

    public function test_demo_location_preview_is_noindex_labelled_and_has_no_gym_schema(): void
    {
        config([
            'seo.allow_indexing' => true,
            'fitsport.show_demo_content' => true,
            'fitsport.demo_preview_requires_auth' => false,
        ]);
        $demo = $this->demoLocation();

        $response = $this->show($demo->slug);

        $response->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame([], $this->hreflangs($response));
        $this->assertNotContains('ExerciseGym', $this->jsonLdTypes($response));
        $response->assertDontSee('ExerciseGym', false);

        $props = $this->props($response);
        $this->assertTrue($props['preview']);
        $this->assertTrue($props['location']['demo']);
        $this->assertFalse($props['location']['verified']);
        $this->assertNull($props['location']['mapUrl']);
        $this->assertSame('DEMO', $props['t']['demo'] ?? null);

        // The drawer marks the demo location with a DEMO badge.
        $badges = collect($props['nav'])->pluck('links')->flatten(1)
            ->firstWhere('key', 'location:'.$demo->slug)['badge'] ?? null;
        $this->assertSame('DEMO', $badges);
    }

    public function test_demo_location_is_404_for_guests_when_previews_require_auth(): void
    {
        config(['fitsport.show_demo_content' => true, 'fitsport.demo_preview_requires_auth' => true]);
        $demo = $this->demoLocation();

        $this->show($demo->slug)->assertNotFound();
    }

    public function test_admin_can_preview_demo_location_and_it_stays_noindex(): void
    {
        config([
            'seo.allow_indexing' => true,
            'fitsport.show_demo_content' => false,
            'fitsport.demo_preview_requires_auth' => true,
        ]);
        $demo = $this->demoLocation();

        $response = $this->actingAs(User::factory()->admin()->create())->show($demo->slug);

        $response->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertNotContains('ExerciseGym', $this->jsonLdTypes($response));
        $this->assertTrue($this->props($response)['preview']);
    }

    public function test_unverified_real_draft_location_is_404_for_guests(): void
    {
        config(['fitsport.show_demo_content' => true, 'fitsport.demo_preview_requires_auth' => false]);
        $draft = Location::factory()->draft()->create(['slug' => 'draft-real']);

        $this->show($draft->slug)->assertNotFound();
    }

    public function test_demo_location_is_not_in_public_navigation_when_demo_is_off(): void
    {
        $this->createPages();
        $real = $this->verifiedLocation();
        $demo = $this->demoLocation();

        $props = $this->props($this->get('/'));
        $keys = collect($props['nav'])->pluck('links')->flatten(1)->pluck('key')->all();

        $this->assertContains('location:'.$real->slug, $keys);
        $this->assertNotContains('location:'.$demo->slug, $keys);
    }

    public function test_seeded_locations_follow_the_visibility_rules(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['seo.allow_indexing' => true]);

        $big = $this->show('big-fashion-pancevo');
        $big->assertOk();
        // SR is indexable; seeded EN copy is needs_review so no hreflang yet.
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($big));
        $this->assertContains('ExerciseGym', $this->jsonLdTypes($big));

        // Centar (formerly Octagon) is sourced and verified: indexable, with gym markup.
        $centar = $this->show('centar-pancevo');
        $centar->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($centar));
        $this->assertContains('ExerciseGym', $this->jsonLdTypes($centar));

        // A real but unverified club is reachable from the menu, yet stays out of the index and schema.
        $novaMisa = $this->show('nova-misa-pancevo');
        $novaMisa->assertOk();
        $this->assertStringContainsString('noindex', (string) $this->robots($novaMisa));
        $this->assertNotContains('ExerciseGym', $this->jsonLdTypes($novaMisa));

        $this->get('/lokacije/zagrebacka-pancevo')->assertRedirect('/lokacije/centar-pancevo')->assertStatus(301);
        $this->get('/en/locations/zagrebacka-pancevo')->assertRedirect('/en/locations/centar-pancevo')->assertStatus(301);
    }

    public function test_seeded_centar_page_shows_its_real_timetable_prices_and_contact(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['fitsport.show_demo_content' => false]);

        $props = $this->props($this->show('centar-pancevo')->assertOk());

        $this->assertFalse($props['preview']);
        $this->assertFalse($props['location']['demo']);
        $this->assertStringStartsWith('https://www.google.com/maps/place/', $props['location']['mapUrl']);

        // Real sessions stay visible with demo content off, at Europe/Belgrade wall-clock times.
        $sessions = collect($props['sessions']);
        $this->assertCount(24, $sessions);
        $this->assertFalse($sessions->contains('demo', true));
        $sunday = $sessions->where('weekday', 7)->sortBy('start')->values();
        $this->assertSame(['11:00', '14:00'], $sunday->pluck('start')->all());
        $this->assertSame(['Open mat, u dogovoru sa grupom', 'Sparing za takmičare'], $sunday->pluck('note')->all());
        $this->assertSame(50, $sunday[1]['minutes']);

        $en = collect($this->props($this->show('centar-pancevo', 'en'))['sessions']);
        $this->assertContains('Sparring for competitors', $en->pluck('note')->filter()->all());

        $prices = collect($props['priceGroups'])->pluck('plans')->flatten(1);
        $this->assertCount(7, $prices);
        $this->assertContains(3999, $prices->pluck('price')->all());
    }
}
