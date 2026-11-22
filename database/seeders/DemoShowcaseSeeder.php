<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\MediaCollection;
use App\Enums\NewsStatus;
use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\OpeningHour;
use App\Models\Partner;
use App\Services\ContentCache;
use App\Services\Media\MediaUploadService;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Local design preview: fills every page with invented content so the owner
 * can see the full design. Not part of DatabaseSeeder. Everything it writes
 * is is_demo, so it is labelled, noindex and hidden when demo content is off.
 *
 *   php artisan db:seed --class=DemoShowcaseSeeder
 */
class DemoShowcaseSeeder extends ContentSeeder
{
    public function __construct(
        private readonly MediaUploadService $uploads,
        private readonly ContentCache $cache,
    ) {}

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoShowcaseSeeder fills the site with invented content and never runs in production.');
        }

        $data = $this->content('ShowcaseContent');
        $locations = Location::query()->pluck('id', 'slug');

        $photos = $this->photos($data['photos'], $locations->all());
        $this->locations($data['locations'], $data['heroes'], $photos);
        $this->news($data['news'], $photos);
        $this->partners($data['partners']);

        $this->cache->flush();
    }

    /**
     * Uploads each photo once through the normal media pipeline (variants, webp).
     *
     * @param  array<string, array{location: string|null, alt: array<string, string>}>  $photos
     * @param  array<string, int>  $locationIds
     * @return array<string, int> photo key => media id
     */
    private function photos(array $photos, array $locationIds): array
    {
        $credits = json_decode((string) file_get_contents(public_path('img/demo/credits.json')), true);
        $ids = [];
        $order = 0;

        foreach ($photos as $key => $photo) {
            $credit = $credits[$key];
            $existing = Media::query()->where('is_demo', true)->where('source_url', $credit['source'])->first();

            $media = $existing ?? $this->uploads->upload(
                new UploadedFile(public_path("img/demo/{$key}.jpg"), "{$key}.jpg", 'image/jpeg', null, true),
                [
                    'alt' => $photo['alt'],
                    'credit' => $credit['artist'],
                    'license' => $credit['license'],
                    'source_url' => $credit['source'],
                    'is_demo' => true,
                    // Demo photos only illustrate news and club heroes; the gallery shows real club photos.
                    'collection' => MediaCollection::General,
                ],
            );

            $media->forceFill([
                'collection' => MediaCollection::General,
                'location_id' => $photo['location'] ? ($locationIds[$photo['location']] ?? null) : null,
                'sort_order' => ++$order,
            ])->save();

            $ids[$key] = $media->id;
        }

        return $ids;
    }

    /**
     * Nova Misa becomes a labelled demo club; Big Fashion and Centar keep their real data.
     *
     * @param  array<string, array<string, mixed>>  $rows
     * @param  array<string, string>  $heroes
     * @param  array<string, int>  $photos
     */
    private function locations(array $rows, array $heroes, array $photos): void
    {
        foreach ($heroes as $slug => $photo) {
            Location::query()->where('slug', $slug)->update(['hero_media_id' => $photos[$photo]]);
        }

        foreach ($rows as $slug => $row) {
            $location = Location::query()->where('slug', $slug)->firstOrFail();

            $location->forceFill([
                'address_line' => $row['address_line'],
                'phone' => $row['phone'],
                'email' => $row['email'],
                'tagline' => $row['tagline'],
                'intro' => $row['intro'],
                'story' => $row['story'],
                'highlights' => $row['highlights'],
                'amenities' => $row['amenities'],
                'is_demo' => true,
                'is_verified' => false,
                'is_indexable' => false,
                'latitude' => null,
                'longitude' => null,
                'map_url' => null,
            ])->save();

            foreach ($row['hours'] as $day => $window) {
                OpeningHour::query()->updateOrCreate(
                    ['location_id' => $location->id, 'day_of_week' => $day],
                    ['opens_at' => $window[0] ?? null, 'closes_at' => $window[1] ?? null, 'is_closed' => $window === null, 'note' => null],
                );
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, int>  $photos
     */
    private function news(array $rows, array $photos): void
    {
        foreach ($rows as $row) {
            $post = NewsPost::query()->whereLocalizedSlug('sr', $row['slug']['sr'])->first()
                ?? (isset($row['replaces']) ? NewsPost::query()->whereLocalizedSlug('sr', $row['replaces'])->first() : null)
                ?? new NewsPost;

            $post->forceFill([
                'slug' => $row['slug'],
                'title' => $row['title'],
                'excerpt' => $row['excerpt'],
                'body' => $row['body'],
                'seo_title' => $row['title'],
                'seo_description' => $row['excerpt'],
                'cover_media_id' => $photos[$row['cover']],
                'status' => NewsStatus::Published,
                'published_at' => $post->published_at ?? now()->subDays($row['days_ago'])->setTime(10, 0),
                'is_demo' => true,
                'translation_status' => self::SEEDED_TRANSLATION_STATUS,
            ])->save();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function partners(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $partner = Partner::query()->firstOrNew(['name' => $row['name']]);
            $partner->forceFill([
                'description' => $row['description'],
                'benefit' => $row['benefit'],
                'url' => null,
                'sort_order' => 10 + $index,
                'status' => ContentStatus::Published,
                'is_demo' => true,
                'admin_note' => 'Izmišljen partner za pregled dizajna (DemoShowcaseSeeder). Obrisati pre objave.',
                'translation_status' => self::SEEDED_TRANSLATION_STATUS,
            ])->save();
        }
    }
}
