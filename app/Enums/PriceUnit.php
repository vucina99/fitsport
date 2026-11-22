<?php

namespace App\Enums;

/**
 * Billing unit of a price plan.
 */
enum PriceUnit: string
{
    case Month = 'month';
    case Day = 'day';
    case Session = 'session';
    case Package = 'package';
    case Period = 'period';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Month => 'mesečno',
            self::Day => 'dnevno',
            self::Session => 'po treningu',
            self::Package => 'paket',
            self::Period => 'period',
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
