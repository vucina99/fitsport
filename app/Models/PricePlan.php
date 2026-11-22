<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\PriceUnit;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Concerns\Publishable;
use Carbon\CarbonInterface;
use Database\Factories\PricePlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * A price for one location, in whole RSD. `needs_confirmation` flags plans
 * whose terms still need owner confirmation (confirmation_note is internal).
 */
#[Fillable([
    'location_id', 'price_category_id', 'name', 'description', 'conditions', 'price', 'unit',
    'valid_from', 'valid_until', 'is_featured', 'is_demo', 'needs_confirmation', 'confirmation_note',
    'status', 'sort_order', 'translation_status',
])]
#[Hidden(['confirmation_note'])]
class PricePlan extends Model
{
    /** @use HasFactory<PricePlanFactory> */
    use HasFactory, HasTranslationReview, HasTranslations, Publishable;

    /** @var list<string> */
    public array $translatable = ['name', 'description', 'conditions'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'unit' => PriceUnit::class,
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
            'needs_confirmation' => 'boolean',
            'status' => ContentStatus::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<PriceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PriceCategory::class, 'price_category_id');
    }

    /**
     * Valid on the given local date (null bounds are open-ended).
     */
    #[Scope]
    protected function currentlyValid(Builder $query, ?CarbonInterface $on = null): void
    {
        $date = ($on ?? now(config('fitsport.timezone')))->toDateString();

        $query->where(fn (Builder $q) => $q->whereNull($q->qualifyColumn('valid_from'))->orWhereDate($q->qualifyColumn('valid_from'), '<=', $date))
            ->where(fn (Builder $q) => $q->whereNull($q->qualifyColumn('valid_until'))->orWhereDate($q->qualifyColumn('valid_until'), '>=', $date));
    }

    /**
     * Published, demo rule, and currently valid (expired prices never render).
     */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), ContentStatus::Published->value);

        if (! static::demoContentEnabled()) {
            $query->where($query->qualifyColumn('is_demo'), false);
        }

        $this->currentlyValid($query);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn('id'));
    }
}
