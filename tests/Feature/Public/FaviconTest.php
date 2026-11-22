<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;

/**
 * Google shows the favicon in results only when the home page links a
 * crawlable, square icon whose size is a multiple of 48px.
 */
class FaviconTest extends PublicTestCase
{
    public function test_home_links_square_brand_icons_that_exist(): void
    {
        $this->createPages();

        $html = $this->get(LocalizedRoutes::url('home', 'sr'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<link rel="icon" href="[^"]*/favicon\.ico" sizes="48x48">#', $html);
        $this->assertStringContainsString('/img/icons/icon-192.png', $html);
        $this->assertStringContainsString('<link rel="apple-touch-icon"', $html);
        $this->assertStringContainsString('<link rel="manifest"', $html);

        foreach (['img/icons/icon-48.png' => 48, 'img/icons/icon-96.png' => 96, 'img/icons/icon-192.png' => 192, 'img/icons/icon-512.png' => 512, 'apple-touch-icon.png' => 180] as $file => $size) {
            [$width, $height] = getimagesize(public_path($file));
            $this->assertSame([$size, $size], [$width, $height], $file);
        }

        // ICO header: reserved 0, type 1 (icon), three images (16, 32, 48).
        $ico = unpack('vreserved/vtype/vcount', (string) file_get_contents(public_path('favicon.ico'), length: 6));
        $this->assertSame(['reserved' => 0, 'type' => 1, 'count' => 3], $ico);
    }

    public function test_manifest_points_to_existing_icons(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('#183642', $manifest['theme_color']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_robots_txt_does_not_block_the_icons(): void
    {
        $robots = (string) $this->get('/robots.txt')->getContent();

        foreach (['/favicon.ico', '/img/', '/apple-touch-icon.png'] as $path) {
            $this->assertStringNotContainsString("Disallow: {$path}", $robots);
        }
    }
}
