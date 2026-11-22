<?php

namespace Database\Factories;

use App\Enums\MediaCollection;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Record only; no file is written. Use MediaUploadService for real files.
 *
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $base = 'media/2026/11/'.Str::uuid();

        return [
            'disk' => 'public',
            'path' => $base.'.jpg',
            'variants' => ['sm' => $base.'-sm.webp', 'md' => $base.'-md.webp', 'lg' => $base.'-lg.webp'],
            'mime' => 'image/jpeg',
            'size' => 1024,
            'width' => 1600,
            'height' => 1067,
            'alt' => ['sr' => 'Opis slike', 'en' => 'Image description'],
            'is_demo' => false,
            'collection' => MediaCollection::Gallery,
            'sort_order' => 0,
        ];
    }

    public function demo(): static
    {
        return $this->state(fn () => ['is_demo' => true, 'credit' => 'DEMO', 'license' => 'Placeholder, zameniti']);
    }
}
