<?php

namespace App\Enums;

/**
 * Internal triage priority.
 */
enum ComplaintPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Low => 'Nizak',
            self::Normal => 'Normalan',
            self::High => 'Visok',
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
