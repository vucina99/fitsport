<?php

namespace App\Models;

use App\Contracts\HasRichText;
use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Concerns\Publishable;
use Database\Factories\TrainerFactory;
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
 * Coach profile. Real names are only published with the coach's consent
 * (tracked in admin_note until confirmed).
 */
#[Fillable([
    'slug', 'name', 'role', 'bio', 'photo_media_id', 'is_demo', 'status', 'admin_note',
    'sort_order', 'translation_status',
])]
#[Hidden(['admin_note'])]
class Trainer extends Model implements HasRichText
{
    /** @use HasFactory<TrainerFactory> */
    use HasFactory, HasTranslationReview, HasTranslations, Publishable;

    /** @var list<string> */
    public array $translatable = ['role', 'bio'];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'status' => ContentStatus::class,
            'sort_order' => 'integer',
        ];
    }

    public function richTextFields(): array
    {
        return ['bio'];
    }

    /** @return BelongsTo<Media, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    /** @return HasMany<ClassSession, $this> */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn('id'));
    }
}
