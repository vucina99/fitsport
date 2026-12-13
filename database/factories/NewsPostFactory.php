<?php

namespace Database\Factories;

use App\Enums\NewsStatus;
use App\Enums\TranslationStatus;
use App\Models\NewsPost;
use Database\Factories\Concerns\PublicationStates;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsPost>
 */
class NewsPostFactory extends Factory
{
    use PublicationStates;

    public function definition(): array
    {
        $suffix = Str::lower(Str::random(6));

        return [
            'slug' => ['sr' => 'vest-'.$suffix, 'en' => 'news-'.$suffix],
            'title' => ['sr' => 'Vest', 'en' => 'News'],
            'excerpt' => ['sr' => 'Kratak opis', 'en' => 'Excerpt'],
            'body' => ['sr' => '<p>Tekst</p>', 'en' => '<p>Text</p>'],
            'status' => NewsStatus::Draft,
            'published_at' => null,
            'is_demo' => false,
            'is_indexable' => false,
            'translation_status' => TranslationStatus::NeedsReview,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => NewsStatus::Published, 'published_at' => now()->subDay()]);
    }

    /** "Indeksiranje" checked in the admin. */
    public function indexable(): static
    {
        return $this->state(fn () => ['is_indexable' => true]);
    }

    public function scheduled(?\DateTimeInterface $at = null): static
    {
        return $this->state(fn () => ['status' => NewsStatus::Scheduled, 'published_at' => $at ?? now()->addDay()]);
    }
}
