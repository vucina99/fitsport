<?php

namespace Tests\Feature\Public;

class ErrorPagesTest extends PublicTestCase
{
    public function test_unknown_serbian_url_renders_branded_404_in_serbian(): void
    {
        config(['seo.allow_indexing' => true]);

        $response = $this->get('/ova-stranica-ne-postoji');

        $response->assertNotFound();
        $this->assertSame('public/Error', $this->inertiaComponent($response));
        $this->assertSame(404, $this->props($response)['status']);
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame('sr-Latn-RS', $this->htmlLang($response));
        $this->assertStringContainsString(trans('ui.errors.404_title', [], 'sr'), (string) $this->title($response));
        $this->assertSame('sr', $this->props($response)['locale']);
        $this->assertNull($this->canonical($response), 'error pages carry no canonical');
        $this->assertSame([], $this->hreflangs($response));
    }

    public function test_unknown_english_url_renders_404_in_english(): void
    {
        $response = $this->get('/en/this-page-does-not-exist');

        $response->assertNotFound();
        $this->assertSame('public/Error', $this->inertiaComponent($response));
        $this->assertSame('en', $this->htmlLang($response));
        $this->assertSame('en', $this->props($response)['locale']);
        $this->assertStringContainsString(trans('ui.errors.404_title', [], 'en'), (string) $this->title($response));
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame(trans('ui.nav.home', [], 'en'), $this->props($response)['t']['nav.home'] ?? null);
    }

    public function test_404_inside_a_matched_route_is_also_branded(): void
    {
        $response = $this->get('/en/locations/missing-location');

        $response->assertNotFound();
        $this->assertSame('public/Error', $this->inertiaComponent($response));
        $this->assertSame('en', $this->htmlLang($response));
    }

    public function test_json_requests_get_json_errors(): void
    {
        $this->getJson('/ne-postoji')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_error_pages_send_security_headers(): void
    {
        $this->get('/ne-postoji')
            ->assertNotFound()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
