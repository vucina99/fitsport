<?php

namespace App\Enums;

/**
 * State of a concrete class occurrence.
 */
enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Zakazano',
            self::Cancelled => 'Otkazano',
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
