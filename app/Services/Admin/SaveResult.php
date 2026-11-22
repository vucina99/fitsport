<?php

namespace App\Services\Admin;

use App\Enums\TranslationStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Outcome of ContentEditor::save(), used for the admin flash message.
 */
final class SaveResult
{
    public function __construct(
        public readonly Model $model,
        public readonly TranslationStatus $translation,
        public readonly bool $published,
        public readonly ?string $warning,
    ) {}

    public function flashMessage(string $savedLabel = 'Sačuvano.'): string
    {
        if ($this->warning) {
            return $this->warning;
        }

        return match ($this->translation) {
            TranslationStatus::NeedsTranslation => $savedLabel.' Engleski tekst treba prevesti ili proveriti.',
            TranslationStatus::MachineDraft => $savedLabel.' Mašinski nacrt prevoda čeka proveru.',
            TranslationStatus::NeedsReview => $savedLabel.' Engleski tekst čeka potvrdu urednika.',
            TranslationStatus::Approved => $savedLabel,
        };
    }

    public function flashKey(): string
    {
        return $this->warning ? 'error' : 'success';
    }
}
