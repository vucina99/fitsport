<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Database\Seeders\DatabaseSeeder;

/**
 * Every club has its own phone and address, so the shared site props (menu,
 * footer, contact page) list all of them instead of one primary location.
 */
class SiteClubsTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'fitsport.admin_seed.email' => null,
            'fitsport.admin_seed.password' => null,
            'fitsport.show_demo_content' => false,
        ]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_shared_props_list_every_published_club_with_its_own_details(): void
    {
        $response = $this->get(LocalizedRoutes::url('contact', 'sr'));
        $response->assertOk();

        $clubs = collect($this->props($response)['site']['locations'])->keyBy('slug');

        $this->assertSame(['big-fashion-pancevo', 'nova-misa-pancevo', 'centar-pancevo'], $clubs->keys()->all());

        $big = $clubs['big-fashion-pancevo'];
        $this->assertSame('+381 13 332 303', $big['phone']);
        $this->assertSame('tel:+38113332303', $big['phoneHref']);
        $this->assertStringContainsString('Miloša Obrenovića 12', $big['address']);
        $this->assertTrue($big['verified']);
        $this->assertSame('/lokacije/big-fashion-pancevo', $big['href']);

        $centar = $clubs['centar-pancevo'];
        $this->assertSame('+381 64 58 08 173', $centar['phone']);
        $this->assertSame('tel:+381645808173', $centar['phoneHref']);
        $this->assertStringContainsString('Zmaj Jove Jovanovića 2', $centar['address']);
        $this->assertTrue($centar['verified']);
        $this->assertFalse($centar['demo']);

        // An unverified club is listed without guessed contact data.
        foreach (['nova-misa-pancevo'] as $slug) {
            $this->assertFalse($clubs[$slug]['demo'], $slug);
            $this->assertFalse($clubs[$slug]['verified'], $slug);
            $this->assertNull($clubs[$slug]['phone'], $slug);
            $this->assertNull($clubs[$slug]['phoneHref'], $slug);
            $this->assertNull($clubs[$slug]['address'], $slug);
        }
    }

    public function test_english_props_use_english_urls(): void
    {
        $response = $this->get(LocalizedRoutes::url('contact', 'en'));
        $response->assertOk();

        $hrefs = collect($this->props($response)['site']['locations'])->pluck('href')->all();

        $this->assertContains('/en/locations/centar-pancevo', $hrefs);
        $this->assertContains('/en/locations/nova-misa-pancevo', $hrefs);
    }

    public function test_unverified_club_pages_are_public_but_noindex(): void
    {
        config(['seo.allow_indexing' => true, 'fitsport.demo_preview_requires_auth' => true]);

        $response = $this->get('/lokacije/nova-misa-pancevo');

        $response->assertOk();
        $this->assertStringContainsString('noindex', (string) $this->robots($response));
        $this->assertFalse($this->props($response)['preview']);
        $this->assertSame([], $this->props($response)['plans'] ?? []);
    }
}
