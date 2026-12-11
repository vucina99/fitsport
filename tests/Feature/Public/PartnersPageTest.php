<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;

/**
 * The partners page on the real content: the owner's order (Pansport and GoFitness,
 * then the equipment collage led by Technogym), logos with their size and both locales.
 */
class PartnersPageTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);
    }

    public function test_partners_come_in_the_owners_order_with_logos(): void
    {
        $response = $this->get(LocalizedRoutes::url('partners', 'sr'))->assertOk();
        $partners = $this->props($response)['partners'];

        $this->assertSame('public/Partners', $this->inertiaComponent($response));
        $this->assertSame(
            ['Pansport', 'GoFitness', 'Technogym', 'Nautilus', 'Star Trac', 'Core Health & Fitness', 'Exigo'],
            array_column($partners, 'name'),
        );
        $this->assertSame(
            ['featured', 'featured', 'equipment', 'equipment', 'equipment', 'equipment', 'equipment'],
            array_column($partners, 'group'),
        );

        foreach ($partners as $partner) {
            $this->assertNotNull($partner['logo'], "{$partner['name']} has a logo");
            $this->assertStringContainsString('/img/partneri/', $partner['logo']['src']);
            $this->assertGreaterThan(0, $partner['logo']['width']);
            $this->assertGreaterThan(0, $partner['logo']['height']);
            $this->assertArrayNotHasKey('note', $partner);
        }

        // Featured rows carry their own text; the collage shares one text that names every brand.
        foreach (array_slice($partners, 0, 2) as $featured) {
            $this->assertNotEmpty($featured['description']);
        }
        $text = fn (string $locale) => __('ui.partners.equipment_lead', [], $locale).' '.__('ui.partners.equipment_text', [], $locale);
        foreach (array_slice($partners, 2) as $brand) {
            $this->assertNull($brand['description']);
            $this->assertStringContainsString($brand['name'], $text('sr'));
            $this->assertStringContainsString($brand['name'], $text('en'));
        }

        $this->assertSame('dark', $partners[0]['surface'], 'The light Pansport logo sits on a dark panel');
        $this->assertSame('dark', $partners[2]['surface'], 'Technogym keeps its yellow on the large dark tile');
        $this->assertSame('dark', $partners[6]['surface'], 'The white Exigo mark needs a dark tile');
        $this->assertSame('Suplementi', $partners[0]['category']);
    }

    public function test_page_is_rendered_in_both_locales_and_kept_out_of_the_index(): void
    {
        $sr = $this->get(LocalizedRoutes::url('partners', 'sr'))->assertOk();
        $en = $this->get(LocalizedRoutes::url('partners', 'en'))->assertOk();

        // Owner, 11.12.2026: only the home page, two clubs, One Pass, contact and news are indexed.
        $this->assertSame('noindex', $this->robots($sr));
        $this->assertSame('/partneri', parse_url((string) $this->canonical($sr), PHP_URL_PATH));
        $this->assertSame('/en/partners', parse_url((string) $this->canonical($en), PHP_URL_PATH));
        $this->assertSame('Membership app', $this->props($en)['partners'][1]['category']);
        $this->assertStringContainsString('since 2016', $this->props($en)['partners'][1]['description']);
        $this->assertStringNotContainsString('/partneri<', $this->get('/sitemap.xml')->getContent());
    }

    public function test_a_missing_logo_file_falls_back_to_no_logo(): void
    {
        $this->useContent('partners', [[
            'name' => 'Bez logoa',
            'logo' => 'img/partneri/ne-postoji.png',
            'description' => ['sr' => 'Opis.', 'en' => 'About.'],
        ]]);

        $partner = $this->props($this->get('/partneri')->assertOk())['partners'][0];

        $this->assertNull($partner['logo']);
        $this->assertSame('featured', $partner['group']);
        $this->assertSame('light', $partner['surface']);
        $this->assertNull($partner['category']);
    }
}
