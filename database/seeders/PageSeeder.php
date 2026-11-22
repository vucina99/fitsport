<?php

namespace Database\Seeders;

use App\Models\Page;

class PageSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('PageContent') as $key => $row) {
            $page = Page::query()->firstOrNew(['key' => $key]);

            // Legal texts the owner approved for publication; editing them in the CMS clears the approval again.
            if (($row['legal_approved'] ?? false) && $page->legal_approved_at === null) {
                $page->legal_approved_at = now();
            }

            $page->forceFill([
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

        // The terms of use page was dropped by the owner; its URLs 301 to the privacy policy.
        Page::query()->where('key', 'terms')->delete();
    }
}
