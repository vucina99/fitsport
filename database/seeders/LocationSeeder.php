<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\OpeningHour;
use Illuminate\Support\Arr;

/**
 * Locations and weekly opening hours. Coordinates and the map link are only
 * seeded when the content row carries sourced values (Centar, from the map
 * link on octagonpancevo.rs); every other row, and every demo row, gets null.
 */
class LocationSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('LocationContent') as $row) {
            $location = Location::query()->firstOrNew(['slug' => $row['slug']]);

            $location->forceFill(Arr::except($row, ['hours', 'hours_note', 'latitude', 'longitude', 'map_url']) + [
                'latitude' => $row['is_demo'] ? null : ($row['latitude'] ?? null),
                'longitude' => $row['is_demo'] ? null : ($row['longitude'] ?? null),
                'map_url' => $row['is_demo'] ? null : ($row['map_url'] ?? null),
                'verified_at' => $row['is_verified'] ? ($location->verified_at ?? now()) : null,
                'translation_status' => self::SEEDED_TRANSLATION_STATUS,
            ])->save();

            foreach ($row['hours'] as $day => $window) {
                OpeningHour::query()->updateOrCreate(
                    ['location_id' => $location->id, 'day_of_week' => $day],
                    [
                        'opens_at' => $window[0] ?? null,
                        'closes_at' => $window[1] ?? null,
                        'is_closed' => $window === null,
                        'note' => $row['hours_note'],
                    ],
                );
            }
        }
    }
}
