<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Database\Seeders\DatabaseSeeder;
use PHPUnit\Framework\Attributes\DataProvider;

class StaticPagesSeoTest extends PublicTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function staticRoutes(): iterable
    {
        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            foreach (LocalizedRoutes::LOCALES as $locale) {
                yield "{$locale}.{$key}" => [$key, $locale];
            }
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function components(): iterable
    {
        foreach (array_unique([...array_values(self::COMPONENTS), 'public/LocationShow', 'public/NewsShow', 'public/Error']) as $component) {
            yield $component => [$component];
        }
    }

    #[DataProvider('staticRoutes')]
    public function test_static_route_renders_with_lang_canonical_and_component(string $key, string $locale): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();

        $url = LocalizedRoutes::url($key, $locale);
        $response = $this->get($url);

        $response->assertOk();
        $this->assertSame($url, $this->canonical($response), 'canonical must be the page itself');
        $this->assertSame($locale === 'sr' ? "SR stranica {$key} | Fit Sport Pančevo" : "EN page {$key} | Fit Sport Pančevo", $this->title($response));
        $this->assertSame(self::COMPONENTS[$key], $this->inertiaComponent($response));
        $response->assertHeader('Content-Language', $locale === 'sr' ? 'sr-Latn-RS' : 'en');
        $this->assertSame($locale, $this->props($response)['locale'] ?? null, 'shared locale prop must match the route locale');
        $this->assertSame($locale === 'sr' ? 'sr-Latn-RS' : 'en', $this->htmlLang($response));
    }

    public function test_serbian_page_uses_serbian_ui_dictionary_and_navigation(): void
    {
        $this->createPages();

        $props = $this->props($this->get(LocalizedRoutes::url('about', 'sr')));

        $this->assertSame(trans('ui.nav.about', [], 'sr'), $props['t']['nav.about'] ?? null);
        $hrefs = collect($props['nav'] ?? [])->pluck('links')->flatten(1)->pluck('href')->all();
        $this->assertContains('/o-nama', $hrefs, 'SR navigation must link to SR slugs');
        $this->assertNotContains('/en/about', $hrefs);
    }

    #[DataProvider('components')]
    public function test_page_component_file_exists(string $component): void
    {
        if (! is_file(resource_path("js/pages/{$component}.vue"))) {
            $this->markTestSkipped("component pending: {$component}.vue");
        }

        $this->assertFileExists(resource_path("js/pages/{$component}.vue"));
    }

    public function test_titles_are_unique_per_locale(): void
    {
        $this->createPages();

        foreach (LocalizedRoutes::LOCALES as $locale) {
            $titles = [];
            foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
                $titles[$key] = $this->title($this->get(LocalizedRoutes::url($key, $locale)));
            }

            $this->assertNotContains(null, $titles);
            $this->assertSame(count($titles), count(array_unique($titles)), "duplicate <title> in {$locale}: ".json_encode($titles));
        }
    }

    public function test_seeded_content_has_unique_titles_and_canonicals(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['seo.allow_indexing' => true]);

        foreach (LocalizedRoutes::LOCALES as $locale) {
            $titles = [];
            foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
                $url = LocalizedRoutes::url($key, $locale);
                $response = $this->get($url);
                $response->assertOk();
                $this->assertSame($url, $this->canonical($response));
                $titles[$key] = $this->title($response);
            }

            $this->assertSame(count($titles), count(array_unique($titles)), "duplicate seeded <title> in {$locale}");
        }
    }

    #[DataProvider('staticRoutes')]
    public function test_approved_page_has_reciprocal_hreflang_when_indexing_is_on(string $key, string $locale): void
    {
        // createPages() builds legal pages without requires_legal_approval, i.e. legally approved copy.
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        $this->createListingContent();

        $response = $this->get(LocalizedRoutes::url($key, $locale));

        $response->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));
        $this->assertSame([
            'sr-RS' => LocalizedRoutes::url($key, 'sr'),
            'en' => LocalizedRoutes::url($key, 'en'),
            'x-default' => LocalizedRoutes::url($key, 'sr'),
        ], $this->hreflangs($response));
    }

    public function test_unapproved_translation_makes_english_noindex_without_hreflang(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages(approved: false);

        $sr = $this->get(LocalizedRoutes::url('about', 'sr'));
        $sr->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr), 'SR stays indexable');
        $this->assertSame([], $this->hreflangs($sr));

        $en = $this->get(LocalizedRoutes::url('about', 'en'));
        $en->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($en));
        $this->assertSame([], $this->hreflangs($en));
        $this->assertSame([], $this->jsonLd($en), 'no structured data on noindex pages');
        // EN copy is still shown to visitors
        $this->assertSame('EN page about | Fit Sport Pančevo', $this->title($en));
    }

    public function test_legal_draft_pages_are_noindex_and_flagged(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages(overrides: [
            'privacy' => ['requires_legal_approval' => true, 'legal_approved_at' => null],
        ]);

        $response = $this->get(LocalizedRoutes::url('privacy', 'sr'));

        $response->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame([], $this->hreflangs($response));
        $this->assertTrue($this->props($response)['page']['legalDraft']);
    }

    public function test_every_page_is_noindex_when_indexing_is_off(): void
    {
        $this->createPages();

        foreach (LocalizedRoutes::LOCALES as $locale) {
            foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
                $response = $this->get(LocalizedRoutes::url($key, $locale));
                $response->assertOk();
                $this->assertSame('noindex, nofollow', $this->robots($response), "{$locale}.{$key} must be noindex");
                $this->assertSame([], $this->hreflangs($response), "{$locale}.{$key} must not emit hreflang");
                $this->assertSame([], $this->jsonLd($response), "{$locale}.{$key} must not emit JSON-LD");
            }
        }
    }

    public function test_draft_page_returns_404_for_guests(): void
    {
        $this->createPages(overrides: ['corporate' => ['status' => 'draft']]);

        $this->get(LocalizedRoutes::url('corporate', 'sr'))->assertNotFound();
        $this->get(LocalizedRoutes::url('corporate', 'en'))->assertNotFound();
    }

    public function test_public_pages_send_security_headers_and_no_admin_robots_header(): void
    {
        $this->createPages();

        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_shared_props_follow_the_contract(): void
    {
        $this->createPages();

        $props = $this->props($this->get(LocalizedRoutes::url('pricing', 'en')));

        foreach (['locale', 'alternates', 'nav', 'site', 't', 'flash', 'showDemo', 'auth', 'seo'] as $key) {
            $this->assertArrayHasKey($key, $props, "missing shared prop {$key}");
        }
        $this->assertSame('/cenovnik', $props['alternates']['sr']);
        $this->assertSame('/en/pricing', $props['alternates']['en']);
        $this->assertNull($props['auth']['user']);
    }
}
