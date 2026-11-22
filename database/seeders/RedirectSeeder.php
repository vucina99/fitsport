<?php

namespace Database\Seeders;

use App\Models\Redirect;

class RedirectSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('RedirectContent') as $row) {
            $from = Redirect::normalizePath($row['from']);

            if ($from === Redirect::normalizePath($row['to'])) {
                continue; // identical paths need no redirect
            }

            Redirect::query()->updateOrCreate(['from_path' => $from], [
                'to_path' => $row['to'],
                'status_code' => $row['status_code'],
                'is_active' => true,
            ]);
        }
    }
}
