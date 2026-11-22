<?php

namespace Tests\Feature\Domain;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use App\Services\ContentCache;
use App\Services\Media\MediaUploadService;
use Database\Seeders\CentarArchiveSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * The full Octagon photo archive goes into the Centar gallery for the owner to prune.
 * Uses a two-photo fixture archive so the test stays fast.
 */
class CentarArchiveSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $diskRoot;

    private string $archive;

    protected function setUp(): void
    {
        parent::setUp();

        $tag = getmypid().'-'.Str::random(8);
        $this->diskRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fitsport-archive-disk-'.$tag;
        $this->archive = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fitsport-archive-src-'.$tag;
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $this->diskRoot, 'throw' => false]));
        File::ensureDirectoryExists($this->archive);

        foreach (['arhiva-a.jpg', 'arhiva-b.jpg'] as $i => $file) {
            $image = imagecreatetruecolor(320, 200);
            imagefill($image, 0, 0, imagecolorallocate($image, 40 * ($i + 1), 80, 120));
            imagejpeg($image, $this->archive.DIRECTORY_SEPARATOR.$file, 80);
        }
        File::put($this->archive.DIRECTORY_SEPARATOR.'arhiva.json', json_encode([
            'arhiva-a.jpg' => ['source' => 'https://octagonpancevo.rs/slike/galerija/a.jpg', 'caption' => 'Teretana'],
            'arhiva-b.jpg' => ['source' => 'https://octagonpancevo.rs/slike/galerija/b.jpg', 'caption' => 'Svlačionice'],
        ]));

        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);
        File::deleteDirectory($this->archive);

        parent::tearDown();
    }

    private function archiveSeeder(): CentarArchiveSeeder
    {
        return new CentarArchiveSeeder(app(MediaUploadService::class), app(ContentCache::class), $this->archive);
    }

    public function test_adds_every_archive_photo_to_the_centar_gallery_without_credit(): void
    {
        $this->archiveSeeder()->run();

        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();
        $photos = Media::query()->where('location_id', $centar->id)->orderBy('sort_order')->get();

        $this->assertCount(2, $photos);
        foreach ($photos as $photo) {
            $this->assertSame(MediaCollection::Gallery, $photo->collection);
            $this->assertFalse($photo->is_demo);
            $this->assertNull($photo->credit);
            $this->assertStringStartsWith('https://octagonpancevo.rs/', $photo->source_url);
            Storage::disk('public')->assertExists($photo->path);
        }
        $this->assertSame('Fit Sport Centar, Svlačionice', $photos[1]->getTranslation('alt', 'sr'));
        $this->assertSame('Fit Sport Centar, Changing rooms', $photos[1]->getTranslation('alt', 'en'));
    }

    public function test_skips_photos_already_in_the_library(): void
    {
        $this->archiveSeeder()->run();
        $this->archiveSeeder()->run();

        $this->assertSame(2, Media::query()->count());
    }

    public function test_fails_loudly_without_the_club(): void
    {
        Location::query()->where('slug', 'centar-pancevo')->delete();

        $this->expectException(RuntimeException::class);
        $this->archiveSeeder()->run();
    }
}
