<?php

namespace Database\Factories;

use App\Enums\PriceUnit;
use App\Enums\TranslationStatus;
use App\Models\Location;
use App\Models\PriceCategory;
use App\Models\PricePlan;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricePlan>
 */
class PricePlanFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'price_category_id' => PriceCategory::factory(),
            'name' => ['sr' => 'Mesečna članarina', 'en' => 'Monthly membership'],
            'description' => ['sr' => 'Opis', 'en' => 'Description'],
            'price' => 5000,
            'unit' => PriceUnit::Month,
            'is_featured' => false,
            'is_demo' => false,
            'needs_confirmation' => false,
            'status' => 'draft',
            'sort_order' => 0,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }
}
