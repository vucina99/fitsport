<?php

namespace Database\Factories;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Redirect>
 */
class RedirectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'from_path' => '/stara-'.Str::lower(Str::random(6)),
            'to_path' => '/kontakt',
            'status_code' => 301,
            'is_active' => true,
        ];
    }
}
