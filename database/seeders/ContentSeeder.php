<?php

namespace Database\Seeders;

use App\Enums\TranslationStatus;
use Illuminate\Database\Seeder;

/**
 * Base for editorial seeders: loads plain PHP data files from
 * database/seeders/Content so copy can change without touching seeder logic.
 * All seeders are idempotent (updateOrCreate on a natural key).
 */
abstract class ContentSeeder extends Seeder
{
    /**
     * Seeded English copy was written by the AI lead agent: honest status is needs_review.
     */
    protected const SEEDED_TRANSLATION_STATUS = TranslationStatus::NeedsReview;

    /**
     * @return array<mixed>
     */
    protected function content(string $name): array
    {
        return require database_path('seeders/Content/'.$name.'.php');
    }
}
