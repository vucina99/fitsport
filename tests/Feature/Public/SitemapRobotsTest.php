<?php

namespace Tests\Feature\Public;

use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Location;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use Database\Seeders\DatabaseSeeder;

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
            'privacy' => ['requires_legal_approval' => true, 'legal_approved_at' => null],
            'cookies' => ['requires_legal_approval' => true, 'legal_approved_at' => null],
            'gallery' => ['translation_status' => 'needs_review'],
            'partners' => ['status' => 'draft'],
            'equipment' => ['is_indexable' => false],
        ]);
        $this->createListingContent();

        $real = Location::factory()->verified()->approved()->create(['slug' => 'big-fashion-pancevo']);
        $demo = Location::factory()->demo()->create(['slug' => 'nova-misa-pancevo']);
        $unverified = Location::factory()->published()->create(['slug' => 'neproverena', 'is_verified' => false]);

        $post = NewsPost::factory()->published()->approved()->create(['slug' => ['sr' => 'prava-vest', 'en' => 'real-news']]);
        NewsPost::factory()->published()->approved()->demo()->create(['slug' => ['sr' => 'demo-vest', 'en' => 'demo-news']]);
        NewsPost::factory()->draft()->create(['slug' => ['sr' => 'nacrt-vest', 'en' => 'draft-news']]);
        NewsPost::factory()->scheduled(now()->addWeek())->create(['slug' => ['sr' => 'buduca-vest', 'en' => 'future-news']]);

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

        // translation not approved: SR only
        $this->assertContains(LocalizedRoutes::url('gallery', 'sr'), $locs);
        $this->assertNotContains(LocalizedRoutes::url('gallery', 'en'), $locs);

        // legal drafts, draft and non-indexable pages: absent
        foreach (['privacy', 'cookies', 'partners', 'equipment'] as $key) {
            $this->assertNotContains(LocalizedRoutes::url($key, 'sr'), $locs, "{$key} must not be in the sitemap");
            $this->assertNotContains(LocalizedRoutes::url($key, 'en'), $locs, "{$key} must not be in the sitemap");
        }

        // locations: verified real only
        $this->assertContains(LocalizedRoutes::url('locations.show', 'sr', ['location' => $real->slug]), $locs);
        $this->assertStringNotContainsString($demo->slug, $xml);
        $this->assertStringNotContainsString($unverified->slug, $xml);

        // news: published real only
        $this->assertContains(LocalizedRoutes::url('news.show', 'sr', ['slug' => 'prava-vest']), $locs);
        $this->assertContains(LocalizedRoutes::url('news.show', 'en', ['slug' => 'real-news']), $locs);
        foreach (['demo-vest', 'demo-news', 'nacrt-vest', 'draft-news', 'buduca-vest', 'future-news'] as $slug) {
            $this->assertStringNotContainsString($slug, $xml);
        }

        // reciprocal alternates for approved pairs
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="sr-RS" href="'.e(LocalizedRoutes::url('pricing', 'sr')).'"/>', $xml);
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="en" href="'.e(LocalizedRoutes::url('pricing', 'en')).'"/>', $xml);
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="x-default" href="'.e(LocalizedRoutes::url('pricing', 'sr')).'"/>', $xml);
        // SR-only entry carries no hreflang pointing to the unapproved English URL
        $this->assertStringNotContainsString('href="'.e(LocalizedRoutes::url('gallery', 'en')).'"', $xml);

        // no admin or private URLs
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertSame(count($locs), count(array_unique($locs)), 'no duplicate <loc> entries');
        $this->assertNotNull($post);
    }

    public function test_sitemap_is_an_empty_urlset_when_indexing_is_off(): void
    {
        $this->createPages();
        Location::factory()->verified()->approved()->create();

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

    public function test_seeded_sitemap_excludes_unverified_locations_and_lists_approved_legal_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['seo.allow_indexing' => true]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('big-fashion-pancevo', $xml);
        // Centar is verified from the Octagon site; only its Serbian URL is listed while English awaits review.
        $this->assertStringContainsString(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'centar-pancevo']).'</loc>', $xml);
        $this->assertStringNotContainsString(LocalizedRoutes::url('locations.show', 'en', ['location' => 'centar-pancevo']), $xml);
        $this->assertStringNotContainsString('nova-misa', $xml);
        $this->assertStringNotContainsString('zagrebacka', $xml);
        // Legal texts are approved for publication, so they are listed; the dropped terms page is not.
        $this->assertStringContainsString(LocalizedRoutes::url('privacy', 'sr').'</loc>', $xml);
        $this->assertStringNotContainsString('uslovi-koriscenja', $xml);
        $this->assertStringContainsString(LocalizedRoutes::url('cookies', 'sr').'</loc>', $xml);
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
