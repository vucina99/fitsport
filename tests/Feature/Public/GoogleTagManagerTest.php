<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;

/**
 * Google Tag Manager is printed once, early in the head of public pages, behind
 * Consent Mode defaults that deny every storage type until the visitor answers.
 */
class GoogleTagManagerTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createPages();
    }

    public function test_nothing_is_printed_without_a_container_id(): void
    {
        config(['services.google_tag_manager.id' => null]);

        $html = $this->get(LocalizedRoutes::url('home', 'sr'))->assertOk()->getContent();

        $this->assertStringNotContainsString('googletagmanager.com', $html);
        $this->assertStringNotContainsString("gtag('consent'", $html);
    }

    public function test_the_container_loads_once_in_the_head_after_denied_consent_defaults(): void
    {
        config(['services.google_tag_manager.id' => 'GTM-K599PR5R']);

        foreach ([LocalizedRoutes::url('home', 'sr'), LocalizedRoutes::url('contact', 'en'), '/ne-postoji'] as $url) {
            $html = (string) $this->get($url)->getContent();
            $head = substr($html, 0, (int) strpos($html, '</head>'));

            $this->assertSame(1, substr_count($html, 'googletagmanager.com/gtm.js'), $url);
            $this->assertStringContainsString('"GTM-K599PR5R"', $head);
            $this->assertStringContainsString("event: 'gtm.js'", $head);

            // Consent defaults first, then the container, both before the rest of the head.
            $defaults = strpos($head, "gtag('consent', 'default'");
            $loader = strpos($head, 'googletagmanager.com/gtm.js');
            $this->assertNotFalse($defaults);
            $this->assertLessThan($loader, $defaults);
            $this->assertLessThan(strpos($head, '<title'), $loader);
            foreach (['analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization'] as $type) {
                $this->assertStringContainsString("{$type}: ", $head);
            }
            $this->assertStringContainsString("var analytics = choice && choice.analytics === true ? 'granted' : 'denied';", $head);
            $this->assertStringContainsString("var marketing = choice && choice.marketing === true ? 'granted' : 'denied';", $head);
        }
    }

    public function test_admin_pages_never_load_the_container(): void
    {
        config(['services.google_tag_manager.id' => 'GTM-K599PR5R']);

        $html = $this->get('/admin/login')->assertOk()->getContent();

        $this->assertStringNotContainsString('googletagmanager.com', $html);
    }

    public function test_the_container_is_on_by_default_in_production_only(): void
    {
        $backup = [$_SERVER, $_ENV];

        try {
            unset($_SERVER['GTM_ID'], $_ENV['GTM_ID']);
            putenv('GTM_ID');

            foreach (['production' => 'GTM-K599PR5R', 'local' => null, 'testing' => null] as $environment => $expected) {
                $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $environment;
                $config = require config_path('services.php');
                $this->assertSame($expected, $config['google_tag_manager']['id'], $environment);
            }

            // GTM_ID in .env wins, and an empty value turns it off on the live site too.
            $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'production';
            $_SERVER['GTM_ID'] = $_ENV['GTM_ID'] = 'GTM-OTHER1';
            $this->assertSame('GTM-OTHER1', (require config_path('services.php'))['google_tag_manager']['id']);
            $_SERVER['GTM_ID'] = $_ENV['GTM_ID'] = '';
            $this->assertEmpty((require config_path('services.php'))['google_tag_manager']['id']);
        } finally {
            [$_SERVER, $_ENV] = $backup;
        }
    }

    public function test_the_head_reads_the_same_consent_cookie_version_as_the_banner(): void
    {
        preg_match('/export const CONSENT_VERSION = (\d+);/', (string) file_get_contents(resource_path('js/lib/consent.ts')), $version);
        $partial = (string) file_get_contents(resource_path('views/partials/google-tag-manager.blade.php'));

        $this->assertNotEmpty($version);
        $this->assertStringContainsString('fs_consent=', $partial);
        $this->assertStringContainsString("parsed.v === {$version[1]}", $partial);
    }
}
