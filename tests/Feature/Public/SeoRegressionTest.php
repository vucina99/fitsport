<?php

namespace Tests\Feature\Public;

use App\Http\Middleware\HandleRedirects;
use Illuminate\Http\Request;

/**
 * Regressions found by the SEO audit of the rendered HTML.
 */
class SeoRegressionTest extends PublicTestCase
{
    public function test_old_url_with_trailing_slash_redirects_in_a_single_hop(): void
    {
        $response = $this->app->make(HandleRedirects::class)
            ->handle(Request::create('/politika-kolacica/', 'GET'), fn () => response('next'));

        $this->assertSame(301, $response->getStatusCode());
        $this->assertStringEndsWith('/kolacici', (string) $response->headers->get('Location'));
    }

    public function test_language_switch_links_on_legal_pages_have_no_route_defaults(): void
    {
        $this->createPages();

        $alternates = $this->props($this->get('/politika-privatnosti'))['alternates'];

        $this->assertSame('/en/privacy-policy', $alternates['en']);
        $this->assertSame('/politika-privatnosti', $alternates['sr']);
    }

    public function test_club_showing_demo_prices_is_not_indexed(): void
    {
        config(['seo.allow_indexing' => true, 'fitsport.show_demo_content' => true]);
        // A verified club whose prices are still samples (as if it were not verified yet).
        $clubs = require resource_path('content/clubs.php');
        $misa = array_search('nova-misa-pancevo', array_column($clubs, 'slug'), true);
        $clubs[$misa]['verified'] = true;
        $clubs[$misa]['indexable'] = true;
        $this->useContent('clubs', $clubs);
        $this->useContent('pricing', ['categories' => [['slug' => 'clanarine', 'name' => ['sr' => 'Članarine', 'en' => 'Memberships']]], 'plans' => []]);

        $this->assertStringStartsWith('index', (string) $this->robots($this->get('/lokacije/nova-misa-pancevo')));

        $clubs[$misa]['verified'] = false;
        $this->useContent('clubs', $clubs);
        $this->useContent('pricing', require resource_path('content/pricing.php'));
        $this->assertSame('noindex, nofollow', $this->robots($this->get('/lokacije/nova-misa-pancevo')));
    }

    public function test_verified_club_without_demo_content_stays_indexable(): void
    {
        config(['seo.allow_indexing' => true]);

        $this->assertStringStartsWith('index', (string) $this->robots($this->get('/lokacije/big-fashion-pancevo')));
    }

    public function test_empty_listings_are_noindex_and_left_out_of_the_sitemap(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        $this->useContent('gallery', []);
        $this->useContent('partners', []);

        $this->assertSame('noindex, nofollow', $this->robots($this->get('/novosti')));
        $this->assertSame('noindex, nofollow', $this->robots($this->get('/partneri')));
        $this->assertSame('noindex, nofollow', $this->robots($this->get('/galerija')));

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('/novosti<', $sitemap);
        $this->assertStringNotContainsString('/partneri<', $sitemap);
        $this->assertStringNotContainsString('/galerija<', $sitemap);
        $this->assertStringContainsString('/cenovnik<', $sitemap);
    }
}
