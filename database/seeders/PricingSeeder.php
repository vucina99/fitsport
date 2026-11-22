<?php

namespace Database\Seeders;

use App\Enums\PriceUnit;
use App\Models\Location;
use App\Models\PriceCategory;
use App\Models\PricePlan;

/**
 * Price categories and per-location plans. Plans of demo or not yet verified
 * locations are always flagged is_demo; every seeded plan is needs_confirmation.
 */
class PricingSeeder extends ContentSeeder
{
    public function run(): void
    {
        $data = $this->content('PricingContent');

        $categories = [];
        foreach ($data['categories'] as $row) {
            $categories[$row['slug']] = PriceCategory::query()->updateOrCreate(['slug' => $row['slug']], $row);
        }

        foreach ($data['plans'] as $locationSlug => $plans) {
            $location = Location::query()->where('slug', $locationSlug)->firstOrFail();

            foreach ($plans as $row) {
                $category = $categories[$row['category']];

                $plan = PricePlan::query()
                    ->where('location_id', $location->id)
                    ->where('price_category_id', $category->id)
                    ->where('name->sr', $row['name']['sr'])
                    ->first() ?? new PricePlan;

                $plan->forceFill([
                    'location_id' => $location->id,
                    'price_category_id' => $category->id,
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'conditions' => $row['conditions'],
                    'price' => $row['price'],
                    'unit' => PriceUnit::from($row['unit']),
                    'valid_from' => null,
                    'valid_until' => null,
                    'is_featured' => $row['is_featured'],
                    // Sample prices for a club the owner has not verified are never shown as real.
                    'is_demo' => $location->is_demo || ! $location->is_verified,
                    'needs_confirmation' => true,
                    'confirmation_note' => $row['confirmation_note'],
                    'status' => 'published',
                    'sort_order' => $row['sort_order'],
                    'translation_status' => self::SEEDED_TRANSLATION_STATUS,
                ])->save();
            }
        }
    }
}
