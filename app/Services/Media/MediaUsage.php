<?php

namespace App\Services\Media;

use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\Partner;
use App\Models\Trainer;

/**
 * Finds where media files are referenced (location hero, news cover, partner
 * logo, trainer photo) so the library can block deleting images in use.
 * One query per referencing table, regardless of how many ids are checked.
 */
class MediaUsage
{
    /**
     * @param  list<int>  $ids
     * @return array<int, list<string>> media id => human readable labels (Serbian)
     */
    public function forIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $usage = [];

        Location::query()->whereIn('hero_media_id', $ids)->get(['id', 'name', 'hero_media_id'])
            ->each(function (Location $location) use (&$usage) {
                $usage[$location->hero_media_id][] = 'Lokacija: '.$location->getTranslation('name', 'sr');
            });

        NewsPost::query()->whereIn('cover_media_id', $ids)->get(['id', 'title', 'cover_media_id'])
            ->each(function (NewsPost $post) use (&$usage) {
                $usage[$post->cover_media_id][] = 'Vest: '.$post->getTranslation('title', 'sr');
            });

        Partner::query()->whereIn('logo_media_id', $ids)->get(['id', 'name', 'logo_media_id'])
            ->each(function (Partner $partner) use (&$usage) {
                $usage[$partner->logo_media_id][] = 'Partner: '.$partner->name;
            });

        Trainer::query()->whereIn('photo_media_id', $ids)->get(['id', 'name', 'photo_media_id'])
            ->each(function (Trainer $trainer) use (&$usage) {
                $usage[$trainer->photo_media_id][] = 'Trener: '.$trainer->name;
            });

        return $usage;
    }

    /**
     * @return list<string>
     */
    public function for(Media $media): array
    {
        return $this->forIds([$media->id])[$media->id] ?? [];
    }
}
