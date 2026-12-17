<?php

namespace Tests\Feature\Public;

use App\Models\NewsPost;
use App\Models\User;
use App\Support\LocalizedRoutes;
use Illuminate\Testing\TestResponse;

class NewsTest extends PublicTestCase
{
    private function newsPost(array $attributes = []): NewsPost
    {
        return NewsPost::factory()->published()->approved()->indexable()->create([
            'slug' => ['sr' => 'nova-sprava', 'en' => 'new-machine'],
            'title' => ['sr' => 'Stigla nova sprava', 'en' => 'A new machine arrived'],
            'excerpt' => ['sr' => 'Kratko o spravi', 'en' => 'Short about the machine'],
            ...$attributes,
        ]);
    }

    private function show(string $locale, string $slug): TestResponse
    {
        return $this->get(LocalizedRoutes::url('news.show', $locale, ['slug' => $slug]));
    }

    public function test_serbian_slug_renders_article_with_reciprocal_hreflang(): void
    {
        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);
        $this->newsPost();

        $response = $this->show('sr', 'nova-sprava');

        $response->assertOk();
        $this->assertSame('public/NewsShow', $this->inertiaComponent($response));
        $this->assertSame('sr-Latn-RS', $this->htmlLang($response));
        $this->assertSame('Stigla nova sprava | Fit Sport Pančevo', $this->title($response));
        $this->assertSame(LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-sprava']), $this->canonical($response));
        $this->assertSame([
            'sr-RS' => LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-sprava']),
            'en' => LocalizedRoutes::url('news.show', 'en', ['slug' => 'new-machine']),
            'x-default' => LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-sprava']),
        ], $this->hreflangs($response));
        $this->assertContains('NewsArticle', $this->jsonLdTypes($response));
        $response->assertSee('<meta property="og:type" content="article"', false);

        // language switcher points to the other locale's slug
        $this->assertSame('/en/news/new-machine', $this->props($response)['alternates']['en']);
    }

    public function test_english_slug_renders_english_article(): void
    {
        $this->newsPost();

        $response = $this->show('en', 'new-machine');

        $response->assertOk();
        $this->assertSame('en', $this->htmlLang($response));
        $this->assertSame('A new machine arrived | Fit Sport Pančevo', $this->title($response));
        $this->assertSame('/novosti/nova-sprava', $this->props($response)['alternates']['sr']);
    }

    public function test_wrong_language_slug_redirects_301_to_the_localized_slug(): void
    {
        $this->newsPost();

        $this->show('sr', 'new-machine')
            ->assertStatus(301)
            ->assertRedirect(LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-sprava']));

        $this->show('en', 'nova-sprava')
            ->assertStatus(301)
            ->assertRedirect(LocalizedRoutes::url('news.show', 'en', ['slug' => 'new-machine']));
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->show('sr', 'ne-postoji')->assertNotFound();
    }

    public function test_english_article_stays_noindex_while_english_is_out_of_the_index(): void
    {
        // Owner, 17.12.2026: an approved translation is not enough while seo.english_approved is off.
        config(['seo.allow_indexing' => true, 'seo.english_approved' => false]);
        $this->newsPost();

        $sr = $this->show('sr', 'nova-sprava');
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr));
        $this->assertSame([], $this->hreflangs($sr));

