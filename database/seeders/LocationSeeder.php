<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\OpeningHour;
use Illuminate\Support\Arr;

/**
 * Locations and weekly opening hours. Never seeds coordinates or map links:
 * they must come from the owner (Big Fashion) and never exist for demo rows.
 */
class LocationSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('LocationContent') as $row) {
            $location = Location::query()->firstOrNew(['slug' => $row['slug']]);

            $location->forceFill(Arr::except($row, ['hours', 'hours_note']) + [
                'latitude' => null,
                'longitude' => null,
                'map_url' => null,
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
