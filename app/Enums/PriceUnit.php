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
    case Year = 'year';
}
