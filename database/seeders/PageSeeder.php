<?php

namespace Database\Seeders;

use App\Models\Page;

class PageSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('PageContent') as $key => $row) {
            Page::query()->firstOrNew(['key' => $key])->forceFill([
                'title' => $row['title'],
                'lead' => $row['lead'],
                'body' => $row['body'],
                'seo_title' => $row['seo_title'],
                'seo_description' => $row['seo_description'],
                'status' => $row['status'],
                'is_indexable' => $row['is_indexable'] ?? true,
                'requires_legal_approval' => $row['requires_legal_approval'] ?? false,
                'translation_status' => self::SEEDED_TRANSLATION_STATUS,
            ])->save();
        }
    }
}
