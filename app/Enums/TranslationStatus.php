<?php

namespace App\Enums;

/**
 * Review state of the English translation (Serbian is the source of truth).
 */
enum TranslationStatus: string
{
    case Approved = 'approved';
    case NeedsTranslation = 'needs_translation';
    case MachineDraft = 'machine_draft';
    case NeedsReview = 'needs_review';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Odobreno',
            self::NeedsTranslation => 'Potreban prevod',
            self::MachineDraft => 'Mašinski nacrt',
            self::NeedsReview => 'Potrebna provera',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
