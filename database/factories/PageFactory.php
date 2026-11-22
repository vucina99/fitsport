<?php

namespace Database\Factories;

use App\Enums\TranslationStatus;
use App\Models\Page;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        return [
            'key' => 'test-'.Str::lower(Str::random(8)),
            'title' => ['sr' => 'Naslov', 'en' => 'Title'],
            'lead' => ['sr' => 'Uvod', 'en' => 'Lead'],
            'body' => ['sr' => '<p>Tekst</p>', 'en' => '<p>Text</p>'],
            'seo_title' => ['sr' => 'SEO naslov', 'en' => 'SEO title'],
            'seo_description' => ['sr' => 'SEO opis', 'en' => 'SEO description'],
            'status' => 'draft',
            'is_indexable' => true,
            'requires_legal_approval' => false,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }

    public function legal(): static
    {
        return $this->state(fn () => ['requires_legal_approval' => true, 'legal_approved_at' => null]);
    }

    /** Pages have no demo flag; kept for a uniform factory API. */
    public function demo(): static
    {
        return $this;
    }
}
