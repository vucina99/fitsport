<?php

namespace App\Enums;

/**
 * Publication state of news posts (scheduled posts go live at published_at).
 */
enum NewsStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nacrt',
            self::Scheduled => 'Zakazano',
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
