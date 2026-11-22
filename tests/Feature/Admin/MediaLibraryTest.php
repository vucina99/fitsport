<?php

namespace Tests\Feature\Admin;

use App\Enums\MediaCollection;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\Partner;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function upload(User $admin, array $files, array $extra = []): TestResponse
    {
        return $this->actingAs($admin)->post('/admin/media', ['files' => $files, 'collection' => 'gallery', ...$extra]);
    }

    public function test_guests_and_inactive_admins_cannot_use_the_library(): void
    {
        $this->get('/admin/media')->assertRedirect('/admin/login');
        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('a.jpg')], 'collection' => 'gallery'])->assertRedirect('/admin/login');
        $this->getJson('/admin/media/picker')->assertUnauthorized();
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/media')->assertRedirect('/admin/login');
        $this->assertDatabaseCount('media', 0);
    }

    public function test_upload_reencodes_and_stores_original_and_webp_variants(): void
    {
        $admin = $this->admin();
        $location = Location::factory()->create();

        $this->upload($admin, [UploadedFile::fake()->image('Trening sala.JPG', 1200, 800)], [
            'location_id' => $location->id, 'is_demo' => true, 'credit' => 'Foto: Fit Sport',
        ])->assertRedirect()->assertSessionHas('success')->assertSessionHasNoErrors();

        $media = Media::query()->sole();
        $this->assertSame(MediaCollection::Gallery, $media->collection);
        $this->assertSame($location->id, $media->location_id);
        $this->assertTrue($media->is_demo);
        $this->assertSame('Foto: Fit Sport', $media->credit);
        $this->assertSame($admin->id, $media->uploaded_by);
        $this->assertStringStartsWith('media/', $media->path);
        $this->assertStringEndsWith('.jpg', $media->path);
        $this->assertStringNotContainsString('Trening', $media->path, 'client file names are never used on disk');
        $this->assertSame(['sm', 'md', 'lg'], array_keys($media->variants));

        foreach ($media->allPaths() as $path) {
            Storage::disk('public')->assertExists($path);
        }
        foreach ($media->variants as $path) {
            $this->assertStringEndsWith('.webp', $path);
        }

        $log = ActivityLog::query()->where('action', 'media.uploaded')->sole();
        $this->assertSame([$media->id], $log->properties['ids']);
    }

    public function test_multiple_files_are_uploaded_in_one_request(): void
    {
        $this->upload($this->admin(), [
            UploadedFile::fake()->image('a.png', 400, 300),
            UploadedFile::fake()->image('b.webp', 400, 300),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('media', 2);
        $this->assertSame(['image/png', 'image/webp'], Media::query()->orderBy('id')->pluck('mime')->all());
    }

    public function test_json_upload_returns_resources(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/admin/media', ['files' => [UploadedFile::fake()->image('a.jpg', 300, 200)], 'collection' => 'news'])
            ->assertCreated()
            ->assertJsonStructure(['data' => [['id', 'url', 'thumb', 'alt' => ['sr', 'en'], 'width', 'height', 'collection', 'collection_label', 'location_id', 'is_demo']]])
            ->assertJsonPath('data.0.collection', 'news');
    }

    /**
     * @return array<string, array{0: \Closure(): UploadedFile}>
     */
    public static function invalidFiles(): array
    {
        return [
            'pdf document' => [fn () => UploadedFile::fake()->create('cenovnik.pdf', 20, 'application/pdf')],
            'svg image' => [fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><circle r="4"/></svg>')],
            // Harmless PHP source (no shell call) so antivirus tools do not quarantine this test file.
            'php disguised as jpg' => [fn () => UploadedFile::fake()->createWithContent('not-an-image.jpg', '<'.'?php echo "not an image";')],
            'oversize image' => [fn () => UploadedFile::fake()->image('huge.jpg', 100, 100)->size(9000)],
            'gif not allowed' => [fn () => UploadedFile::fake()->image('anim.gif', 50, 50)],
        ];
    }

    #[DataProvider('invalidFiles')]
    public function test_invalid_uploads_are_rejected(\Closure $file): void
    {
        $this->upload($this->admin(), [$file()])->assertSessionHasErrors(['files.0']);

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_requires_files_and_a_valid_collection(): void
    {
        $this->actingAs($this->admin())->post('/admin/media', ['files' => [], 'collection' => 'bogus'])
            ->assertSessionHasErrors(['files', 'collection']);
    }

    public function test_index_filters_by_collection_location_and_demo_and_shows_usage(): void
    {
        $location = Location::factory()->create();
        $hero = Media::factory()->create(['collection' => MediaCollection::Hero, 'location_id' => $location->id]);
        $location->update(['hero_media_id' => $hero->id]);
        Media::factory()->demo()->create(['collection' => MediaCollection::Gallery]);
        Media::factory()->create(['collection' => MediaCollection::Gallery]);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/media?collection=hero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/media/Index')
                ->has('media.data', 1)
                ->where('media.data.0.id', $hero->id)
                ->has('media.data.0.used_in', 1));

        $this->actingAs($admin)->get("/admin/media?location={$location->id}")
            ->assertInertia(fn (Assert $page) => $page->has('media.data', 1));

        $this->actingAs($admin)->get('/admin/media?demo=1')
            ->assertInertia(fn (Assert $page) => $page->has('media.data', 1)->where('media.data.0.is_demo', true));
    }

    public function test_gallery_images_require_alt_text_in_both_languages(): void
    {
        $media = Media::factory()->create(['collection' => MediaCollection::General, 'alt' => null]);

        $this->actingAs($this->admin())
            ->put("/admin/media/{$media->id}", ['collection' => 'gallery', 'alt' => ['sr' => '', 'en' => '']])
            ->assertSessionHasErrors(['alt.sr', 'alt.en']);
    }

    public function test_metadata_update_persists(): void
    {
        $media = Media::factory()->create(['collection' => MediaCollection::General]);
        $location = Location::factory()->create();

        $this->actingAs($this->admin())
            ->put("/admin/media/{$media->id}", [
                'collection' => 'gallery',
                'alt' => ['sr' => 'Sprava za veslanje', 'en' => 'Rowing machine'],
                'caption' => ['sr' => 'Kardio zona', 'en' => ''],
                'credit' => 'Fit Sport',
                'license' => 'Vlasništvo kluba',
                'source_url' => 'https://www.fitsport.co.rs/',
                'location_id' => $location->id,
                'is_demo' => true,
                'sort_order' => 5,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $media->refresh();
        $this->assertSame(MediaCollection::Gallery, $media->collection);
        $this->assertSame('Rowing machine', $media->getTranslation('alt', 'en'));
        $this->assertSame('', $media->getTranslation('caption', 'en', false));
        $this->assertSame($location->id, $media->location_id);
        $this->assertTrue($media->is_demo);
        $this->assertSame(5, $media->sort_order);
    }

    public function test_source_url_must_be_http_or_https(): void
    {
        $media = Media::factory()->create(['collection' => MediaCollection::General]);

        $this->actingAs($this->admin())
            ->put("/admin/media/{$media->id}", ['collection' => 'general', 'source_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['source_url']);
    }

    public function test_delete_removes_record_and_every_file(): void
    {
        $admin = $this->admin();
        $this->upload($admin, [UploadedFile::fake()->image('a.jpg', 600, 400)]);
        $media = Media::query()->sole();
        $paths = $media->allPaths();

        $this->actingAs($admin)->delete("/admin/media/{$media->id}")->assertRedirect()->assertSessionHas('success');

        $this->assertModelMissing($media);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        $this->assertTrue(ActivityLog::query()->where('action', 'media.deleted')->where('subject_id', $media->id)->exists());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function references(): array
    {
        return ['location hero' => ['location'], 'news cover' => ['news'], 'partner logo' => ['partner'], 'trainer photo' => ['trainer']];
    }

    #[DataProvider('references')]
    public function test_delete_is_blocked_while_the_image_is_referenced(string $kind): void
    {
        $media = Media::factory()->create();

        match ($kind) {
            'location' => Location::factory()->create(['hero_media_id' => $media->id]),
            'news' => NewsPost::factory()->create(['cover_media_id' => $media->id]),
            'partner' => Partner::factory()->create(['logo_media_id' => $media->id]),
            'trainer' => Trainer::factory()->create(['photo_media_id' => $media->id]),
        };

        $this->actingAs($this->admin())->delete("/admin/media/{$media->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($media);
    }

    public function test_picker_returns_paginated_filtered_json(): void
    {
        Media::factory()->count(2)->create(['collection' => MediaCollection::News, 'alt' => ['sr' => 'Joga grupa', 'en' => 'Yoga class']]);
        Media::factory()->create(['collection' => MediaCollection::Gallery]);

        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/admin/media/picker?collection=news')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'url', 'thumb', 'alt' => ['sr', 'en'], 'width', 'height', 'collection', 'collection_label', 'location_id', 'is_demo']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('data.0.collection', 'news')
            ->assertJsonPath('data.0.alt.en', 'Yoga class')
            ->assertJsonMissingPath('data.0.uploaded_by');

        $this->actingAs($admin)->getJson('/admin/media/picker?q=Joga')->assertJsonCount(2, 'data');
        $this->actingAs($admin)->getJson('/admin/media/picker')->assertJsonPath('meta.total', 3);
        $this->actingAs($admin)->getJson('/admin/media/picker?collection=bogus')->assertUnprocessable();
    }
}
