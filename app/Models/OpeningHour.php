<?php

namespace App\Models;

use Database\Factories\OpeningHourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * Weekly opening hours, ISO day of week (1 = Monday ... 7 = Sunday),
 * times in Europe/Belgrade local time.
 */
#[Fillable(['location_id', 'day_of_week', 'opens_at', 'closes_at', 'is_closed', 'note'])]
class OpeningHour extends Model
{
    /** @use HasFactory<OpeningHourFactory> */
    use HasFactory, HasTranslations;

    /** @var list<string> */
    public array $translatable = ['note'];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** "06:00" style output (DB may store seconds). */
    public function opensAtShort(): ?string
    {
        return $this->opens_at ? substr((string) $this->opens_at, 0, 5) : null;
    }

    public function closesAtShort(): ?string
    {
        return $this->closes_at ? substr((string) $this->closes_at, 0, 5) : null;
    }
}
