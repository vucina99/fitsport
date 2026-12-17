<?php

namespace Tests\Feature\Public;

use App\Content\Gallery;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;

/**
 * The owner's SEO focus (11.12.2026): the home page ("teretana Pančevo", "Fit Sport"), the
 * Big Fashion and Centar pages, One Pass, contact and the news posts are indexed; every
 * other public page is noindex but keeps its links followed.
 */
class SeoFocusTest extends PublicTestCase
{
    // The price list joined on 12.12.2026 ("cene teretana Pančevo").
    private const INDEXED_PAGES = ['home', 'pricing', 'one-pass', 'contact'];

    private const INDEXED_CLUBS = ['big-fashion-pancevo', 'centar-pancevo'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['seo.allow_indexing' => true]);
    }

    public function test_only_the_chosen_pages_are_indexed_and_the_rest_keep_their_links_followed(): void
    {
        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $robots = $this->robots($this->get(LocalizedRoutes::url($key, 'sr'))->assertOk());

            if (in_array($key, self::INDEXED_PAGES, true)) {
                $this->assertSame('index, follow, max-image-preview:large', $robots, "{$key} must be indexed");
            } else {
                $this->assertSame('noindex', $robots, "{$key} must be noindex without nofollow");
            }
        }

        foreach (['big-fashion-pancevo', 'centar-pancevo', 'nova-misa-pancevo'] as $slug) {
            $robots = $this->robots($this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => $slug]))->assertOk());
            $expected = in_array($slug, self::INDEXED_CLUBS, true) ? 'index, follow, max-image-preview:large' : 'noindex, nofollow';
            $this->assertSame($expected, $robots, $slug);
        }
    }

    public function test_english_is_out_of_the_index_by_default_so_google_shows_serbian(): void
    {
        // Owner, 17.12.2026: the English pages were shown in results instead of the Serbian ones.
        $this->assertFalse((require config_path('seo.php'))['english_approved']);
        config(['seo.english_approved' => false]);

        foreach (self::INDEXED_PAGES as $key) {
            $sr = $this->get(LocalizedRoutes::url($key, 'sr'))->assertOk();
            $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr), "sr {$key}");
            $this->assertSame([], $this->hreflangs($sr), "sr {$key}");

            $en = $this->get(LocalizedRoutes::url($key, 'en'))->assertOk();
            $this->assertSame('noindex', $this->robots($en), "en {$key}");
            $this->assertSame([], $this->hreflangs($en), "en {$key}");
        }

        foreach (self::INDEXED_CLUBS as $slug) {
            $en = $this->get(LocalizedRoutes::url('locations.show', 'en', ['location' => $slug]))->assertOk();
            $this->assertSame('noindex', $this->robots($en), "en {$slug}");
        }

        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>'.LocalizedRoutes::url('pricing', 'sr').'</loc>', $xml);
        $this->assertStringNotContainsString('/en', $xml);

        // English is not hidden with robots.txt: Google has to crawl the pages to see their noindex.
        $this->assertStringNotContainsString('/en', $this->get('/robots.txt')->getContent());
    }

    public function test_english_versions_of_the_chosen_pages_are_indexed_with_hreflang_when_switched_on(): void
    {
        config(['seo.english_approved' => true]);

        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $response = $this->get(LocalizedRoutes::url($key, 'en'))->assertOk();
            if (in_array($key, self::INDEXED_PAGES, true)) {
                $this->assertSame('index, follow, max-image-preview:large', $this->robots($response), "en {$key}");
                $this->assertSame([
                    'sr-RS' => LocalizedRoutes::url($key, 'sr'),
                    'en' => LocalizedRoutes::url($key, 'en'),
                    'x-default' => LocalizedRoutes::url($key, 'sr'),
                ], $this->hreflangs($response), "en {$key}");
            } else {
                $this->assertSame('noindex', $this->robots($response), "en {$key}");
            }
        }

        foreach (self::INDEXED_CLUBS as $slug) {
            $response = $this->get(LocalizedRoutes::url('locations.show', 'en', ['location' => $slug]))->assertOk();
            $this->assertSame('index, follow, max-image-preview:large', $this->robots($response), "en {$slug}");
        }

        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<loc>'.LocalizedRoutes::url('pricing', 'en').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.LocalizedRoutes::url('locations.show', 'en', ['location' => 'centar-pancevo']).'</loc>', $xml);
        $this->assertStringContainsString('hreflang="en" href="'.LocalizedRoutes::url('one-pass', 'en').'"', $xml);
        $this->assertStringNotContainsString(LocalizedRoutes::url('faq', 'en'), $xml);
    }

    public function test_news_posts_are_indexed_while_the_listing_is_not(): void
    {
        $post = NewsPost::factory()->published()->approved()->indexable()->create([
            'slug' => ['sr' => 'novi-termini', 'en' => 'new-times'],
            'title' => ['sr' => 'Novi termini za Tae Bo', 'en' => 'New Tae Bo times'],
        ]);

        $show = $this->get(LocalizedRoutes::url('news.show', 'sr', ['slug' => 'novi-termini']))->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($show));

        $article = collect($this->jsonLd($show))->firstWhere('@type', 'NewsArticle');
        $this->assertSame(['@type' => 'Organization', 'name' => 'Fit Sport Pančevo', 'url' => url('/')], $article['author']);
        $this->assertSame(url('/').'/#organization', $article['publisher']['@id']);

        $listing = $this->get(LocalizedRoutes::url('news', 'sr'))->assertOk();
        $this->assertSame('noindex', $this->robots($listing));
        $this->assertStringContainsString('novi-termini', $this->get('/sitemap.xml')->getContent(), 'posts are found through the sitemap');
        $this->assertNotNull($post->fresh());
    }

    public function test_home_declares_the_site_name_and_the_brand_spellings(): void
    {
        $response = $this->get(LocalizedRoutes::url('home', 'sr'))->assertOk();
        $schemas = collect($this->jsonLd($response));

        $website = $schemas->firstWhere('@type', 'WebSite');
        $this->assertSame('Fit Sport Pančevo', $website['name']);
        $this->assertSame(url('/').'/', $website['url']);
        $this->assertSame(['Fit Sport', 'FitSport'], array_slice($website['alternateName'], 0, 2));

        // Google: the Organization uses the same name and alternate names as the site name.
        $organization = $schemas->firstWhere('@type', 'Organization');
        $this->assertSame($website['name'], $organization['name']);
        $this->assertSame($website['alternateName'], $organization['alternateName']);
        $this->assertSame($organization['@id'], $website['publisher']['@id']);

        // og:site_name and the title carry the same brand.
        $this->assertStringContainsString('content="Fit Sport Pančevo"', $response->getContent());
        $this->assertStringContainsString('Teretana Pančevo', (string) $this->title($response));
        $this->assertStringContainsString('Fit Sport', (string) $this->title($response));
    }

    public function test_indexed_pages_share_photos_of_the_gyms(): void
    {
        $home = $this->get(LocalizedRoutes::url('home', 'sr'))->getContent();
        $this->assertStringContainsString('img/og/fitsport-pancevo-og.jpg', $home);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $home);

        foreach (['big-fashion-pancevo' => 'fit-sport-big-fashion', 'centar-pancevo' => 'fit-sport-centar'] as $slug => $file) {
            $html = $this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => $slug]))->getContent();
            $this->assertStringContainsString("img/og/{$file}-og.jpg", $html);
            foreach (['og', '16x9', '4x3', '1x1'] as $variant) {
                $this->assertFileExists(public_path("img/og/{$file}-{$variant}.jpg"));
            }
        }

        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('img/og/fitsport-pancevo-og.jpg')), 0, 2));
        $this->assertSame([1200, 675], array_slice(getimagesize(public_path('img/og/fit-sport-centar-16x9.jpg')), 0, 2));
    }

    public function test_gym_photos_have_descriptive_file_names(): void
    {
        foreach (self::INDEXED_CLUBS as $slug) {
            $prefix = $slug === 'centar-pancevo' ? 'centar-' : 'big-fashion-';
            foreach (app(Gallery::class)->photos($slug) as $photo) {
                $this->assertStringStartsWith($prefix, $photo->name);
                $this->assertDoesNotMatchRegularExpression('/^(img|dsc|photo)[_-]?\d/i', substr($photo->name, strlen($prefix)));
                $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $photo->name);
                $this->assertFileExists(public_path($photo->path()));
            }
        }
    }

    public function test_the_404_page_is_branded_noindex_and_points_to_the_gyms(): void
    {
        $response = $this->get('/ova-stranica-ne-postoji');

        $response->assertNotFound();
        $this->assertSame('public/Error', $this->inertiaComponent($response));
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame('Ova stranica je preskočila trening | Fit Sport Pančevo', $this->title($response));
        $this->assertCount(3, $this->props($response)['site']['locations']);
    }
}
