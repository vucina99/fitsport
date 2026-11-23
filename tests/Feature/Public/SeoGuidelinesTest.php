<?php

namespace Tests\Feature\Public;

use App\Models\Location;
use App\Models\Media;
use App\Models\Redirect;
use App\Support\FontPreloads;
use App\Support\LocalizedRoutes;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;

/**
 * Fixes from the audit against Google Search Central (Search Essentials, SEO Starter Guide,
 * link best practices, canonicalization, redirects, page experience).
 */
class SeoGuidelinesTest extends PublicTestCase
{
    private ?string $publicPath = null;

    protected function tearDown(): void
    {
        if ($this->publicPath !== null) {
            File::deleteDirectory($this->publicPath);
        }

        parent::tearDown();
    }

    // Page experience: font preloads must point at real files.

    public function test_font_preloads_never_render_an_empty_href(): void
    {
        $this->createPages();

        // Vite is faked in tests (asset() returns ""), the same situation as a broken manifest.
        $html = $this->get(LocalizedRoutes::url('pricing', 'sr'))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('#<link rel="preload" as="font"[^>]*href=""#', $html);
    }

    public function test_font_preloads_resolve_hashed_files_from_the_vite_manifest(): void
    {
        $this->withVite();
        $this->fakeBuild([
            FontPreloads::FILES[0] => ['file' => 'assets/archivo-latin-AAA.woff2', 'src' => FontPreloads::FILES[0]],
            FontPreloads::FILES[1] => ['file' => 'assets/archivo-latin-ext-BBB.woff2', 'src' => FontPreloads::FILES[1]],
            FontPreloads::FILES[2] => ['file' => 'assets/michroma-latin-CCC.woff2', 'src' => FontPreloads::FILES[2]],
        ]);

        $this->assertSame([
            url('build/assets/archivo-latin-AAA.woff2'),
            url('build/assets/archivo-latin-ext-BBB.woff2'),
            url('build/assets/michroma-latin-CCC.woff2'),
        ], $this->app->make(FontPreloads::class)->urls());
    }

    public function test_a_font_missing_from_the_manifest_is_skipped_instead_of_failing_the_page(): void
    {
        $this->withVite();
        $this->fakeBuild([
            FontPreloads::FILES[0] => ['file' => 'assets/archivo-latin-AAA.woff2', 'src' => FontPreloads::FILES[0]],
        ]);

        $this->assertSame([url('build/assets/archivo-latin-AAA.woff2')], $this->app->make(FontPreloads::class)->urls());

        File::delete($this->publicPath.'/build/manifest.json');
        $this->app->usePublicPath($this->publicPath.'/elsewhere');
        $this->assertSame([], $this->app->make(FontPreloads::class)->urls(), 'No manifest at all: no preloads, no exception');
    }

    // Open Graph: site name and the other language when it is indexable.

    public function test_open_graph_names_the_site_and_the_alternate_locale_only_when_hreflang_exists(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();

        $sr = $this->get(LocalizedRoutes::url('pricing', 'sr'))->getContent();
        $this->assertStringContainsString('<meta property="og:site_name" content="Fit Sport Pančevo"', $sr);
        $this->assertStringContainsString('<meta property="og:locale" content="sr_RS"', $sr);
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="en_US"', $sr);

        $en = $this->get(LocalizedRoutes::url('pricing', 'en'))->getContent();
        $this->assertStringContainsString('<meta property="og:locale:alternate" content="sr_RS"', $en);

        $variant = $this->get(LocalizedRoutes::url('schedule', 'sr').'?week=2026-W01')->getContent();
        $this->assertStringNotContainsString('og:locale:alternate', $variant, 'No alternate locale without hreflang');
    }

    // Canonicalization: filtered views are noindex and canonical to themselves, duplicates are canonical to the clean URL.

