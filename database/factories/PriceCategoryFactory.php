<?php

namespace Database\Factories;

use App\Models\PriceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PriceCategory>
 */
class PriceCategoryFactory extends Factory
{
    public function definition(): array
    {
        $slug = 'kategorija-'.Str::lower(Str::random(6));

        return [
            'slug' => $slug,
            'name' => ['sr' => 'Kategorija', 'en' => 'Category'],
            'description' => ['sr' => 'Opis', 'en' => 'Description'],
            'sort_order' => 0,
        ];
    }
}
