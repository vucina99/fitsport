<?php

namespace App\Enums;

/**
 * Admin panel role. Only admins exist; there is no public registration.
 */
enum UserRole: string
{
    case Admin = 'admin';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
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
