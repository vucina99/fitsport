<?php

namespace Database\Factories;

use App\Enums\TranslationStatus;
use App\Models\Trainer;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Trainer>
 */
class TrainerFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        $name = 'Trener '.Str::upper(Str::random(4));

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'role' => ['sr' => 'Trener', 'en' => 'Coach'],
            'bio' => ['sr' => '<p>Biografija</p>', 'en' => '<p>Bio</p>'],
            'is_demo' => false,
            'status' => 'draft',
            'sort_order' => 0,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }
}
