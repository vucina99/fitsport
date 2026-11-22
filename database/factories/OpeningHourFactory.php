<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\OpeningHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OpeningHour>
 */
class OpeningHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'day_of_week' => fake()->numberBetween(1, 7),
            'opens_at' => '06:00',
            'closes_at' => '23:00',
            'is_closed' => false,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => ['is_closed' => true, 'opens_at' => null, 'closes_at' => null]);
    }
}
