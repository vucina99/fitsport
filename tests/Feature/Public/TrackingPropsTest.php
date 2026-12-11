<?php

namespace Tests\Feature\Public;

use App\Models\User;
use App\Support\LocalizedRoutes;

/**
 * Tracking ids (GA4, Meta Pixel) are shared with public pages so the browser can
 * load the scripts after cookie consent. The server never prints the scripts.
 */
class TrackingPropsTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createPages();
    }

    private function configureIds(): void
    {
        $this->useContent('site', ['analytics_id' => 'G-ABC1234', 'pixel_id' => '1234567890123456'] + require resource_path('content/site.php'));
    }

    public function test_ids_are_null_when_not_configured(): void
    {
        $response = $this->get(LocalizedRoutes::url('home', 'sr'))->assertOk();

        $this->assertSame(['gaId' => null, 'pixelId' => null], $this->props($response)['site']['tracking']);
    }

    public function test_configured_ids_reach_both_locales_without_any_tracking_script_in_the_html(): void
    {
        $this->configureIds();

        foreach (['sr', 'en'] as $locale) {
            $response = $this->get(LocalizedRoutes::url('pricing', $locale))->assertOk();

            $this->assertSame(
                ['gaId' => 'G-ABC1234', 'pixelId' => '1234567890123456'],
                $this->props($response)['site']['tracking'],
                $locale,
            );

            $html = (string) $response->getContent();
            $this->assertStringNotContainsString('<script async src="https://www.googletagmanager.com', $html);
            $this->assertStringNotContainsString('connect.facebook.net/en_US/fbevents.js', $html);
        }
    }

    public function test_admin_pages_do_not_receive_tracking_ids(): void
    {
        $this->configureIds();

        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();

        // The admin layout has no consent banner and no loader; it does not even get the public site props.
        $this->assertArrayNotHasKey('site', $this->props($response));
    }
}
