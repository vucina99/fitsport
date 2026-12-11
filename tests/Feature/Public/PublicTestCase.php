<?php

namespace Tests\Feature\Public;

use App\Content\ContentFiles;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Shared setup and raw-HTML head helpers for public HTTP tests.
 *
 * Pages render the real site content from resources/content unless a test
 * replaces one of its files with useContent().
 *
 * The SEO head is rendered by the Blade root view from the `seo` prop, so these
 * helpers assert on the plain HTML string a crawler receives.
 */
abstract class PublicTestCase extends TestCase
{
    use RefreshDatabase;

    /** Inertia component per static page key. */
    protected const COMPONENTS = [
        'home' => 'public/Home',
        'about' => 'public/About',
        'locations' => 'public/Locations',
        'pricing' => 'public/Pricing',
        'one-pass' => 'public/OnePass',
        'trainings' => 'public/Trainings',
        'schedule' => 'public/Schedule',
        'equipment' => 'public/Equipment',
        'gallery' => 'public/Gallery',
        'corporate' => 'public/Corporate',
        'partners' => 'public/Partners',
        'faq' => 'public/Faq',
        'news' => 'public/News',
        'contact' => 'public/Contact',
        'feedback' => 'public/Feedback',
        'privacy' => 'public/Legal',
        'cookies' => 'public/Legal',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Vite is disabled globally in Tests\TestCase; SSR needs the Node server, out of scope here.
        config([
            'inertia.ssr.enabled' => false,
            'seo.allow_indexing' => false,
            'fitsport.show_demo_content' => false,
            'seo.english_approved' => false,
            'fitsport.notifications.contact_email' => null,
            'fitsport.notifications.complaint_email' => null,
        ]);
    }

    /** Replace one resources/content file for this test. */
    protected function useContent(string $file, array $content): void
    {
        app(ContentFiles::class)->set($file, $content);
    }

    /**
     * Page copy with a unique, predictable SEO title per static page key.
     * $approved switches the English pages into the index (seo.english_approved).
     *
     * @param  array<string, array<string, mixed>>  $overrides  fields per page key (indexable, legal_draft, ...)
     * @return array<string, array<string, mixed>>
     */
    protected function createPages(bool $approved = true, array $overrides = []): array
    {
        config(['seo.english_approved' => $approved]);
        $pages = [];

        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $pages[$key] = [
                'title' => ['sr' => "Naslov {$key}", 'en' => "Title {$key}"],
                'lead' => ['sr' => "Uvod za {$key}", 'en' => "Lead for {$key}"],
                'body' => null,
                'seo_title' => ['sr' => "SR stranica {$key}", 'en' => "EN page {$key}"],
                'seo_description' => ['sr' => "SR opis {$key}", 'en' => "EN description {$key}"],
                ...($overrides[$key] ?? []),
            ];
        }

        $this->useContent('pages', $pages);

        return $pages;
    }

    /**
     * Something real on every listing page, so news and partners count as having
     * content (empty listings are noindex by design). The gallery always has the
     * club photos.
     */
    protected function createListingContent(): void
    {
        NewsPost::factory()->published()->approved()->create();
        $this->useContent('partners', [[
            'name' => 'Partner',
            'url' => 'https://partner.example',
            'description' => ['sr' => 'Opis partnera.', 'en' => 'About the partner.'],
            'benefit' => null,
        ]]);
    }

    protected function title(TestResponse $response): ?string
    {
        return preg_match('#<title[^>]*>(.*?)</title>#s', $response->getContent(), $m) ? html_entity_decode($m[1]) : null;
    }

    protected function robots(TestResponse $response): ?string
    {
        return preg_match('#<meta name="robots" content="([^"]*)"#', $response->getContent(), $m) ? $m[1] : null;
    }

    protected function canonical(TestResponse $response): ?string
    {
        return preg_match('#<link rel="canonical" href="([^"]*)"#', $response->getContent(), $m) ? html_entity_decode($m[1]) : null;
    }

    protected function htmlLang(TestResponse $response): ?string
    {
        return preg_match('#<html lang="([^"]*)"#', $response->getContent(), $m) ? $m[1] : null;
    }

    /**
     * @return array<string, string> hreflang => href
     */
    protected function hreflangs(TestResponse $response): array
    {
        preg_match_all('#<link rel="alternate" hreflang="([^"]+)" href="([^"]+)"#', $response->getContent(), $m, PREG_SET_ORDER);

        $out = [];
        foreach ($m as $match) {
            $out[$match[1]] = html_entity_decode($match[2]);
        }

        return $out;
    }

    /**
     * Decoded JSON-LD blocks from the raw HTML head.
     *
     * @return list<array<string, mixed>>
     */
    protected function jsonLd(TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $response->getContent(), $m);

        return array_values(array_map(fn (string $json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]));
    }

    /**
     * @return list<string>
     */
    protected function jsonLdTypes(TestResponse $response): array
    {
        return array_map(fn (array $schema) => (string) ($schema['@type'] ?? ''), $this->jsonLd($response));
    }

    /** Inertia component name, read from the root view data (no file-existence check). */
    protected function inertiaComponent(TestResponse $response): ?string
    {
        $page = $response->viewData('page');

        return is_array($page) ? ($page['component'] ?? null) : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function props(TestResponse $response): array
    {
        $page = $response->viewData('page');

        return is_array($page) ? ($page['props'] ?? []) : [];
    }
}
