<?php

namespace Database\Seeders;

use App\Models\Faq;

class FaqSeeder extends ContentSeeder
{
    public function run(): void
    {
        foreach ($this->content('FaqContent') as $row) {
            $faq = Faq::query()->where('question->sr', $row['question']['sr'])->first() ?? new Faq;

            $faq->forceFill($row + [
                'is_demo' => false,
                'translation_status' => self::SEEDED_TRANSLATION_STATUS,
            ])->save();
        }
    }
}
