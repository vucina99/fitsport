<?php

namespace Tests\Feature\Admin;

use App\Enums\MediaCollection;
use App\Enums\NewsStatus;
use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\Admin\ContentEditor;
use App\Services\Media\MediaUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NewsCrudTest extends TestCase
{
    use RefreshDatabase;

    private string $diskRoot;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        // A fake public disk in its own temp directory (like Storage::fake, but
        // safe when several test processes run at the same time).
        $this->diskRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fitsport-news-'.getmypid().'-'.Str::random(8);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $this->diskRoot, 'url' => '/storage', 'throw' => false]));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);

        parent::tearDown();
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
            'published_at' => null,
            'status' => 'draft',
            'is_demo' => false,
            'is_indexable' => false,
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

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['status' => 'published', 'english_confirmed' => true, 'is_demo' => true]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $post = NewsPost::query()->sole();
        $this->assertSame(NewsStatus::Published, $post->status);
        $this->assertSame(TranslationStatus::Approved, $post->translation_status);
        $this->assertTrue($post->published_at->equalTo(Carbon::parse('2026-11-21 12:00:00')));
        $this->assertSame($admin->id, $post->author_id);
        $this->assertNull($post->cover_media_id);
        $this->assertTrue($post->is_demo);
        $this->assertSame('new-yoga-group', $post->getTranslation('slug', 'en'));
        $this->assertTrue(ActivityLog::query()->where('action', 'content.created')->where('subject_id', $post->id)->exists());

        Carbon::setTestNow();
    }

    public function test_indexing_is_off_unless_the_editor_checks_it(): void
    {
        $admin = $this->admin();

        // An older admin tab that does not send the field at all: the post stays out of Google.
        $payload = $this->payload();
        unset($payload['is_indexable']);
        $this->actingAs($admin)->post('/admin/news', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse(NewsPost::query()->sole()->is_indexable);
    }

    public function test_the_indexing_checkbox_is_saved_shown_and_can_be_turned_off(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/news', $this->payload(['is_indexable' => true]))->assertRedirect();
        $post = NewsPost::query()->sole();
        $this->assertTrue($post->is_indexable);

        $this->actingAs($admin)->get("/admin/news/{$post->id}/edit")
            ->assertInertia(fn (Assert $page) => $page->where('post.is_indexable', true));
        $this->actingAs($admin)->get('/admin/news')
            ->assertInertia(fn (Assert $page) => $page->where('posts.data.0.is_indexable', true));

        $this->actingAs($admin)->put("/admin/news/{$post->id}", $this->payload(['is_indexable' => false]))->assertRedirect();
        $this->assertFalse($post->fresh()->is_indexable);
    }

    public function test_the_indexing_flag_must_be_a_boolean(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['is_indexable' => 'mozda']))
            ->assertSessionHasErrors('is_indexable');

        $this->assertSame(0, NewsPost::query()->count());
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

    public function test_cover_upload_creates_a_news_media_record_linked_to_the_post(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900)]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $post = NewsPost::query()->sole();
        $cover = Media::query()->sole();

        $this->assertSame($cover->id, $post->cover_media_id);
        $this->assertSame(MediaCollection::News, $cover->collection);
        $this->assertSame($admin->id, $cover->uploaded_by);
        // The alt text is the post title in both languages.
        $this->assertSame('Nova grupa joge', $cover->getTranslation('alt', 'sr'));
        $this->assertSame('New yoga group', $cover->getTranslation('alt', 'en'));
        $this->assertSame([1600, 900], [$cover->width, $cover->height]);

        foreach ($cover->allPaths() as $path) {
            Storage::disk('public')->assertExists($path);
        }

        $this->actingAs($admin)->get("/admin/news/{$post->id}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.cover.url', $cover->variantUrl('sm'))
                ->where('post.cover.alt', 'Nova grupa joge'));
    }

    public function test_a_new_cover_replaces_the_old_one_and_deletes_its_files(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('first.jpg', 1600, 900)]))
            ->assertSessionHasNoErrors();

        $post = NewsPost::query()->sole();
        $old = $post->cover;
        $oldPaths = $old->allPaths();

        // Forms with a file are sent as POST with a spoofed PUT.
        $this->actingAs($admin)
            ->post("/admin/news/{$post->id}", $this->payload([
                '_method' => 'put',
                'cover' => UploadedFile::fake()->image('second.png', 1920, 1080),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $post->refresh();
        $new = Media::query()->sole();
        $this->assertSame($new->id, $post->cover_media_id);
        $this->assertNotSame($old->id, $new->id);
        $this->assertModelMissing($old);
        foreach ($oldPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        foreach ($new->allPaths() as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_an_update_without_a_file_keeps_the_cover(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900)]));

        $post = NewsPost::query()->sole();
        $coverId = $post->cover_media_id;

        $this->actingAs($admin)
            ->put("/admin/news/{$post->id}", $this->payload(['title' => ['sr' => 'Drugi naslov']]))
            ->assertSessionHasNoErrors();

        $this->assertSame($coverId, $post->refresh()->cover_media_id);
        $this->assertSame(1, Media::query()->count());
    }

    public function test_remove_cover_clears_it_and_deletes_the_files(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900)]));

        $post = NewsPost::query()->sole();
        $paths = $post->cover->allPaths();

        $this->actingAs($admin)
            ->put("/admin/news/{$post->id}", $this->payload(['remove_cover' => true]))
            ->assertSessionHasNoErrors();

        $this->assertNull($post->refresh()->cover_media_id);
        $this->assertSame(0, Media::query()->count());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_a_cover_still_used_by_another_post_is_not_deleted(): void
    {
        $shared = app(MediaUploadService::class)->upload(UploadedFile::fake()->image('shared.jpg', 1600, 900), ['collection' => MediaCollection::News]);
        $first = NewsPost::factory()->create(['cover_media_id' => $shared->id, 'slug' => ['sr' => 'prva', 'en' => 'first']]);
        $second = NewsPost::factory()->create(['cover_media_id' => $shared->id]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put("/admin/news/{$first->id}", $this->payload(['slug' => ['sr' => 'prva', 'en' => 'first'], 'remove_cover' => true]))
            ->assertSessionHasNoErrors();

        $this->assertNull($first->refresh()->cover_media_id);
        $this->assertModelExists($shared);
        Storage::disk('public')->assertExists($shared->path);

        // Once the last post using it is deleted, the photo goes too.
        $this->actingAs($admin)->delete("/admin/news/{$second->id}")->assertRedirect('/admin/news');
        $this->assertModelMissing($shared);
        Storage::disk('public')->assertMissing($shared->path);
    }

    /**
     * @return array<string, array{0: \Closure(): UploadedFile}>
     */
    public static function invalidCovers(): array
    {
        return [
            'php text named jpg' => [fn () => UploadedFile::fake()->createWithContent('cover.jpg', '<'.'?php echo "x";')],
            'pdf' => [fn () => UploadedFile::fake()->create('cover.pdf', 10, 'application/pdf')],
            'gif' => [fn () => UploadedFile::fake()->image('cover.gif', 1600, 900)],
            'oversized' => [fn () => UploadedFile::fake()->image('cover.jpg', 1600, 900)->size((int) config('fitsport.uploads.max_kb') + 1)],
        ];
    }

    /**
     * @param  \Closure(): UploadedFile  $file
     */
    #[DataProvider('invalidCovers')]
    public function test_invalid_cover_files_are_rejected(\Closure $file): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload(['cover' => $file()]))
            ->assertSessionHasErrors(['cover']);

        $this->assertDatabaseCount('news_posts', 0);
        $this->assertSame(0, Media::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_failed_validation_does_not_store_the_uploaded_cover(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/news', $this->payload([
                'slug' => ['sr' => 'Los Slug'],
                'cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900),
            ]))
            ->assertSessionHasErrors(['slug.sr']);

        $this->assertSame(0, Media::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_photo_the_server_cannot_process_is_reported_on_the_cover_field(): void
    {
        $this->mock(MediaUploadService::class, fn ($mock) => $mock->shouldReceive('upload')
            ->andThrow(ValidationException::withMessages(['file' => 'Slika nije mogla da se obradi. Pokušajte sa drugom datotekom.'])));

        $this->actingAs($this->admin())
            ->from('/admin/news/create')
            ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900)]))
            ->assertRedirect('/admin/news/create')
            ->assertSessionHasErrors(['cover' => 'Slika nije mogla da se obradi. Pokušajte sa drugom datotekom.'])
            ->assertSessionDoesntHaveErrors('file');

        $this->assertSame(0, NewsPost::query()->count());
    }

    public function test_a_save_that_fails_after_the_upload_leaves_no_cover_behind(): void
    {
        $this->withoutExceptionHandling();
        $this->mock(ContentEditor::class, fn ($mock) => $mock->shouldReceive('save')->andThrow(new \RuntimeException('database went away')));

        try {
            $this->actingAs($this->admin())
                ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900)]));
            $this->fail('The save should have failed.');
        } catch (\RuntimeException $e) {
            $this->assertSame('database went away', $e->getMessage());
        }

        $this->assertSame(0, Media::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_deleting_a_post_deletes_its_cover(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->post('/admin/news', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1600, 900)]));

        $post = NewsPost::query()->sole();
        $cover = $post->cover;
        $paths = $cover->allPaths();

        $this->actingAs($admin)->delete("/admin/news/{$post->id}")->assertRedirect('/admin/news');

        $this->assertModelMissing($post);
        $this->assertModelMissing($cover);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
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
