<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Illuminate\Testing\TestResponse;

/**
 * Club pages, rendered from resources/content (clubs.php, gallery.php,
 * pricing.php, timetable.php).
 */
class LocationPageTest extends PublicTestCase
{
    private function show(string $slug, string $locale = 'sr'): TestResponse
    {
        return $this->get(LocalizedRoutes::url('locations.show', $locale, ['location' => $slug]));
    }

    public function test_verified_club_is_indexable_with_exercise_gym_without_geo_or_rating(): void
    {
        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);
        $url = LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']);

        $response = $this->show('big-fashion-pancevo');

        $response->assertOk();
        $this->assertSame('public/LocationShow', $this->inertiaComponent($response));
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));
        $this->assertSame($url, $this->canonical($response));
        $this->assertSame([
            'sr-RS' => $url,
            'en' => LocalizedRoutes::url('locations.show', 'en', ['location' => 'big-fashion-pancevo']),
            'x-default' => $url,
        ], $this->hreflangs($response));

        $gyms = array_values(array_filter($this->jsonLd($response), fn (array $s) => ($s['@type'] ?? null) === 'ExerciseGym'));
        $this->assertCount(1, $gyms);
        $gym = $gyms[0];
        foreach (['geo', 'aggregateRating', 'review', 'latitude', 'longitude'] as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $gym, "ExerciseGym must not contain {$forbidden}");
        }
        $this->assertSame('Fit Sport Big Fashion', $gym['name']);
        $this->assertSame('RS', $gym['address']['addressCountry']);
        $this->assertCount(7, $gym['openingHoursSpecification']);
        $this->assertSame(['opens' => '06:00', 'closes' => '23:00'], array_intersect_key($gym['openingHoursSpecification'][0], ['opens' => 1, 'closes' => 1]));
        $this->assertFalse($this->props($response)['preview']);
        $this->assertFalse($this->props($response)['location']['demo']);
        $response->assertDontSee('aggregateRating', false);
    }

    public function test_english_club_page_is_noindex_until_the_english_copy_is_approved(): void
    {
        config(['seo.allow_indexing' => true, 'seo.english_approved' => false]);

        $sr = $this->show('big-fashion-pancevo', 'sr');
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr));
        $this->assertSame([], $this->hreflangs($sr));

        $en = $this->show('big-fashion-pancevo', 'en');
        $en->assertOk();
        $this->assertSame('en', $this->htmlLang($en));
        $this->assertSame('noindex, nofollow', $this->robots($en));
        $this->assertSame([], $this->hreflangs($en));
        $this->assertSame('Big Fashion', $this->props($en)['location']['name']);
    }

    public function test_unknown_club_returns_404(): void
    {
        $this->show('does-not-exist')->assertNotFound();
        $this->show('zagrebacka-pancevo', 'en')->assertRedirect('/en/locations/centar-pancevo');
    }

    public function test_unverified_club_is_public_but_noindex_without_map_or_gym_markup(): void
    {
        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);

        $response = $this->show('nova-misa-pancevo');

        $response->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame([], $this->hreflangs($response));
        $this->assertNotContains('ExerciseGym', $this->jsonLdTypes($response));

        $props = $this->props($response);
        $this->assertFalse($props['location']['verified']);
        $this->assertNull($props['location']['mapUrl']);
        $this->assertSame('Misa', $props['location']['name']);
        $this->assertSame('Novoseljanski put 37A, 26000 Pančevo', $props['location']['address']);
        // No photos yet, so no card photo and nothing next to the text either.
        $this->assertNull($props['location']['hero']);
        // The owner confirmed its prices (04.12.2026): the memberships show as real prices,
        // and the group heading says there are no group classes here.
        $this->assertSame(['one-pass', 'studenti', 'dnevni', 'grupni'], array_column($props['priceGroups'], 'key'));
        $plans = collect($props['priceGroups'])->pluck('plans')->flatten(1);
        $this->assertSame([3000, 3600, 5000, 33000, 2600, 700], $plans->pluck('price')->all());
        $this->assertTrue($plans->every(fn (array $plan) => $plan['demo'] === false));
        $this->assertStringStartsWith('U teretani Misa nema grupnih treninga.', (string) collect($props['priceGroups'])->firstWhere('key', 'grupni')['note']);

        // It is still in the menu, without a badge: it is a real club.
        $link = collect($props['nav'])->pluck('links')->flatten(1)->firstWhere('key', 'location:nova-misa-pancevo');
        $this->assertNotNull($link);
        $this->assertNull($link['badge']);
    }

    public function test_confirmed_prices_of_an_unverified_club_are_never_marked_as_demo(): void
    {
        config(['fitsport.show_demo_content' => true]);

        $plans = collect($this->props($this->show('nova-misa-pancevo'))['priceGroups'])->pluck('plans')->flatten(1);

        $this->assertNotEmpty($plans);
        $this->assertTrue($plans->every(fn (array $plan) => $plan['demo'] === false));
    }

    public function test_every_club_is_in_the_navigation(): void
    {
        $props = $this->props($this->get('/'));
        $keys = collect($props['nav'])->pluck('links')->flatten(1)->pluck('key')->all();

        foreach (['big-fashion-pancevo', 'nova-misa-pancevo', 'centar-pancevo'] as $slug) {
            $this->assertContains('location:'.$slug, $keys);
        }
    }

    public function test_club_visibility_rules_for_the_real_clubs(): void
    {
        config(['seo.allow_indexing' => true]);

        $big = $this->show('big-fashion-pancevo');
        $big->assertOk();
        // SR is indexable; English waits for review, so no hreflang yet.
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($big));
        $this->assertSame([], $this->hreflangs($big));
        $this->assertContains('ExerciseGym', $this->jsonLdTypes($big));

        // Centar (formerly Octagon) is sourced and verified: indexable, with gym markup.
        $centar = $this->show('centar-pancevo');
        $centar->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($centar));
        $this->assertContains('ExerciseGym', $this->jsonLdTypes($centar));

        $this->get('/lokacije/zagrebacka-pancevo')->assertRedirect('/lokacije/centar-pancevo')->assertStatus(301);
        $this->get('/en/locations/zagrebacka-pancevo')->assertRedirect('/en/locations/centar-pancevo')->assertStatus(301);
    }

    public function test_centar_page_shows_the_network_prices_its_photos_and_contact_without_its_old_programmes(): void
    {
        $props = $this->props($this->show('centar-pancevo')->assertOk());

        $this->assertFalse($props['preview']);
        $this->assertStringStartsWith('https://www.google.com/maps/place/', $props['location']['mapUrl']);
        $this->assertSame('kontakt@fitsport.co.rs', $props['location']['email']);

        // Owner, 30.11.2026: the Octagon programmes are hidden for now, so their classes are too.
        $this->assertSame([], $props['sessions']);

        $this->assertSame('one-pass', $props['priceGroups'][0]['key']);
        $prices = collect($props['priceGroups'])->pluck('plans')->flatten(1);
        $this->assertSame([3000, 3600, 5000, 33000, 2600, 700], $prices->pluck('price')->all());
        // No group class prices here, only the group heading with a note that they are coming soon.
        $this->assertSame(['one-pass', 'studenti', 'dnevni', 'grupni'], array_column($props['priceGroups'], 'key'));
        $group = collect($props['priceGroups'])->firstWhere('key', 'grupni');
        $this->assertSame([], $group['plans']);
        $this->assertSame('Grupni programi', $group['title']);
        $this->assertSame('Grupni treninzi u teretani Centar stižu uskoro.', $group['note']);
        $this->assertNull($props['priceGroups'][0]['note']);
        $day = collect($props['priceGroups'])->firstWhere('key', 'dnevni');
        $this->assertSame('FitPass kartica važi u teretani Centar.', $day['note']);
        // FitPass shows as its own card; the group class note stays a plain note.
        $this->assertSame('fitpass', $day['noteKind']);
        // PriceList.vue shows the FitPass app icon on that card.
        $this->assertFileExists(public_path('img/fitpass/fitpass-app-icon-120.webp'));
        $this->assertSame('info', $group['noteKind']);
        $this->assertStringNotContainsString('MMA', json_encode($props['location'], JSON_UNESCAPED_UNICODE));

        // The owner's own photos from public/img/oct. On the card and next to the text: the
        // retouched biceps bench photo (owner, 03.12.2026).
        $this->assertSame(asset('img/oct/centar-skot-klupa-i-sipke-sa-fiksnim-tegovima.webp'), $props['location']['hero']['large']);
        $this->assertArrayNotHasKey('storyImage', $props['location']);
        $this->assertCount(39, $props['gallery']);
        $this->assertSame(39, $props['galleryTotal']);
        $this->assertSame(asset('img/oct/sm/centar-dug-pogled-na-salu-sa-spravama-za-snagu-i-zelenim-stubovima.webp'), $props['gallery'][0]['thumb']);
    }

    public function test_big_fashion_page_shows_its_weekly_classes_photos_and_hero(): void
    {
        $props = $this->props($this->show('big-fashion-pancevo', 'en')->assertOk());

        // 13 group classes a week: Tae Bo, HIIT and both yogas, the same every week.
        $this->assertCount(13, $props['sessions']);
        $this->assertSame(['HIIT', 'Hatha Yoga', 'Tae Bo', 'Workout Yoga'], collect($props['sessions'])->pluck('type')->unique()->sort()->values()->all());
        $this->assertTrue(collect($props['sessions'])->every(fn (array $session) => $session['locationSlug'] === 'big-fashion-pancevo'));

        $this->assertSame(asset('img/big/big-fashion-kablovske-stanice-i-klupe-u-sali.webp'), $props['location']['hero']['large']);
        $this->assertSame('Cable stations and benches on the gym floor', $props['location']['hero']['alt']);
        $this->assertCount(34, $props['gallery']);
    }
}
