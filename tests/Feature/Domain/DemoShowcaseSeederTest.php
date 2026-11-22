<?php

namespace Tests\Feature\Domain;

use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\Partner;
use App\Support\LocalizedRoutes;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * The design showcase fills pages with invented content. It must stay
 * labelled as demo, out of the index, and never touch production.
 */
class DemoShowcaseSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $diskRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diskRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fitsport-showcase-'.getmypid().'-'.Str::random(8);
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => $this->diskRoot, 'throw' => false]));

        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->diskRoot);

        parent::tearDown();
    }

    public function test_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            app(DemoShowcaseSeeder::class)->run();
            $this->fail('The showcase seeder ran in production.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('never runs in production', $e->getMessage());
        } finally {
            $this->app['env'] = 'testing';
        }

        $this->assertSame(0, Media::query()->count());
        $this->assertFalse(Location::query()->where('slug', 'nova-misa-pancevo')->value('is_demo'));
    }

    public function test_everything_it_writes_is_flagged_demo_kept_out_of_the_index_and_idempotent(): void
    {
        // Image processing is slow, so one test covers a double run and the rendered pages.
        $this->seed(DemoShowcaseSeeder::class);
        $this->seed(DemoShowcaseSeeder::class);

        $this->assertSame(11, Media::query()->where('is_demo', true)->count());
        $this->assertSame(0, Media::query()->where('is_demo', false)->count());
        foreach (Media::all() as $media) {
            $this->assertNotEmpty($media->credit);
            $this->assertNotEmpty($media->license);
            $this->assertStringStartsWith('https://commons.wikimedia.org/', $media->source_url);
            Storage::disk('public')->assertExists($media->path);
        }

        foreach (['nova-misa-pancevo', 'centar-pancevo'] as $slug) {
            $location = Location::query()->where('slug', $slug)->sole();
            $this->assertTrue($location->is_demo, $slug);
            $this->assertFalse($location->is_indexable, $slug);
            $this->assertNull($location->latitude, $slug);
            $this->assertNull($location->map_url, $slug);
            $this->assertNotNull($location->phone, $slug);
            $this->assertSame(7, $location->openingHours()->count(), $slug);
        }

        // The verified club keeps its real facts; only a demo photo is added.
        $big = Location::query()->where('slug', 'big-fashion-pancevo')->sole();
        $this->assertFalse($big->is_demo);
        $this->assertSame('+381 13 332 303', $big->phone);
        $this->assertTrue((bool) $big->heroMedia?->is_demo);

        $this->assertSame(6, NewsPost::query()->where('is_demo', true)->whereNotNull('cover_media_id')->count());
        $this->assertSame(0, NewsPost::query()->where('is_demo', false)->count());
        $this->assertSame(3, Partner::query()->where('is_demo', true)->count());
        $this->assertSame(0, Partner::query()->where('is_demo', false)->where('status', 'published')->count());
        $this->assertSame(6, NewsPost::query()->count());
        $this->assertSame(5, Partner::query()->count());

        // A demo hero photo keeps even the verified club out of the index.
        config(['seo.allow_indexing' => true, 'fitsport.show_demo_content' => true, 'fitsport.demo_preview_requires_auth' => false]);
        $html = $this->get(LocalizedRoutes::url('locations.show', 'sr', ['location' => 'big-fashion-pancevo']))->assertOk()->getContent();
        preg_match('#<meta name="robots" content="([^"]*)"#', $html, $m);
        $this->assertStringContainsString('noindex', $m[1] ?? '');

        // Switching demo content off hides every invented page.
        config(['fitsport.show_demo_content' => false, 'fitsport.demo_preview_requires_auth' => true]);
        $this->get('/lokacije/centar-pancevo')->assertNotFound();
        $this->get(LocalizedRoutes::url('news', 'sr'))->assertOk()->assertDontSee('Tae Bo i boks za rekreativce');
    }
}
