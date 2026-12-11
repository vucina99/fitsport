<?php

namespace Tests\Feature\Domain;

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\User;
use App\Services\Media\MediaUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MediaUploadServiceTest extends TestCase
{
    use RefreshDatabase;

    private MediaUploadService $service;

    private string $diskRoot;

    protected function setUp(): void
    {
        parent::setUp();

        // Isolated per-process disk: Storage::fake() shares one directory, which
        // races when several test processes run at the same time.
        $this->diskRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fitsport-media-'.getmypid().'-'.Str::random(8);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $this->diskRoot, 'throw' => false]));

        $this->service = app(MediaUploadService::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);

        parent::tearDown();
    }

    public function test_stores_reencoded_original_and_webp_variants(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 21));
        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('sala.jpg', 2000, 1200);

        $media = $this->service->upload($file, [
            'alt' => ['sr' => 'Zona za snagu', 'en' => 'Strength area'],
            'collection' => 'general',
            // Not a Media attribute any more (no location_id column); must be ignored.
            'location_id' => 1,
            'credit' => 'Fit Sport',
            'is_demo' => true,
        ], $user);

        $this->assertInstanceOf(Media::class, $media);
        $this->assertMatchesRegularExpression('#^media/2026/11/[0-9a-f-]{36}\.jpg$#', $media->path);
        Storage::disk('public')->assertExists($media->path);
        $this->assertSame(['sm', 'md', 'lg'], array_keys($media->variants));

        foreach (['sm' => 480, 'md' => 960, 'lg' => 1600] as $size => $width) {
            $path = $media->variants[$size];
            $this->assertStringEndsWith("-{$size}.webp", $path);
            Storage::disk('public')->assertExists($path);
            $info = getimagesizefromstring(Storage::disk('public')->get($path));
            $this->assertSame('image/webp', $info['mime']);
            $this->assertSame($width, $info[0]);
        }

        $this->assertSame('image/jpeg', $media->mime);
        $this->assertSame(2000, $media->width);
        $this->assertSame(1200, $media->height);
        $this->assertSame(MediaCollection::General, $media->collection);
        $this->assertSame($user->id, $media->uploaded_by);
        $this->assertArrayNotHasKey('location_id', $media->fresh()->getAttributes());
        $this->assertTrue($media->is_demo);
        $this->assertSame('Strength area', $media->getTranslation('alt', 'en'));
    }

    public function test_large_originals_are_scaled_down_and_small_images_are_not_upscaled(): void
    {
        $big = $this->service->upload(UploadedFile::fake()->image('big.png', 3000, 1500));
        $this->assertSame(2400, $big->width);
        $this->assertStringEndsWith('.png', $big->path);

        $small = $this->service->upload(UploadedFile::fake()->image('small.webp', 300, 200));
        $info = getimagesizefromstring(Storage::disk('public')->get($small->variants['lg']));
        $this->assertSame(300, $info[0]);
    }

    public function test_news_covers_are_centre_cropped_to_one_16_9_frame(): void
    {
        $portrait = $this->service->upload(UploadedFile::fake()->image('portrait.jpg', 1200, 2000), ['collection' => MediaCollection::News]);
        $this->assertSame([1200, 675], [$portrait->width, $portrait->height]);

        $wide = $this->service->upload(UploadedFile::fake()->image('wide.jpg', 3200, 1200), ['collection' => MediaCollection::News]);
        $this->assertSame([1600, 900], [$wide->width, $wide->height]);
        [$w, $h] = getimagesize(Storage::disk('public')->path($wide->variants['md']));
        $this->assertEqualsWithDelta(16 / 9, $w / $h, 0.01);

        // Other collections keep their own proportions.
        $general = $this->service->upload(UploadedFile::fake()->image('room.jpg', 1200, 2000), ['collection' => MediaCollection::General]);
        $this->assertSame([1200, 2000], [$general->width, $general->height]);
    }

    public function test_exif_metadata_is_stripped(): void
    {
        $jpeg = $this->jpegWithExif();
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $jpeg);
        $this->assertStringContainsString('Exif', $jpeg);

        $media = $this->service->upload($file);

        $stored = Storage::disk('public')->get($media->path);
        $this->assertStringNotContainsString('GPSSECRET', $stored);
        $this->assertStringNotContainsString('Exif', $stored);
    }

    public function test_rejects_non_images_disguised_as_images(): void
    {
        $file = UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "x"; ?>');

        $this->expectException(ValidationException::class);
        $this->service->upload($file);
    }

    public function test_rejects_disallowed_extensions_and_types(): void
    {
        $this->assertThrows(fn () => $this->service->upload(UploadedFile::fake()->image('anim.gif', 100, 100)), ValidationException::class);
        $this->assertThrows(fn () => $this->service->upload(UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')), ValidationException::class);
        // A real GIF renamed to .jpg passes the extension check but not the MIME check.
        $gif = UploadedFile::fake()->image('x.gif', 10, 10);
        $this->assertThrows(fn () => $this->service->upload(UploadedFile::fake()->createWithContent('x.jpg', file_get_contents($gif->getRealPath()))), ValidationException::class);
        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejects_files_over_the_size_limit(): void
    {
        config(['fitsport.uploads.max_kb' => 1]);
        $service = app(MediaUploadService::class);

        $this->expectException(ValidationException::class);
        $service->upload(UploadedFile::fake()->image('big.jpg', 1200, 1200)->size(2048));
    }

    public function test_delete_removes_record_and_files(): void
    {
        $media = $this->service->upload(UploadedFile::fake()->image('a.jpg', 800, 600));
        $paths = $media->allPaths();

        $this->service->delete($media);

        $this->assertSame(0, Media::count());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    private function jpegWithExif(): string
    {
        $img = imagecreatetruecolor(64, 64);
        ob_start();
        imagejpeg($img);
        $jpeg = (string) ob_get_clean();

        // Minimal APP1 Exif segment carrying a marker string.
        $payload = "Exif\x00\x00".'MM'."\x00\x2A\x00\x00\x00\x08".'GPSSECRET';
        $segment = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }
}
