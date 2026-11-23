<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use App\Models\Trainer;
use App\Services\ContentCache;
use App\Services\Media\MediaUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Real Centar photos (formerly Octagon) from public/img/octagon: the gallery,
 * the Centar hero and the coach portraits. Uploads each file once through the
 * normal media pipeline (variants, webp), matched by its original source URL,
 * so it is safe to run again. Not part of DatabaseSeeder (image processing is
 * slow and tests seed constantly):
 *
 *   php artisan db:seed --class=CentarMediaSeeder
 */
class CentarMediaSeeder extends ContentSeeder
{
    public function __construct(
        private readonly MediaUploadService $uploads,
        private readonly ContentCache $cache,
    ) {}

    public function run(): void
    {
        $data = $this->content('CentarMediaContent');
        $sources = json_decode((string) file_get_contents(public_path('img/octagon/sources.json')), true, flags: JSON_THROW_ON_ERROR);
        // The owner assigned these photos to Nova Misa (23.11.2026).
        $centar = Location::query()->where('slug', $data['location'])->firstOrFail();

        $order = 0;
        $ids = [];
        foreach ($data['gallery'] as $key => $alt) {
            $ids[$key] = $this->photo($key, $sources, $data['credit'], [
                'alt' => $alt,
                'collection' => MediaCollection::Gallery,
                'location_id' => $centar->id,
                'sort_order' => ++$order,
            ])->id;
        }

        $centar->forceFill(['hero_media_id' => $ids[$data['hero']]])->save();

        foreach ($data['trainers'] as $slug => $key) {
            $trainer = Trainer::query()->where('slug', $slug)->firstOrFail();
            $media = $this->photo($key, $sources, $data['credit'], [
                'alt' => [
                    'sr' => $trainer->name.', '.mb_strtolower((string) $trainer->getTranslation('role', 'sr')),
                    'en' => $trainer->name.', '.mb_strtolower((string) $trainer->getTranslation('role', 'en')),
                ],
                'collection' => MediaCollection::Trainer,
                'location_id' => null,
                'sort_order' => 0,
            ]);
            $trainer->forceFill(['photo_media_id' => $media->id])->save();
        }

        $this->cache->flush();
    }

    /**
     * Upload once (matched by source URL), then keep alt text, club and order in sync.
     *
     * @param  array<string, array{source: string, caption: string}>  $sources
     * @param  array<string, mixed>  $attributes
     */
    private function photo(string $key, array $sources, ?string $credit, array $attributes): Media
    {
        $file = "{$key}.jpg";
        $source = $sources[$file]['source'] ?? throw new RuntimeException("{$file} is missing from public/img/octagon/sources.json");

        $media = Media::query()->where('is_demo', false)->where('source_url', $source)->first()
            ?? $this->uploads->upload(
                new UploadedFile(public_path("img/octagon/{$file}"), $file, 'image/jpeg', null, true),
                $attributes + ['credit' => $credit, 'source_url' => $source, 'is_demo' => false],
            );

        $media->forceFill($attributes + ['credit' => $credit])->save();

        return $media;
    }
}
