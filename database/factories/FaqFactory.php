<?php

namespace Database\Factories;

use App\Enums\TranslationStatus;
use App\Models\Faq;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        return [
            'question' => ['sr' => 'Pitanje?', 'en' => 'Question?'],
            'answer' => ['sr' => 'Odgovor.', 'en' => 'Answer.'],
            'category' => 'opste',
            'sort_order' => 0,
            'status' => 'draft',
            'is_demo' => false,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }
}
