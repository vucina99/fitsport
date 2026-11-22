<?php

namespace Database\Factories;

use App\Enums\TranslationStatus;
use App\Models\Location;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        $name = 'Test lokacija '.Str::upper(Str::random(4));

        return [
            'slug' => Str::slug($name),
            'name' => ['sr' => $name, 'en' => $name],
            'tagline' => ['sr' => 'Kratak opis', 'en' => 'Short tagline'],
            'intro' => ['sr' => 'Uvodni tekst.', 'en' => 'Intro text.'],
            'story' => ['sr' => '<p>Priča.</p>', 'en' => '<p>Story.</p>'],
            'highlights' => ['sr' => [['title' => 'Prostor', 'text' => 'Opis']], 'en' => [['title' => 'Space', 'text' => 'Text']]],
            'amenities' => ['sr' => ['Parking'], 'en' => ['Parking']],
            'address_line' => 'Test adresa',
            'city' => 'Pančevo',
            'status' => 'draft',
            'is_demo' => false,
            'is_verified' => false,
            'is_indexable' => false,
            'accent' => 'orange',
            'sort_order' => 0,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }

    /** Published, verified, indexable real location. */
    public function verified(): static
    {
        return $this->state(fn () => [
            'status' => 'published',
            'is_demo' => false,
            'is_verified' => true,
            'is_indexable' => true,
            'verified_at' => now(),
        ]);
    }

    /** Demo location exactly as the architecture requires. */
    public function demo(): static
    {
        return $this->state(fn () => [
            'status' => 'draft',
            'is_demo' => true,
            'is_verified' => false,
            'is_indexable' => false,
            'latitude' => null,
            'longitude' => null,
            'map_url' => null,
        ]);
    }
}
