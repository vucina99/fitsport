<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Only what lives in the database: the first admin account and the sample
 * news. Everything else on the site comes from resources/content.
 * Idempotent: safe to run repeatedly.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            NewsSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