        $en = $this->show('en', 'new-machine');
        $en->assertOk();
        $this->assertSame('noindex', $this->robots($en));
        $this->assertSame([], $this->hreflangs($en));
    }

    public function test_english_article_is_noindex_until_translation_is_approved(): void
    {
        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);
        $this->newsPost(['translation_status' => 'needs_review']);

        $sr = $this->show('sr', 'nova-sprava');
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($sr));
        $this->assertSame([], $this->hreflangs($sr));

        $en = $this->show('en', 'new-machine');
        $en->assertOk();
        $this->assertSame('noindex', $this->robots($en));
        $this->assertSame([], $this->hreflangs($en));
    }

    public function test_demo_post_is_404_when_demo_content_is_off(): void
    {
        $this->newsPost(['is_demo' => true]);

        $this->show('sr', 'nova-sprava')->assertNotFound();
        $this->show('en', 'new-machine')->assertNotFound();
    }

    public function test_a_post_without_indexing_is_readable_but_noindex_and_follows_links(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->newsPost(['is_indexable' => false]);

        foreach (['sr' => 'nova-sprava', 'en' => 'new-machine'] as $locale => $slug) {
            $response = $this->show($locale, $slug);

            $response->assertOk();
            $this->assertSame('noindex', $this->robots($response));
            // Each language keeps its own canonical; hreflang and structured data only on indexed posts.
            $this->assertSame(LocalizedRoutes::url('news.show', $locale, ['slug' => $slug]), $this->canonical($response));
            $this->assertSame([], $this->hreflangs($response));
            $this->assertSame([], $this->jsonLd($response));
        }
    }

    public function test_an_indexed_post_has_a_canonical_and_reciprocal_hreflang_in_each_language(): void
    {
        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);
        $this->newsPost();
        $expected = [
            'sr-RS' => LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-sprava']),
            'en' => LocalizedRoutes::url('news.show', 'en', ['slug' => 'new-machine']),
            'x-default' => LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-sprava']),
        ];

        $en = $this->show('en', 'new-machine');

        $this->assertSame('index, follow, max-image-preview:large', $this->robots($en));
        $this->assertSame($expected['en'], $this->canonical($en));
        $this->assertSame($expected, $this->hreflangs($en));
    }

    public function test_demo_post_is_noindex_when_demo_content_is_on(): void
    {
        config(['seo.allow_indexing' => true, 'fitsport.show_demo_content' => true]);
        $this->newsPost(['is_demo' => true]);

        $response = $this->show('sr', 'nova-sprava');

        $response->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($response));
        $this->assertSame([], $this->jsonLd($response));
    }

    public function test_draft_and_future_scheduled_posts_are_404_for_guests(): void
    {
        NewsPost::factory()->draft()->create(['slug' => ['sr' => 'nacrt', 'en' => 'draft']]);
        NewsPost::factory()->scheduled(now()->addDays(3))->create(['slug' => ['sr' => 'uskoro', 'en' => 'soon']]);
        NewsPost::factory()->published()->create(['slug' => ['sr' => 'buduce', 'en' => 'future'], 'published_at' => now()->addDay()]);

        foreach ([['sr', 'nacrt'], ['en', 'draft'], ['sr', 'uskoro'], ['en', 'soon'], ['sr', 'buduce']] as [$locale, $slug]) {
            $this->show($locale, $slug)->assertNotFound();
        }
    }

    public function test_scheduled_post_goes_live_once_its_time_has_passed(): void
    {
        NewsPost::factory()->scheduled(now()->subMinute())->create(['slug' => ['sr' => 'objavljena', 'en' => 'published']]);

        $this->show('sr', 'objavljena')->assertOk();
    }

    public function test_admin_can_preview_a_draft_and_it_is_noindex(): void
    {
        config(['seo.allow_indexing' => true]);
        NewsPost::factory()->draft()->approved()->create(['slug' => ['sr' => 'nacrt', 'en' => 'draft']]);

        $response = $this->actingAs(User::factory()->admin()->create())->show('sr', 'nacrt');

        $response->assertOk();
        $this->assertSame('noindex, nofollow', $this->robots($response));
    }

    public function test_only_content_roles_can_preview_drafts(): void
    {
        NewsPost::factory()->draft()->approved()->create(['slug' => ['sr' => 'nacrt', 'en' => 'draft']]);

        // Reception handles the inbox only, so unpublished content stays hidden from it.
        $this->actingAs(User::factory()->reception()->create())->show('sr', 'nacrt')->assertNotFound();
        $this->actingAs(User::factory()->editor()->create())->show('sr', 'nacrt')->assertOk();
    }

    public function test_news_index_lists_only_live_posts_and_paged_views_are_noindex(): void
    {
        config(['seo.allow_indexing' => true]);
        $this->createPages();
        $this->newsPost();
        NewsPost::factory()->draft()->create(['title' => ['sr' => 'Skrivena vest', 'en' => 'Hidden news']]);

        $response = $this->get(LocalizedRoutes::url('news', 'sr'));
        $response->assertOk();
        $this->assertSame('public/News', $this->inertiaComponent($response));
        $titles = array_column($this->props($response)['posts'], 'title');
        $this->assertContains('Stigla nova sprava', $titles);
        $this->assertNotContains('Skrivena vest', $titles);
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));

        // A page past the end is a real 404, not an empty 200 (soft 404).
        $this->get(LocalizedRoutes::url('news', 'sr').'?page=2')->assertNotFound();

        // Page 2 is not a duplicate of page 1: noindex and canonical to itself, never to page 1.
        NewsPost::factory()->count(9)->published()->approved()->create();
        $paged = $this->get(LocalizedRoutes::url('news', 'sr').'?page=2');
        $paged->assertOk();
        $this->assertCount(1, $this->props($paged)['posts']);
        $this->assertSame('noindex, nofollow', $this->robots($paged));
        $this->assertSame(LocalizedRoutes::url('news', 'sr').'?page=2', $this->canonical($paged));
        $this->assertSame([], $this->hreflangs($paged));

        $first = $this->get(LocalizedRoutes::url('news', 'sr').'?page=1');
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($first));
        $this->assertSame(LocalizedRoutes::url('news', 'sr'), $this->canonical($first), '?page=1 duplicates the clean URL');
    }
}
