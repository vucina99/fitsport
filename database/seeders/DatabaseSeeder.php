<?php

namespace Database\Seeders;

use App\Services\ContentCache;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Idempotent: safe to run repeatedly (updateOrCreate on natural keys).
 * Note: re-running overwrites seeded rows with the copy in
 * database/seeders/Content, so do not re-seed production after editors
 * have changed content in the admin.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            LocationSeeder::class,
            PricingSeeder::class,
            TrainingSeeder::class,
            ScheduleSeeder::class,
            PageSeeder::class,
            FaqSeeder::class,
            PartnerSeeder::class,
            NewsSeeder::class,
            RedirectSeeder::class,
            AdminUserSeeder::class,
        ]);

        // Model events are muted while seeding, so invalidate the content cache explicitly.
        app(ContentCache::class)->flush();
    }
}
