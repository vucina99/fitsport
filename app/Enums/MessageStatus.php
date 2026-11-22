<?php

namespace App\Enums;

/**
 * Inbox state of a contact message.
 */
enum MessageStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Archived = 'archived';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Nova',
            self::Read => 'Pročitana',
            self::Archived => 'Arhivirana',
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
