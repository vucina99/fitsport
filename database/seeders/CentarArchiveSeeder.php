<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use App\Services\ContentCache;
use App\Services\Media\MediaUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Every remaining photo from octagonpancevo.rs, added to the Centar gallery so the
 * owner can delete the ones he does not want in the CMS (owner, 22.11.2026).
 * Runs after CentarMediaSeeder; not part of DatabaseSeeder because it processes
 * about 180 images. Photos already in the library (matched by original URL) are
 * skipped. Run it once: a photo deleted in the CMS would be uploaded again on a rerun.
 *
 *   php artisan db:seed --class=CentarArchiveSeeder
 */
class CentarArchiveSeeder extends ContentSeeder
{
    /** English alt text for the captions used on the old site. */
    private const CAPTIONS_EN = [
        'Teretana' => 'Gym floor',
        'Svlačionice' => 'Changing rooms',
        'Trenerke' => 'Coaches',
        'Kardio' => 'Cardio area',
        'Funkcionalni trening' => 'Functional training',
        'Individualni trening' => 'Personal training',
        'Pilates' => 'Pilates',
        'Tegovi' => 'Weights',
        'Trenažeri' => 'Machines',
        'Višenamenske klupe' => 'Multi-purpose benches',
        'Višenamenske sprave' => 'Multi-purpose machines',
        'Kombinovane sprave' => 'Combined machines',
        'Šipke' => 'Barbells',
        'Trake i bicikli' => 'Treadmills and bikes',
        'Lutka za trening' => 'Training dummy',
        'Ring' => 'Ring',
        'Džakovi' => 'Punching bags',
        'Benč' => 'Bench press',
        'Biceps pregib šipkom' => 'Barbell biceps curl',
        'Gladijator' => 'Gladiator machine',
        'Pec deck i šipke' => 'Pec deck and barbells',
    ];

    private string $directory;

    public function __construct(
        private readonly MediaUploadService $uploads,
        private readonly ContentCache $cache,
        ?string $directory = null,
    ) {
        $this->directory = $directory ?? public_path('img/octagon/arhiva');
    }

    public function run(): void
    {
        $manifest = json_decode((string) file_get_contents($this->directory.'/arhiva.json'), true, flags: JSON_THROW_ON_ERROR);
        $centar = Location::query()->where('slug', 'centar-pancevo')->first()
            ?? throw new RuntimeException('Location centar-pancevo is missing; run LocationSeeder first.');

        $order = (int) Media::query()->where('location_id', $centar->id)->max('sort_order');

        foreach ($manifest as $file => $row) {
            if (Media::query()->where('source_url', $row['source'])->exists()) {
                continue;
            }

            $caption = (string) $row['caption'];
            $this->uploads->upload(
                new UploadedFile($this->directory.'/'.$file, $file, 'image/jpeg', null, true),
                [
                    'alt' => [
                        'sr' => "Fit Sport Centar, {$caption}",
                        'en' => 'Fit Sport Centar, '.(self::CAPTIONS_EN[$caption] ?? $caption),
                    ],
                    'credit' => null,
                    'source_url' => $row['source'],
                    'is_demo' => false,
                    'collection' => MediaCollection::Gallery,
                    'location_id' => $centar->id,
                    'sort_order' => ++$order,
                ],
            );
        }

        $this->cache->flush();
    }
}
