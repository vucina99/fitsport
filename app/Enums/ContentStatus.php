<?php

namespace App\Enums;

/**
 * Publication state of regular content records.
 */
enum ContentStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nacrt',
            self::Published => 'Objavljeno',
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
