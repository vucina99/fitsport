<?php

namespace Database\Factories;

use App\Enums\TranslationStatus;
use App\Models\Partner;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'description' => ['sr' => 'Opis', 'en' => 'Description'],
            'benefit' => null,
            'url' => 'https://example.com',
            'sort_order' => 0,
            'status' => 'draft',
            'is_demo' => false,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }
}
