<?php

namespace Database\Factories;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\TrainingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->utc()->addDay()->setTime(17, 0)->toImmutable();

        return [
            'location_id' => Location::factory(),
            'training_type_id' => TrainingType::factory(),
            'trainer_id' => null,
            'series_uuid' => null,
            'starts_at' => $start,
            'ends_at' => $start->addHour(),
            'capacity' => 20,
            'is_full' => false,
            'status' => SessionStatus::Scheduled,
            'is_demo' => false,
        ];
    }

    public function demo(): static
    {
        return $this->state(fn () => ['is_demo' => true]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => SessionStatus::Cancelled,
            'cancellation_reason' => ['sr' => 'Otkazano', 'en' => 'Cancelled'],
        ]);
    }
}
