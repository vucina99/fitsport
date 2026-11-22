<?php

namespace Tests\Feature\Public;

use App\Http\Middleware\HandleRedirects;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\Redirect;
use App\Models\TrainingType;
use Illuminate\Http\Request;

/**
 * Regressions found by the SEO audit of the rendered HTML.
 */
class SeoRegressionTest extends PublicTestCase
{
    public function test_old_url_with_trailing_slash_redirects_in_a_single_hop(): void
    {
        Redirect::query()->create(['from_path' => '/politika-kolacica', 'to_path' => '/kolacici', 'status_code' => 301, 'is_active' => true]);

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

    public function test_verified_location_showing_demo_sessions_is_not_indexed(): void
    {
        config(['seo.allow_indexing' => true, 'fitsport.show_demo_content' => true]);
        $this->createPages();

        $location = Location::factory()->verified()->published()->approved()->create(['slug' => 'big-fashion-pancevo']);
        ClassSession::factory()->demo()->create([
            'location_id' => $location->id,
            'training_type_id' => TrainingType::factory()->published()->create()->id,
            'starts_at' => now()->startOfWeek()->addDays(2)->setTime(16, 0),
            'ends_at' => now()->startOfWeek()->addDays(2)->setTime(17, 0),
        ]);

        $html = $this->get('/lokacije/big-fashion-pancevo')->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($html));
    }

    public function test_verified_location_without_demo_content_stays_indexable(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();

        Location::factory()->verified()->published()->approved()->create(['slug' => 'big-fashion-pancevo']);

        $this->assertStringStartsWith('index', (string) $this->robots($this->get('/lokacije/big-fashion-pancevo')));
    }

    public function test_empty_listings_are_noindex_and_left_out_of_the_sitemap(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();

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
