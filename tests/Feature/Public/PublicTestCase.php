<?php

namespace Tests\Feature\Public;

use App\Enums\TranslationStatus;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Partner;
use App\Support\LocalizedRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Shared setup and raw-HTML head helpers for public HTTP tests.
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
        'terms' => 'public/Legal',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Vite is disabled globally in Tests\TestCase; SSR needs the Node server, out of scope here.
        config([
            'inertia.ssr.enabled' => false,
            'seo.allow_indexing' => false,
            'fitsport.show_demo_content' => false,
            'fitsport.demo_preview_requires_auth' => true,
            'fitsport.notifications.contact_email' => null,
            'fitsport.notifications.complaint_email' => null,
        ]);
    }

    /**
     * One published page record per static page key, each with a unique SEO title.
     *
     * @param  array<string, array<string, mixed>>  $overrides  attributes per page key
     * @return Collection<string, Page>
     */
    protected function createPages(bool $approved = true, array $overrides = []): Collection
    {
        $pages = collect();

        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $pages[$key] = Page::factory()->published()->create([
                'key' => $key,
                'title' => ['sr' => "Naslov {$key}", 'en' => "Title {$key}"],
                'lead' => ['sr' => "Uvod za {$key}", 'en' => "Lead for {$key}"],
                'seo_title' => ['sr' => "SR stranica {$key}", 'en' => "EN page {$key}"],
                'seo_description' => ['sr' => "SR opis {$key}", 'en' => "EN description {$key}"],
                'translation_status' => $approved ? TranslationStatus::Approved : TranslationStatus::NeedsReview,
                ...($overrides[$key] ?? []),
            ]);
        }

        return $pages;
    }

    /**
     * One real (non-demo) published item for each listing page, so news, partners and
     * gallery count as having content (empty listings are noindex by design).
     */
    protected function createListingContent(): void
    {
        NewsPost::factory()->published()->approved()->create();
        Partner::factory()->published()->approved()->create();
        Media::factory()->create();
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
