<?php

namespace App\Enums;

/**
 * Kind of feedback submitted through the public form.
 */
enum ComplaintType: string
{
    case Complaint = 'complaint';
    case Suggestion = 'suggestion';
    case Praise = 'praise';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Complaint => 'Žalba',
            self::Suggestion => 'Sugestija',
            self::Praise => 'Pohvala',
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
