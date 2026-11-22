<?php

namespace Database\Factories;

use App\Enums\TranslationStatus;
use App\Models\TrainingType;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TrainingType>
 */
class TrainingTypeFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        $slug = 'trening-'.Str::lower(Str::random(6));

        return [
            'slug' => $slug,
            'name' => ['sr' => 'Trening', 'en' => 'Training'],
            'summary' => ['sr' => 'Kratak opis', 'en' => 'Summary'],
            'description' => ['sr' => '<p>Opis</p>', 'en' => '<p>Description</p>'],
            'intensity' => 2,
            'duration_minutes' => 60,
            'status' => 'draft',
            'is_demo' => false,
            'sort_order' => 0,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }
}
