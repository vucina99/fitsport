<?php

namespace App\Models;

use App\Contracts\HasRichText;
use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Concerns\Publishable;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A club location. Demo locations (is_demo) are draft, unverified and never
 * indexable; they only render when demo content is switched on.
 */
#[Fillable([
    'slug', 'name', 'tagline', 'intro', 'story', 'highlights', 'amenities',
    'address_line', 'city', 'postal_code', 'phone', 'email', 'latitude', 'longitude', 'map_url',
    'status', 'is_demo', 'is_verified', 'is_indexable', 'verification_note',
    'seo_title', 'seo_description', 'hero_media_id', 'accent', 'sort_order', 'translation_status',
])]
#[Hidden(['verification_note'])]
class Location extends Model implements HasRichText
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory, HasTranslationReview, HasTranslations, Publishable;

    public const ACCENTS = ['orange', 'teal', 'ink'];

    /** @var list<string> */
    public array $translatable = [
        'name', 'tagline', 'intro', 'story', 'highlights', 'amenities', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'is_demo' => 'boolean',
            'is_verified' => 'boolean',
            'is_indexable' => 'boolean',
            'verified_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'sort_order' => 'integer',
        ];
    }

    public function richTextFields(): array
    {
        return ['story'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<OpeningHour, $this> */
    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class)->orderBy('day_of_week');
    }

    /** @return HasMany<PricePlan, $this> */
    public function pricePlans(): HasMany
    {
        return $this->hasMany(PricePlan::class);
    }

    /** @return HasMany<ClassSession, $this> */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /** @return HasMany<Media, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class)->orderBy('sort_order');
    }

    /** @return BelongsTo<Media, $this> */
    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_media_id');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Real locations: published and not demo. Demo locations are kept as
     * drafts, so they are added explicitly when demo content is switched on.
     */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->where(function (Builder $real) {
                $real->where($real->qualifyColumn('status'), ContentStatus::Published->value)
                    ->where($real->qualifyColumn('is_demo'), false);
            });

            if (static::demoContentEnabled()) {
                $q->orWhere($q->qualifyColumn('is_demo'), true);
            }
        });
    }

    /**
     * Allowed in sitemap, JSON-LD, hreflang and production navigation.
     */
    #[Scope]
    protected function indexable(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), ContentStatus::Published->value)
            ->where($query->qualifyColumn('is_verified'), true)
            ->where($query->qualifyColumn('is_indexable'), true)
            ->where($query->qualifyColumn('is_demo'), false);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn('id'));
    }

    public function isIndexable(): bool
    {
        return $this->status === ContentStatus::Published
            && $this->is_verified
            && $this->is_indexable
            && ! $this->is_demo;
    }

    /**
     * True when the page may only be shown as a labelled, noindex preview (demo or unpublished).
     * A published real club that is not verified yet is public, but stays noindex and
     * without structured data (see isIndexable and allowsStructuredData).
     */
    public function isPreviewOnly(): bool
    {
        return $this->is_demo
            || $this->status !== ContentStatus::Published;
    }

    /**
     * JSON-LD ExerciseGym is allowed only for verified, published, real locations.
     */
    public function allowsStructuredData(): bool
    {
        return $this->is_verified && $this->status === ContentStatus::Published && ! $this->is_demo;
    }
}
