<?php

namespace Tests\Feature\Public;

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

        $variant = $this->get(LocalizedRoutes::url('schedule', 'sr').'?program=hiit')->getContent();
        $this->assertStringNotContainsString('og:locale:alternate', $variant, 'No alternate locale without hreflang');
    }

    // Canonicalization: filtered views are noindex and canonical to themselves, duplicates are canonical to the clean URL.

    public function test_pricing_for_another_club_is_a_noindex_view_canonical_to_itself(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        $base = LocalizedRoutes::url('pricing', 'sr');

        $other = $this->get($base.'?location=centar-pancevo')->assertOk();
        $this->assertSame('centar-pancevo', $this->props($other)['selected']);
        $this->assertSame('noindex, nofollow', $this->robots($other));
        $this->assertSame($base.'?location=centar-pancevo', $this->canonical($other));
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
        $base = LocalizedRoutes::url('gallery', 'sr');

        $filtered = $this->get($base.'?location=big-fashion-pancevo')->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($filtered));
        $this->assertSame($base.'?location=big-fashion-pancevo', $this->canonical($filtered));

        $clean = $this->get($base.'?page=1')->assertOk();
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($clean));
        $this->assertSame($base, $this->canonical($clean));

        // 73 club photos, 36 a page.
        $second = $this->get($base.'?page=2')->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($second));
        $this->assertSame($base.'?page=2', $this->canonical($second));
        $this->assertSame(3, $this->props($second)['pagination']['last']);
        $this->get($base.'?page=4')->assertNotFound();
        $this->get($base.'?location=big-fashion-pancevo&page=2')->assertNotFound();
    }

    public function test_gallery_filter_lists_every_club(): void
    {
        $this->createPages();

        $props = $this->props($this->get(LocalizedRoutes::url('gallery', 'sr'))->assertOk());

        // Every club keeps its tab, even one without photos yet (owner, 23.11.2026).
        $this->assertSame(['big-fashion-pancevo', 'centar-pancevo', 'nova-misa-pancevo'], array_column($props['locations'], 'slug'));
        $this->assertCount(36, $props['items']);
        $this->assertSame([], $this->props($this->get(LocalizedRoutes::url('gallery', 'sr').'?location=nova-misa-pancevo'))['items']);
        $this->assertCount(34, $this->props($this->get(LocalizedRoutes::url('gallery', 'sr').'?location=big-fashion-pancevo'))['items']);
    }

    public function test_gallery_shows_one_club_after_another_never_mixed(): void
    {
        $this->createPages();
        $base = LocalizedRoutes::url('gallery', 'sr');

        $photos = [];
        foreach ([1, 2, 3] as $page) {
            foreach ($this->props($this->get($base.'?page='.$page)->assertOk())['items'] as $item) {
                $photos[] = $item;
            }
        }

        // Every Big Fashion photo, then every Centar photo: the folder changes exactly once.
        $folders = array_map(fn (array $item) => explode('/', (string) parse_url($item['large'], PHP_URL_PATH))[2], $photos);
        $this->assertCount(73, $folders);
        $this->assertSame(['big', 'oct'], array_values(array_unique($folders)));
        $this->assertSame(array_fill(0, 34, 'big'), array_slice($folders, 0, 34));
        // In the order of resources/content/gallery.php.
        $this->assertStringEndsWith('/img/oct/centar-dug-pogled-na-salu-sa-spravama-za-snagu-i-zelenim-stubovima.webp', $photos[34]['large']);

        // The grid gets the small copy; the lightbox gets the full photo.
        $this->assertStringEndsWith('/img/big/sm/big-fashion-sala-sa-spravama-za-snagu-i-dugim-linijama-svetla.webp', $photos[0]['thumb']);
        $this->assertStringEndsWith('/img/big/md/big-fashion-sala-sa-spravama-za-snagu-i-dugim-linijama-svetla.webp', $photos[0]['src']);
        $this->assertStringEndsWith('/img/big/big-fashion-sala-sa-spravama-za-snagu-i-dugim-linijama-svetla.webp', $photos[0]['large']);
        $this->assertSame([1200, 1200], [$photos[0]['width'], $photos[0]['height']]);
        $this->assertStringContainsString(' 480w', $photos[0]['srcset']);
    }

    // Redirects: one hop, also for old URLs typed with a trailing slash.

    public function test_old_url_with_trailing_slash_reaches_its_target_in_one_hop_through_the_full_stack(): void
    {
        $this->createPages();

        $response = $this->rawGet('/uslovi-koriscenja/');

        $response->assertStatus(301);
        $this->assertSame(url('/politika-privatnosti'), $response->headers->get('Location'));
        $this->get('/politika-privatnosti')->assertOk();
    }

    public function test_the_web_server_does_not_add_its_own_trailing_slash_redirect(): void
    {
        // Apache rewrites run before Laravel; a second slash rule there would turn
        // "/old-url/" into a two-hop chain. The middleware handles slashes instead.
        // The only redirects there move http://, www. and /public/ to the canonical host,
        // keeping the path below public/ as it is.
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        preg_match_all('/^\s*RewriteRule\b.*R=30\d.*$/m', $htaccess, $redirects);
        $this->assertCount(3, $redirects[0]);
        foreach ($redirects[0] as $rule) {
            $this->assertMatchesRegularExpression('#^\s*RewriteRule \^\(\.\*\)\$ https://fitsport\.co\.rs/\$1 \[L,R=301\]$#', $rule);
        }
    }

    public function test_a_project_root_web_root_serves_only_public(): void
    {
        // Hostinger keeps the whole project in public_html: everything is served from public/
        // and "/public/..." URLs (indexed before the fix) go to the clean address.
        $root = (string) file_get_contents(base_path('.htaccess'));
        $this->assertStringContainsString('RewriteRule ^(.*)$ public/$1 [L]', $root);
        $this->assertStringContainsString('RedirectMatch 301 ^/public$ https://fitsport.co.rs/', $root);
        $this->assertStringContainsString('RewriteRule ^public$ https://fitsport.co.rs/ [L,R=301]', $root);
        // Hostinger's LiteSpeed ignores <If> blocks, so nothing may depend on one.
        $this->assertStringNotContainsString('<If ', $root);

        $public = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('RewriteCond %{THE_REQUEST} ^[A-Z]+\s/public(/|\s|\?) [NC]', $public);
    }

    public function test_only_the_live_domain_is_sent_to_the_canonical_https_host(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('RewriteCond %{HTTP_HOST} ^www\.fitsport\.co\.rs$ [NC]', $htaccess);
        $this->assertStringContainsString('RewriteCond %{HTTP_HOST} ^fitsport\.co\.rs$ [NC]', $htaccess);
        // Behind a TLS-terminating proxy the scheme check must not loop.
        $this->assertStringContainsString('RewriteCond %{HTTP:X-Forwarded-Proto} !=https', $htaccess);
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
