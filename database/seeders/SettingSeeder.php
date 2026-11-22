<?php

namespace Database\Seeders;

use App\Models\Setting;

class SettingSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('SettingContent') as $key => $row) {
            Setting::query()->updateOrCreate(['key' => $key], [
                'value' => $row['value'],
                'is_verified' => $row['verified'],
                'note' => $row['note'],
            ]);
        }
    }
}
