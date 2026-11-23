<?php

namespace Tests\Feature\Domain;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use App\Models\Trainer;
use App\Support\LocalizedRoutes;
use Database\Seeders\CentarMediaSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The owner's photo selection is uploaded once through the media pipeline
 * with its source, and becomes the Centar gallery and hero (owner, 23.11.2026),
 * and give the coaches their portraits.
 */
class CentarMediaSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $diskRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diskRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fitsport-centar-'.getmypid().'-'.Str::random(8);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $this->diskRoot, 'throw' => false]));

        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);

        parent::tearDown();
    }

    public function test_every_source_file_exists_and_points_to_the_octagon_site(): void
    {
        $sources = json_decode((string) file_get_contents(public_path('img/octagon/sources.json')), true, flags: JSON_THROW_ON_ERROR);
        $content = require database_path('seeders/Content/CentarMediaContent.php');

        $keys = [...array_keys($content['gallery']), ...array_values($content['trainers'])];
        $this->assertEqualsCanonicalizing(array_map(fn (string $key) => "{$key}.jpg", $keys), array_keys($sources));
        $this->assertArrayHasKey($content['hero'], $content['gallery']);

        foreach ($sources as $file => $entry) {
            $this->assertFileExists(public_path("img/octagon/{$file}"));
            $this->assertStringStartsWith('https://octagonpancevo.rs/slike/', $entry['source'], $file);
            $this->assertNotEmpty($entry['caption'], $file);

            [$width] = getimagesize(public_path("img/octagon/{$file}"));
            $this->assertLessThanOrEqual(2000, $width, $file);
            // No thumbnails: every gallery photo is large enough to fill a tile and the lightbox.
            $this->assertGreaterThanOrEqual(900, $width, $file);
        }
        $this->assertSame(count($sources), count(array_unique(array_column($sources, 'source'))), 'One file per source photo');
    }

    public function test_uploads_the_owners_selection_once_and_sets_the_hero(): void
    {
        // Image processing is slow, so one test covers a double run and the rendered page.
        $this->seed(CentarMediaSeeder::class);
        $this->seed(CentarMediaSeeder::class);

        $content = require database_path('seeders/Content/CentarMediaContent.php');
        $this->assertSame('centar-pancevo', $content['location']);
        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();

        $gallery = Media::query()->inCollection(MediaCollection::Gallery)->orderBy('sort_order')->get();
        $this->assertCount(count($content['gallery']), $gallery);
        // The owner keeps exactly the photos in public/img/octagon (22.11.2026): no coach portraits.
        $this->assertCount(27, $content['gallery']);
        $this->assertSame(0, Media::query()->inCollection(MediaCollection::Trainer)->count());
        $this->assertSame(count($content['gallery']), Media::query()->count(), 'A second run uploads nothing new');

        foreach (Media::all() as $media) {
            $this->assertFalse($media->is_demo);
            // Own photos carry no credit line (owner's choice).
            $this->assertNull($media->credit);
            $this->assertStringStartsWith('https://octagonpancevo.rs/slike/', $media->source_url);
            $this->assertNotEmpty($media->getTranslation('alt', 'sr', false));
            $this->assertNotEmpty($media->getTranslation('alt', 'en', false));
            Storage::disk('public')->assertExists($media->path);
            foreach ($media->variants as $variant) {
                Storage::disk('public')->assertExists($variant);
            }
        }

        foreach ($gallery as $index => $media) {
            $this->assertSame($centar->id, $media->location_id);
            $this->assertSame($index + 1, $media->sort_order);
        }
        $this->assertSame(array_values($content['gallery'])[0], $gallery[0]->getTranslations('alt'));

        $hero = $centar->heroMedia;
        $this->assertNotNull($hero);
        $this->assertSame('https://octagonpancevo.rs/slike/galerija/octagon-teretana-14.jpg', $hero->source_url);
        $this->assertFalse($hero->is_demo);

        foreach (['ognjen-dragojerac', 'biljana-regoje', 'ivan-tanasic'] as $slug) {
            $this->assertNull(Trainer::query()->where('slug', $slug)->sole()->photo_media_id, $slug);
        }

        // Nova Misa keeps no photos from this set.
        $this->assertSame(0, Media::query()->where('location_id', Location::query()->where('slug', 'nova-misa-pancevo')->value('id'))->count());

        // Real photos keep the club page indexable and fill its gallery even with demo content off.
        config(['seo.allow_indexing' => true, 'fitsport.show_demo_content' => false]);
        $response = $this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'centar-pancevo']))->assertOk();
        preg_match('#<meta name="robots" content="([^"]*)"#', $response->getContent(), $m);
        $this->assertSame('index, follow, max-image-preview:large', $m[1] ?? null);
        // Every club photo reaches the page so the lightbox can step through all of them.
        $this->assertCount(27, $response->viewData('page')['props']['gallery']);
        $this->assertSame(27, $response->viewData('page')['props']['galleryTotal']);
    }

    public function test_fails_loudly_when_the_club_is_missing(): void
    {
        Location::query()->where('slug', 'centar-pancevo')->delete();

        $this->expectException(ModelNotFoundException::class);
        $this->seed(CentarMediaSeeder::class);
    }
}
