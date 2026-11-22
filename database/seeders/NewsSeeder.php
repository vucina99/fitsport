<?php

namespace Database\Seeders;

use App\Enums\NewsStatus;
use App\Models\NewsPost;
use Illuminate\Support\Arr;

/**
 * Demo news posts only (is_demo = true). published_at is kept on re-runs.
 */
class NewsSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('NewsContent') as $row) {
            $post = NewsPost::query()->whereLocalizedSlug('sr', $row['slug']['sr'])->first() ?? new NewsPost;

            $post->forceFill(Arr::except($row, ['published_days_ago']) + [
                'status' => NewsStatus::Published,
                'published_at' => $post->published_at ?? now()->subDays($row['published_days_ago'])->setTime(10, 0),
                'is_demo' => true,
                'translation_status' => self::SEEDED_TRANSLATION_STATUS,
            ])->save();
        }
    }
}
