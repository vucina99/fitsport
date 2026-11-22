<?php

namespace Tests\Feature\Admin;

use App\Enums\MediaCollection;
use App\Enums\NewsStatus;
use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewsCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'title' => ['sr' => 'Nova grupa joge', 'en' => 'New yoga group'],
            'slug' => ['sr' => 'nova-grupa-joge', 'en' => 'new-yoga-group'],
            'excerpt' => ['sr' => 'Kratak opis', 'en' => 'Short summary'],
            'body' => ['sr' => '<p>Tekst vesti</p>', 'en' => '<p>News text</p>'],
            'seo_title' => ['sr' => null, 'en' => null],
            'seo_description' => ['sr' => null, 'en' => null],
            'cover_media_id' => null,
            'published_at' => null,
            'status' => 'draft',
            'is_demo' => false,
            'english_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_are_redirected_and_inactive_admins_rejected(): void
    {
        $this->get('/admin/news')->assertRedirect('/admin/login');
        $this->post('/admin/news', $this->payload())->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->inactive()->create())->get('/admin/news')->assertRedirect('/admin/login');
        $this->assertDatabaseCount('news_posts', 0);
    }

    public function test_index_filters_by_search_status_demo_and_translation(): void
    {
        NewsPost::factory()->published()->approved()->create(['title' => ['sr' => 'Otvaranje sale', 'en' => 'Gym opening']]);
        NewsPost::factory()->create(['title' => ['sr' => 'Letnji raspored', 'en' => 'Summer schedule'], 'is_demo' => true]);
        NewsPost::factory()->scheduled()->create(['title' => ['sr' => 'Zakazana vest', 'en' => 'Scheduled']]);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/news?q=Letnji')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/news/Index')
                ->has('posts.data', 1)
                ->where('posts.data.0.title', 'Letnji raspored')
                ->where('posts.data.0.is_demo', true));

        $this->actingAs($admin)->get('/admin/news?status=scheduled')
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 1)->where('posts.data.0.status', 'scheduled'));

        $this->actingAs($admin)->get('/admin/news?demo=1')
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 1));

        $this->actingAs($admin)->get('/admin/news?translation=approved')
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 1)->where('posts.data.0.title', 'Otvaranje sale'));
    }

    public function test_create_and_edit_screens_render_with_preview_link(): void
    {
        $post = NewsPost::factory()->create(['slug' => ['sr' => 'moja-vest', 'en' => 'my-news'], 'published_at' => Carbon::parse('2026-07-01 08:30:00', 'UTC')]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/news/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/news/Form')->where('post', null)->where('timezone', 'Europe/Belgrade'));

        $this->actingAs($admin)->get("/admin/news/{$post->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/news/Form')
                ->where('post.slug.sr', 'moja-vest')
                // 08:30 UTC in July is 10:30 in Belgrade (CEST, UTC+2).
                ->where('post.published_at', '2026-07-01T10:30')
                ->where('post.preview_url', url('/novosti/moja-vest')));
    }

    public function test_slug_format_is_validated(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['slug' => ['sr' => 'Nova Grupa Čoge', 'en' => 'bad_slug-']]))
            ->assertSessionHasErrors(['slug.sr', 'slug.en']);

        $this->assertDatabaseCount('news_posts', 0);
    }

    public function test_slug_must_be_unique_per_locale(): void
    {
        $existing = NewsPost::factory()->create(['slug' => ['sr' => 'zauzeto', 'en' => 'taken']]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['slug' => ['sr' => 'zauzeto', 'en' => 'free-en']]))
            ->assertSessionHasErrors(['slug.sr'])
            ->assertSessionDoesntHaveErrors(['slug.en']);

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['slug' => ['sr' => 'slobodno', 'en' => 'taken']]))
            ->assertSessionHasErrors(['slug.en']);

        // The same text in the other locale is fine (uniqueness is per locale).
        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['slug' => ['sr' => 'taken', 'en' => 'zauzeto']]))
            ->assertSessionHasNoErrors();

        // Updating a post may keep its own slug.
        $this->actingAs($admin)
            ->put("/admin/news/{$existing->id}", $this->payload(['slug' => ['sr' => 'zauzeto', 'en' => 'taken']]))
            ->assertSessionHasNoErrors();
    }

    public function test_scheduled_requires_a_future_date(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['status' => 'scheduled', 'published_at' => null]))
            ->assertSessionHasErrors(['published_at']);

        $past = now('Europe/Belgrade')->subHour()->format('Y-m-d\TH:i');
        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['status' => 'scheduled', 'published_at' => $past]))
            ->assertSessionHasErrors(['published_at']);

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['status' => 'scheduled', 'published_at' => '21.11.2026 10:00']))
            ->assertSessionHasErrors(['published_at']);

        $this->assertDatabaseCount('news_posts', 0);
    }

    public function test_publish_is_blocked_without_approved_english(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['status' => 'published']))
            ->assertRedirect()
            ->assertSessionHas('error');

        $post = NewsPost::query()->sole();
        $this->assertSame(NewsStatus::Draft, $post->status);
        $this->assertNotSame(TranslationStatus::Approved, $post->translation_status);
    }

    public function test_confirming_english_requires_english_title_and_slug(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['title' => ['en' => ''], 'slug' => ['en' => ''], 'english_confirmed' => true]))
            ->assertSessionHasErrors(['title.en', 'slug.en']);
    }

    public function test_publishing_with_approved_english_sets_date_author_and_logs(): void
    {
        Carbon::setTestNow('2026-11-21 12:00:00');
        $admin = $this->admin();
        $cover = Media::factory()->create(['collection' => MediaCollection::News]);

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['status' => 'published', 'english_confirmed' => true, 'cover_media_id' => $cover->id, 'is_demo' => true]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $post = NewsPost::query()->sole();
        $this->assertSame(NewsStatus::Published, $post->status);
        $this->assertSame(TranslationStatus::Approved, $post->translation_status);
        $this->assertTrue($post->published_at->equalTo(Carbon::parse('2026-11-21 12:00:00')));
        $this->assertSame($admin->id, $post->author_id);
        $this->assertSame($cover->id, $post->cover_media_id);
        $this->assertTrue($post->is_demo);
        $this->assertSame('new-yoga-group', $post->getTranslation('slug', 'en'));
        $this->assertTrue(ActivityLog::query()->where('action', 'content.created')->where('subject_id', $post->id)->exists());

        Carbon::setTestNow();
    }

    public function test_scheduled_post_stores_utc_and_is_not_public_before_its_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-21 10:00:00', 'UTC'));
        config(['fitsport.show_demo_content' => false]);

        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload([
                'status' => 'scheduled',
                // 22.11.2026 09:00 in Belgrade (CET, UTC+1) = 08:00 UTC.
                'published_at' => '2026-11-22T09:00',
                'english_confirmed' => true,
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $post = NewsPost::query()->sole();
        $this->assertSame(NewsStatus::Scheduled, $post->status);
        $this->assertSame('2026-11-22 08:00:00', $post->published_at->utc()->format('Y-m-d H:i:s'));

        auth()->logout();
        $this->get('/novosti/nova-grupa-joge')->assertNotFound();
        $this->get('/en/news/new-yoga-group')->assertNotFound();

        Carbon::setTestNow(Carbon::parse('2026-11-22 08:01:00', 'UTC'));
        $this->get('/novosti/nova-grupa-joge')->assertOk();

        Carbon::setTestNow();
    }

    public function test_dst_summer_time_is_converted_correctly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-21 10:00:00', 'UTC'));

        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['status' => 'scheduled', 'published_at' => '2027-07-10T09:00', 'english_confirmed' => true]))
            ->assertSessionHasNoErrors();

        // CEST is UTC+2.
        $this->assertSame('2027-07-10 07:00:00', NewsPost::query()->sole()->published_at->utc()->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }

    public function test_cover_must_come_from_news_or_general_collection(): void
    {
        $gallery = Media::factory()->create(['collection' => MediaCollection::Gallery]);

        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['cover_media_id' => $gallery->id]))
            ->assertSessionHasErrors(['cover_media_id']);
    }

    public function test_editing_serbian_title_sends_english_back_and_unpublishes(): void
    {
        $post = NewsPost::factory()->published()->approved()->create(['slug' => ['sr' => 'stara', 'en' => 'old']]);

        $this->actingAs($this->admin())
            ->put("/admin/news/{$post->id}", $this->payload([
                'title' => ['sr' => 'Promenjen naslov', 'en' => $post->getTranslation('title', 'en')],
                'slug' => ['sr' => 'stara', 'en' => 'old'],
                'excerpt' => $post->getTranslations('excerpt'),
                'body' => $post->getTranslations('body'),
                'status' => 'published',
            ]))
            ->assertRedirect();

        $post->refresh();
        $this->assertSame(TranslationStatus::NeedsTranslation, $post->translation_status);
        $this->assertSame(NewsStatus::Draft, $post->status);
    }

    public function test_clearing_english_excerpt_removes_it(): void
    {
        $post = NewsPost::factory()->create(['slug' => ['sr' => 'vest-x', 'en' => 'news-x']]);

        $this->actingAs($this->admin())
            ->put("/admin/news/{$post->id}", $this->payload(['slug' => ['sr' => 'vest-x', 'en' => 'news-x'], 'excerpt' => ['sr' => 'Opis', 'en' => '']]))
            ->assertSessionHasNoErrors();

        $this->assertSame('', $post->refresh()->getTranslation('excerpt', 'en', false));
    }

    public function test_admin_can_delete(): void
    {
        $post = NewsPost::factory()->create();

        $this->actingAs($this->admin())->delete("/admin/news/{$post->id}")->assertRedirect('/admin/news');

        $this->assertModelMissing($post);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.deleted')->exists());
    }
}
