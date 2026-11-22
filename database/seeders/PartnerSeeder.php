<?php

namespace Database\Seeders;

use App\Models\Partner;

class PartnerSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('PartnerContent') as $row) {
            Partner::query()->firstOrNew(['name' => $row['name']])
                ->forceFill($row + ['is_demo' => false, 'translation_status' => self::SEEDED_TRANSLATION_STATUS])
                ->save();
        }
    }
}