    public function test_pricing_for_another_club_is_a_noindex_view_canonical_to_itself(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        Location::factory()->verified()->approved()->create(['slug' => 'big-fashion-pancevo', 'sort_order' => 1]);
        Location::factory()->verified()->approved()->create(['slug' => 'druga-lokacija', 'sort_order' => 2]);
        $base = LocalizedRoutes::url('pricing', 'sr');

        $other = $this->get($base.'?location=druga-lokacija')->assertOk();
        $this->assertSame('druga-lokacija', $this->props($other)['selected']);
        $this->assertSame('noindex, nofollow', $this->robots($other));
        $this->assertSame($base.'?location=druga-lokacija', $this->canonical($other));
        $this->assertSame([], $this->hreflangs($other));

        foreach (['', '?location=big-fashion-pancevo', '?location=nepostojeca', '?utm_source=x'] as $query) {
            $same = $this->get($base.$query)->assertOk();
            $this->assertSame('big-fashion-pancevo', $this->props($same)['selected'], $query);
            $this->assertSame('index, follow, max-image-preview:large', $this->robots($same), "pricing{$query}");
            $this->assertSame($base, $this->canonical($same), "pricing{$query} duplicates the clean page");
        }
    }

    public function test_gallery_filters_and_pages_are_noindex_views_and_pages_past_the_end_are_404(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        $location = Location::factory()->verified()->approved()->create(['slug' => 'big-fashion-pancevo']);
        Media::factory()->create(['location_id' => $location->id]);
        $base = LocalizedRoutes::url('gallery', 'sr');

        $filtered = $this->get($base.'?location=big-fashion-pancevo')->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($filtered));
        $this->assertSame($base.'?location=big-fashion-pancevo', $this->canonical($filtered));

        $clean = $this->get($base.'?page=1')->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($clean));
        $this->assertSame($base, $this->canonical($clean));

        $this->get($base.'?page=2')->assertNotFound();
    }

    public function test_gallery_filter_lists_every_club(): void
    {
        $this->createPages();
        $withPhotos = Location::factory()->verified()->approved()->create(['slug' => 'nova-misa-pancevo', 'sort_order' => 2]);
        Location::factory()->verified()->approved()->create(['slug' => 'big-fashion-pancevo', 'sort_order' => 1]);
        Media::factory()->create(['location_id' => $withPhotos->id]);

        $props = $this->props($this->get(LocalizedRoutes::url('gallery', 'sr'))->assertOk());

        // Every club keeps its tab, even one without photos yet (owner, 23.11.2026).
        $this->assertSame(['big-fashion-pancevo', 'nova-misa-pancevo'], array_column($props['locations'], 'slug'));
        $this->assertCount(1, $props['items']);
    }

    // Redirects: one hop, also for old URLs typed with a trailing slash.

    public function test_old_url_with_trailing_slash_reaches_its_target_in_one_hop_through_the_full_stack(): void
    {
        $this->createPages();
        Redirect::factory()->create(['from_path' => '/uslovi-koriscenja', 'to_path' => '/politika-privatnosti', 'status_code' => 301]);

        $response = $this->rawGet('/uslovi-koriscenja/');

        $response->assertStatus(301);
        $this->assertSame(url('/politika-privatnosti'), $response->headers->get('Location'));
        $this->get('/politika-privatnosti')->assertOk();
    }

    public function test_the_web_server_does_not_add_its_own_trailing_slash_redirect(): void
    {
        // Apache rewrites run before Laravel; a second slash rule there would turn
        // "/old-url/" into a two-hop chain. The middleware handles slashes instead.
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertDoesNotMatchRegularExpression('/^\s*RewriteRule\b.*R=30[18]/m', $htaccess);
    }

    public function test_admin_paths_with_a_trailing_slash_are_normalized_too(): void
    {
        $response = $this->rawGet('/admin/');

        $response->assertStatus(301);
        $this->assertSame(url('/admin'), $response->headers->get('Location'));
    }

    /**
     * The test client trims trailing slashes, so dispatch the raw path through the kernel.
     */
    private function rawGet(string $path): TestResponse
    {
        $kernel = $this->app->make(HttpKernel::class);
        $request = Request::create(rtrim((string) config('app.url'), '/').$path, 'GET');
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return TestResponse::fromBaseResponse($response, $request);
    }

    /**
     * A throwaway public directory with a Vite manifest.
     *
     * @param  array<string, array<string, string>>  $manifest
     */
    private function fakeBuild(array $manifest): void
    {
        $this->publicPath = storage_path('framework/testing/public-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->publicPath.'/build');
        File::put($this->publicPath.'/build/manifest.json', (string) json_encode($manifest));
        $this->app->usePublicPath($this->publicPath);
    }
}
