<?php

namespace App\Http\Requests\Admin\Rules;

use App\Models\Location;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Applied to a location_id field: a demo location that is not yet verified
 * may only hold demo records (prices, sessions), so placeholder data is never
 * presented as real.
 */
final class RealContentNeedsVerifiedLocation implements ValidationRule
{
    public function __construct(private readonly bool $recordIsDemo) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->recordIsDemo || ! is_numeric($value)) {
            return;
        }

        $location = Location::query()->find((int) $value, ['id', 'is_demo', 'is_verified']);

        if ($location !== null && $location->is_demo && ! $location->is_verified) {
            $fail('Ova lokacija je DEMO i nije verifikovana, zato na njoj mogu biti samo DEMO stavke. Označite stavku kao DEMO ili najpre verifikujte lokaciju.');
        }
    }
}
