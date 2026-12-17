<?php

namespace Tests\Feature\Public;

use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;

class SitemapRobotsTest extends PublicTestCase
{
    /**
     * @return list<string>
     */
    private function locs(string $xml): array
    {
        preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m);

        return array_map('html_entity_decode', $m[1]);
    }

    public function test_sitemap_lists_only_indexable_urls_with_alternates(): void
    {
        config(['seo.allow_indexing' => true, 'fitsport.show_demo_content' => true]);

        $this->createPages(overrides: [
            'privacy' => ['legal_draft' => true],
            'cookies' => ['legal_draft' => true],
            'equipment' => ['indexable' => false],
        ]);
        $this->createListingContent();
        // No partner confirmed yet: an empty listing stays out.
        $this->useContent('partners', []);

        $post = NewsPost::factory()->published()->approved()->indexable()->create(['slug' => ['sr' => 'prava-vest', 'en' => 'real-news']]);
        NewsPost::factory()->published()->approved()->demo()->indexable()->create(['slug' => ['sr' => 'demo-vest', 'en' => 'demo-news']]);
        NewsPost::factory()->draft()->indexable()->create(['slug' => ['sr' => 'nacrt-vest', 'en' => 'draft-news']]);
        NewsPost::factory()->scheduled(now()->addWeek())->indexable()->create(['slug' => ['sr' => 'buduca-vest', 'en' => 'future-news']]);
        // Published, but "indeksiranje" left off in the admin.
        NewsPost::factory()->published()->approved()->create(['slug' => ['sr' => 'obavestenje', 'en' => 'notice']]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));
        $xml = $response->getContent();
        $this->assertNotFalse(simplexml_load_string($xml), 'sitemap must be well-formed XML');

        $locs = $this->locs($xml);

        // indexable, approved pages: both languages
        $this->assertContains(LocalizedRoutes::url('home', 'sr'), $locs);
        $this->assertContains(LocalizedRoutes::url('home', 'en'), $locs);
        $this->assertContains(LocalizedRoutes::url('pricing', 'sr'), $locs);
        $this->assertContains(LocalizedRoutes::url('pricing', 'en'), $locs);

        $this->assertContains(LocalizedRoutes::url('gallery', 'sr'), $locs);
        $this->assertContains(LocalizedRoutes::url('gallery', 'en'), $locs);

        // legal drafts, empty listings and non-indexable pages: absent
        foreach (['privacy', 'cookies', 'partners', 'equipment'] as $key) {
            $this->assertNotContains(LocalizedRoutes::url($key, 'sr'), $locs, "{$key} must not be in the sitemap");
            $this->assertNotContains(LocalizedRoutes::url($key, 'en'), $locs, "{$key} must not be in the sitemap");
        }

        // clubs: verified only
        $this->assertContains(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']), $locs);
        $this->assertContains(LocalizedRoutes::url('locations.show', 'en', ['location' => 'centar-pancevo']), $locs);
        $this->assertStringNotContainsString('nova-misa-pancevo', $xml);

        // news: published real only
        $this->assertContains(LocalizedRoutes::url('news.show', 'sr', ['slug' => 'prava-vest']), $locs);
        $this->assertContains(LocalizedRoutes::url('news.show', 'en', ['slug' => 'real-news']), $locs);
        foreach (['demo-vest', 'demo-news', 'nacrt-vest', 'draft-news', 'buduca-vest', 'future-news', 'obavestenje', 'notice'] as $slug) {
            $this->assertStringNotContainsString($slug, $xml);
        }

        // reciprocal alternates for approved pairs
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="sr-RS" href="'.e(LocalizedRoutes::url('pricing', 'sr')).'"/>', $xml);
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="en" href="'.e(LocalizedRoutes::url('pricing', 'en')).'"/>', $xml);
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="x-default" href="'.e(LocalizedRoutes::url('pricing', 'sr')).'"/>', $xml);
        // no admin or private URLs
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertSame(count($locs), count(array_unique($locs)), 'no duplicate <loc> entries');
        $this->assertNotNull($post);
    }

    public function test_english_urls_wait_for_the_english_review(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages(approved: false);
        NewsPost::factory()->published()->approved()->indexable()->create(['slug' => ['sr' => 'vest', 'en' => 'news-post']]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $locs = $this->locs($xml);

        $this->assertContains(LocalizedRoutes::url('gallery', 'sr'), $locs);
        $this->assertNotContains(LocalizedRoutes::url('gallery', 'en'), $locs);
        $this->assertNotContains(LocalizedRoutes::url('locations.show', 'en', ['location' => 'big-fashion-pancevo']), $locs);
        // An SR-only entry carries no hreflang pointing to the English URL.
        $this->assertStringNotContainsString('href="'.e(LocalizedRoutes::url('gallery', 'en')).'"', $xml);
        // The switch covers news too, even with an approved translation (owner, 17.12.2026).
        $this->assertContains(LocalizedRoutes::url('news.show', 'sr', ['slug' => 'vest']), $locs);
        $this->assertNotContains(LocalizedRoutes::url('news.show', 'en', ['slug' => 'news-post']), $locs);
        $this->assertStringNotContainsString('hreflang="en"', $xml);
    }

    public function test_pages_and_clubs_carry_the_content_date_and_posts_their_own(): void
    {
        config(['seo.allow_indexing' => true, 'seo.content_updated_at' => '2026-12-13']);
        $this->createPages();
        NewsPost::factory()->published()->approved()->indexable()->create([
            'slug' => ['sr' => 'nova-vest', 'en' => 'new-post'],
            'updated_at' => '2026-12-01 09:00:00',
        ]);

        $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $this->assertNotFalse($sitemap);

        $lastmod = [];
        foreach ($sitemap->url as $url) {
            $lastmod[(string) $url->loc] = (string) $url->lastmod;
        }

        $this->assertSame('2026-12-13', $lastmod[LocalizedRoutes::url('home', 'sr')]);
        $this->assertSame('2026-12-13', $lastmod[LocalizedRoutes::url('pricing', 'en')]);
        $this->assertSame('2026-12-13', $lastmod[LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo'])]);
        $this->assertSame('2026-12-01', $lastmod[LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-vest'])]);
        $this->assertNotContains('', $lastmod, 'every <url> has a lastmod');
    }

    public function test_sitemap_is_an_empty_urlset_when_indexing_is_off(): void
    {
        $this->createPages();

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $xml = $response->getContent();
        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringNotContainsString('<url>', $xml);
        $this->assertSame([], $this->locs($xml));
    }

    public function test_complaints_and_contact_messages_never_appear_in_the_sitemap(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        $complaint = Complaint::factory()->create(['reference' => 'FS-2611-ZZZZ', 'subject' => 'Tajna tema prigovora', 'email' => 'zalba@example.test']);
        ContactMessage::factory()->create(['email' => 'poruka@example.test', 'subject' => 'Privatna poruka']);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach ([$complaint->reference, 'Tajna tema prigovora', 'zalba@example.test', 'poruka@example.test', 'Privatna poruka'] as $needle) {
            $this->assertStringNotContainsString($needle, $xml);
        }
    }

    public function test_real_sitemap_lists_only_the_pages_the_owner_wants_indexed(): void
    {
        config(['seo.allow_indexing' => true]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('big-fashion-pancevo', $xml);
        // Centar is verified from the Octagon site; only its Serbian URL is listed while English awaits review.
        $this->assertStringContainsString(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'centar-pancevo']).'</loc>', $xml);
        $this->assertStringNotContainsString(LocalizedRoutes::url('locations.show', 'en', ['location' => 'centar-pancevo']), $xml);
        $this->assertStringNotContainsString('nova-misa', $xml);
        $this->assertStringNotContainsString('zagrebacka', $xml);
        $this->assertStringNotContainsString('uslovi-koriscenja', $xml);

        // Owner, 11-12.12.2026: home, prices, One Pass, contact and two clubs (plus news posts) only.
        preg_match_all('#<loc>([^<]+)</loc>#', $xml, $matches);
        $this->assertSame([
            LocalizedRoutes::url('home', 'sr'),
            LocalizedRoutes::url('pricing', 'sr'),
            LocalizedRoutes::url('one-pass', 'sr'),
            LocalizedRoutes::url('contact', 'sr'),
            LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']),
            LocalizedRoutes::url('locations.show', 'sr', ['location' => 'centar-pancevo']),
        ], $matches[1]);
    }

    public function test_robots_txt_disallows_everything_when_indexing_is_off(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString("User-agent: *\nDisallow: /\n", $response->getContent());
        $this->assertStringNotContainsString('Sitemap:', $response->getContent());
    }

    public function test_robots_txt_allows_site_blocks_admin_and_points_to_sitemap_when_indexing_is_on(): void
    {
        config(['seo.allow_indexing' => true]);

        $body = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertDoesNotMatchRegularExpression('#^Disallow: /\s*$#m', $body);
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $body);
    }
}
