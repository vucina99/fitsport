<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;

/**
 * Google Search Console checks the home page for its HTML tag (verification method "HTML tag").
 */
class SearchConsoleVerificationTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createPages();
    }

    public function test_the_home_page_head_carries_the_verification_tag_once(): void
    {
        $html = (string) $this->get(LocalizedRoutes::url('home', 'sr'))->assertOk()->getContent();
        $head = substr($html, 0, (int) strpos($html, '</head>'));
        $tag = '<meta name="google-site-verification" content="5-Pp90AeGkzb1xTtxVupsj5bHEXG7En37VpI23bSi8Y">';

        $this->assertStringContainsString($tag, $head);
        $this->assertSame(1, substr_count($html, 'google-site-verification'));
    }

    public function test_an_empty_token_prints_no_tag(): void
    {
        config(['seo.google_site_verification' => '']);

        $html = (string) $this->get(LocalizedRoutes::url('home', 'sr'))->assertOk()->getContent();

        $this->assertStringNotContainsString('google-site-verification', $html);
    }
}
