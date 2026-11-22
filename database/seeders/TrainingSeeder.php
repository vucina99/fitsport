<?php

namespace Database\Seeders;

use App\Models\Trainer;
use App\Models\TrainingType;

/**
 * Training types and trainers (named coaches stay draft until consent).
 */
class TrainingSeeder extends ContentSeeder
{
    public function run(): void
    {
        $data = $this->content('TrainingContent');

        foreach ($data['types'] as $row) {
            TrainingType::query()->firstOrNew(['slug' => $row['slug']])
                ->forceFill($row + ['translation_status' => self::SEEDED_TRANSLATION_STATUS])
                ->save();
        }

        foreach ($data['trainers'] as $row) {
            Trainer::query()->firstOrNew(['slug' => $row['slug']])
                ->forceFill($row + ['translation_status' => self::SEEDED_TRANSLATION_STATUS])
                ->save();
        }
    }
}
