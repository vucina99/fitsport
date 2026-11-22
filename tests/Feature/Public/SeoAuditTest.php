<?php

namespace Tests\Feature\Public;

use App\Models\Location;
use App\Models\Page;
use App\Support\LocalizedRoutes;
use Database\Seeders\DatabaseSeeder;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Launch-readiness checks against the real seeded content (not factories):
 * editorial SEO limits, location landing quality, and structured data built
 * only from verified facts. Complements StaticPagesSeoTest, LocationPageTest
 * and SitemapRobotsTest, which cover the mechanics with factory data.
 */
class SeoAuditTest extends PublicTestCase
{
    private const LOCATION_SLUGS = ['big-fashion-pancevo', 'nova-misa-pancevo', 'centar-pancevo'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);
        $this->seed(DatabaseSeeder::class);
        config(['seo.allow_indexing' => true]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function locales(): array
    {
        return ['sr' => ['sr'], 'en' => ['en']];
    }

    #[DataProvider('locales')]
    public function test_home_title_is_a_designed_headline_separate_from_the_seo_title(string $locale): void
    {
        $home = Page::query()->forKey('home')->sole();
        $headline = $home->getTranslation('title', $locale);
        $lines = array_values(array_filter(array_map('trim', explode('|', $headline))));

        $this->assertGreaterThanOrEqual(2, count($lines), 'Home hero headline needs 2 to 3 lines split by "|"');
        $this->assertLessThanOrEqual(3, count($lines));
        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(24, mb_strlen($line), "Headline line too long for the display face: {$line}");
        }

        $seoTitle = $home->getTranslation('seo_title', $locale);
        $this->assertNotSame($headline, $seoTitle);
        $this->assertStringContainsString('Pančevo', $seoTitle);

        $response = $this->get(LocalizedRoutes::url('home', $locale));
        $response->assertOk();
        $this->assertSame($seoTitle, $this->title($response), 'The <title> uses the SEO title, never the "|" headline');
    }

    public function test_location_names_exclude_the_brand_so_h1_and_schema_do_not_repeat_it(): void
    {
        // LocationShow.vue renders "<small>Fit Sport</small> {name}" and the ExerciseGym name is "Fit Sport {name}".
        foreach (Location::all() as $location) {
            foreach (['sr', 'en'] as $locale) {
                $this->assertStringNotContainsStringIgnoringCase('Fit Sport', $location->getTranslation('name', $locale), $location->slug);
            }
        }

        $response = $this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']));
        $gym = collect($this->jsonLd($response))->firstWhere('@type', 'ExerciseGym');

        $this->assertIsArray($gym);
        $this->assertSame('Fit Sport Big Fashion', $gym['name']);
    }

    #[DataProvider('locales')]
    public function test_location_seo_fields_fit_search_snippet_limits_and_are_unique(string $locale): void
    {
        $titles = [];
        $descriptions = [];

        foreach (self::LOCATION_SLUGS as $slug) {
            $location = Location::query()->where('slug', $slug)->sole();
            $title = $location->getTranslation('seo_title', $locale);
            $description = $location->getTranslation('seo_description', $locale);

            $this->assertNotSame('', $title, "{$slug} {$locale} seo_title");
            $this->assertLessThanOrEqual(60, mb_strlen($title), "{$slug} {$locale} seo_title: {$title}");
            $this->assertNotSame('', $description, "{$slug} {$locale} seo_description");
            $this->assertLessThanOrEqual(155, mb_strlen($description), "{$slug} {$locale} seo_description: {$description}");

            $titles[] = $title;
            $descriptions[] = $description;
        }

        foreach (Page::all() as $page) {
            $titles[] = $page->getTranslation('seo_title', $locale);
            $descriptions[] = $page->getTranslation('seo_description', $locale);
        }

        $this->assertSame(count($titles), count(array_unique($titles)), "Location and page SEO titles must not collide ({$locale})");
        $this->assertSame(count($descriptions), count(array_unique($descriptions)), "Location and page descriptions must not collide ({$locale})");
    }

