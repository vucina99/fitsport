<?php

namespace App\Enums;

/**
 * Logical grouping of media files.
 */
enum MediaCollection: string
{
    case Gallery = 'gallery';
    case Hero = 'hero';
    case News = 'news';
    case Partner = 'partner';
    case Trainer = 'trainer';
    case General = 'general';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Gallery => 'Galerija',
            self::Hero => 'Naslovna',
            self::News => 'Novosti',
            self::Partner => 'Partner',
            self::Trainer => 'Trener',
            self::General => 'Opšte',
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