    #[DataProvider('locales')]
    public function test_rendered_page_titles_fit_and_descriptions_are_present(string $locale): void
    {
        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $response = $this->get(LocalizedRoutes::url($key, $locale));
            $response->assertOk();

            $title = (string) $this->title($response);
            $this->assertLessThanOrEqual(60, mb_strlen($title), "{$key} {$locale} rendered <title> too long: {$title}");

            preg_match('#<meta name="description" content="([^"]*)"#', $response->getContent(), $m);
            $description = html_entity_decode($m[1] ?? '');
            $this->assertNotSame('', $description, "{$key} {$locale} has no meta description");
            $this->assertLessThanOrEqual(160, mb_strlen($description), "{$key} {$locale} description too long");
        }
    }

    public function test_location_landing_copy_is_substantive_distinct_and_uses_safe_markup(): void
    {
        $stories = [];
        // Full landing copy is required once a club is verified and indexable.
        $indexable = Location::query()->indexable()->pluck('slug')->all();
        $this->assertEqualsCanonicalizing(['big-fashion-pancevo', 'centar-pancevo'], $indexable);

        foreach ($indexable as $slug) {
            $location = Location::query()->where('slug', $slug)->sole();

            foreach (['sr', 'en'] as $locale) {
                $story = (string) $location->getTranslation('story', $locale);

                // The page owns the single h1; editors' story markup stays within h2, h3, p and lists.
                preg_match_all('#<([a-z0-9]+)[\s>]#i', $story, $tags);
                $this->assertSame([], array_values(array_diff(array_unique($tags[1]), ['h2', 'h3', 'p', 'ul', 'li'])), "{$slug} {$locale} story uses disallowed tags");
                $this->assertStringContainsString('<h2>', $story, "{$slug} {$locale} story needs section headings");

                $words = str_word_count(strip_tags(str_replace('<', ' <', $story)), 0, 'čćžšđČĆŽŠĐ');
                $this->assertGreaterThanOrEqual(120, $words, "{$slug} {$locale} story is too thin ({$words} words)");

                $this->assertCount(4, $location->getTranslation('highlights', $locale), "{$slug} {$locale} highlights");
                $this->assertNotEmpty($location->getTranslation('amenities', $locale));

                $stories[$locale][$slug] = strip_tags($story);
            }
        }

        foreach ($stories as $locale => $byLocation) {
            $this->assertSame(count($byLocation), count(array_unique($byLocation)), "Location stories must differ ({$locale})");
            // Shared sentences across locations would be doorway-style duplication.
            $sentences = [];
            foreach ($byLocation as $slug => $text) {
                foreach (preg_split('/(?<=[.:])\s+/u', $text) ?: [] as $sentence) {
                    if (mb_strlen($sentence) > 40 && ! str_contains($sentence, 'demo')) {
                        $this->assertArrayNotHasKey($sentence, $sentences, "Sentence repeated on {$slug} and ".($sentences[$sentence] ?? '').": {$sentence}");
                        $sentences[$sentence] = $slug;
                    }
                }
            }
        }
    }

    public function test_unverified_location_copy_states_no_unconfirmed_facts(): void
    {
        foreach (['nova-misa-pancevo'] as $slug) {
            $location = Location::query()->where('slug', $slug)->sole();

            foreach (['sr', 'en'] as $locale) {
                $copy = implode(' ', [
                    $location->getTranslation('tagline', $locale),
                    $location->getTranslation('intro', $locale),
                    strip_tags((string) $location->getTranslation('story', $locale)),
                    $location->getTranslation('seo_title', $locale),
                    $location->getTranslation('seo_description', $locale),
                ]);

                // No opening times, phone numbers or street numbers until the owner confirms them.
                $this->assertDoesNotMatchRegularExpression('/\d{1,2}[:.]\d{2}|\+381|\d{3}[ \/-]?\d{3}|\d+[a-z]?,/iu', $copy, "{$slug} {$locale} states an unconfirmed fact");
                $this->assertStringNotContainsString('demo', mb_strtolower($copy), "{$slug} {$locale} is a real club, not a demo");
            }
        }
    }

    public function test_seeded_home_has_organization_from_verified_settings_only(): void
    {
        $response = $this->get(LocalizedRoutes::url('home', 'sr'));

        $response->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));

        $organization = collect($this->jsonLd($response))->firstWhere('@type', 'Organization');
        $this->assertIsArray($organization);
        $this->assertSame('+381 13 332 303', $organization['telephone']);
        $this->assertSame('kontakt@fitsport.co.rs', $organization['email']);
        $this->assertEqualsCanonicalizing([
            'https://www.instagram.com/fitsport.pancevo/',
            'https://www.facebook.com/FitSportHealthFitnessClub',
        ], $organization['sameAs']);

        foreach (['aggregateRating', 'review', 'geo', 'address', 'foundingDate', 'numberOfEmployees'] as $unverified) {
            $this->assertArrayNotHasKey($unverified, $organization, "Organization must not carry unverified {$unverified}");
        }
        $this->assertNotContains('ExerciseGym', $this->jsonLdTypes($response), 'Gym markup belongs on the location page');
    }

    public function test_seeded_big_fashion_gym_markup_holds_only_sourced_facts(): void
    {
        $response = $this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']));
        $schemas = collect($this->jsonLd($response));

        $gym = $schemas->firstWhere('@type', 'ExerciseGym');
        $this->assertIsArray($gym);
        $this->assertSame('PostalAddress', $gym['address']['@type']);
        $this->assertStringContainsString('Miloša Obrenovića 12', $gym['address']['streetAddress']);
        $this->assertSame('Pančevo', $gym['address']['addressLocality']);
        $this->assertSame('RS', $gym['address']['addressCountry']);
        $this->assertCount(7, $gym['openingHoursSpecification']);
        foreach ($gym['openingHoursSpecification'] as $spec) {
            $this->assertSame(['06:00', '23:00'], [$spec['opens'], $spec['closes']]);
        }
        foreach (['geo', 'aggregateRating', 'review', 'priceRange', 'hasMap'] as $unverified) {
            $this->assertArrayNotHasKey($unverified, $gym, "ExerciseGym must not carry unverified {$unverified}");
        }

        $breadcrumbs = $schemas->firstWhere('@type', 'BreadcrumbList');
        $this->assertIsArray($breadcrumbs);
        $this->assertSame([1, 2, 3], array_column($breadcrumbs['itemListElement'], 'position'));
        $this->assertSame([
            LocalizedRoutes::url('home', 'sr'),
            LocalizedRoutes::url('locations', 'sr'),
            LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']),
        ], array_column($breadcrumbs['itemListElement'], 'item'));
        $this->assertSame('Big Fashion', $breadcrumbs['itemListElement'][2]['name']);
    }

    public function test_english_stays_out_of_sitemap_and_hreflang_while_translations_await_review(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.LocalizedRoutes::url('pricing', 'sr').'</loc>', $xml);
        $this->assertStringNotContainsString(LocalizedRoutes::url('pricing', 'en'), $xml);
        $this->assertStringNotContainsString('/en/', $xml);
        $this->assertStringNotContainsString('hreflang=', $xml, 'No alternates until the English version is indexable');

        $sr = $this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']));
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr));
        $this->assertSame([], $this->hreflangs($sr));

        $en = $this->get(LocalizedRoutes::url('locations.show', 'en', ['location' => 'big-fashion-pancevo']));
        $this->assertSame('noindex, nofollow', $this->robots($en));
        $this->assertSame(LocalizedRoutes::url('locations.show', 'en', ['location' => 'big-fashion-pancevo']), $this->canonical($en));
    }

    public function test_every_sitemap_url_is_a_live_indexable_page_canonical_to_itself(): void
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $this->assertNotFalse($xml);

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }
        $this->assertNotEmpty($locs);
        $this->assertSame(count($locs), count(array_unique($locs)), 'No URL may be listed twice');

        foreach ($locs as $loc) {
            $response = $this->get($loc);
            // A sitemap lists final URLs only: no redirects, no errors, no noindex, no canonical elsewhere.
            $response->assertStatus(200);
            $this->assertSame('index, follow, max-image-preview:large', $this->robots($response), "{$loc} is listed but not indexable");
            $this->assertSame($loc, $this->canonical($response), "{$loc} is listed but canonical points elsewhere");
        }
    }

    #[DataProvider('locales')]
    public function test_every_indexable_static_page_is_listed_in_the_sitemap(string $locale): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $url = LocalizedRoutes::url($key, $locale);
            $robots = $this->robots($this->get($url));

            if ($robots === 'index, follow, max-image-preview:large') {
                $this->assertStringContainsString("<loc>{$url}</loc>", $xml, "{$key} ({$locale}) is indexable but missing from the sitemap");
            } else {
                $this->assertStringNotContainsString("<loc>{$url}</loc>", $xml, "{$key} ({$locale}) is noindex but listed");
            }
        }
    }

    public function test_seeded_centar_gym_markup_holds_only_the_octagon_facts(): void
    {
        $url = LocalizedRoutes::url('locations.show', 'sr', ['location' => 'centar-pancevo']);
        $response = $this->get($url)->assertOk();

        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));
        $this->assertSame($url, $this->canonical($response));

        $gym = collect($this->jsonLd($response))->firstWhere('@type', 'ExerciseGym');
        $this->assertIsArray($gym);
        $this->assertSame('Fit Sport Centar', $gym['name']);
        $this->assertSame($url, $gym['url']);
        $this->assertSame('+381 64 58 08 173', $gym['telephone']);
        $this->assertSame('info@octagonpancevo.rs', $gym['email']);
        $this->assertSame([
            '@type' => 'PostalAddress',
            'streetAddress' => 'Zmaj Jove Jovanovića 2',
            'addressLocality' => 'Pančevo',
            'postalCode' => '26000',
            'addressCountry' => 'RS',
        ], $gym['address']);
        $this->assertSame(Location::query()->where('slug', 'centar-pancevo')->value('map_url'), $gym['hasMap']);
        $this->assertCount(7, $gym['openingHoursSpecification']);
        foreach ($gym['openingHoursSpecification'] as $spec) {
            $this->assertSame(['06:00', '23:00'], [$spec['opens'], $spec['closes']]);
        }
        foreach (['geo', 'aggregateRating', 'review', 'priceRange', 'foundingDate'] as $unverified) {
            $this->assertArrayNotHasKey($unverified, $gym, "ExerciseGym must not carry {$unverified}");
        }

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>'.$url.'</loc>', $xml);
    }

    public function test_unverified_clubs_are_noindex_unlisted_and_carry_no_business_markup(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (['nova-misa-pancevo'] as $slug) {
            foreach (['sr', 'en'] as $locale) {
                $url = LocalizedRoutes::url('locations.show', $locale, ['location' => $slug]);
                $response = $this->get($url)->assertOk();

                $this->assertSame('noindex, nofollow', $this->robots($response), "{$slug} {$locale}");
                $this->assertSame($url, $this->canonical($response));
                $this->assertSame([], $this->hreflangs($response));
                $this->assertSame([], $this->jsonLd($response), "{$slug} {$locale} must not carry structured data");
                $this->assertStringNotContainsString($url.'<', $xml);
            }
        }
    }

    public function test_seeded_old_cookie_policy_url_redirects_in_one_hop(): void
    {
        $response = $this->get('/politika-kolacica');

        $response->assertStatus(301);
        $response->assertRedirect(LocalizedRoutes::url('cookies', 'sr'));
        $this->get(LocalizedRoutes::url('cookies', 'sr'))->assertOk();
    }
}
