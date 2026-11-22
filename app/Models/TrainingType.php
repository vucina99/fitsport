<?php

namespace App\Models;

use App\Contracts\HasRichText;
use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Concerns\Publishable;
use Database\Factories\TrainingTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug', 'name', 'summary', 'description', 'intensity', 'duration_minutes',
    'status', 'is_demo', 'admin_note', 'sort_order', 'translation_status',
])]
#[Hidden(['admin_note'])]
class TrainingType extends Model implements HasRichText
{
    /** @use HasFactory<TrainingTypeFactory> */
    use HasFactory, HasTranslationReview, HasTranslations, Publishable;

    /** @var list<string> */
    public array $translatable = ['name', 'summary', 'description'];

    protected function casts(): array
    {
        return [
            'intensity' => 'integer',
            'duration_minutes' => 'integer',
            'status' => ContentStatus::class,
            'is_demo' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function richTextFields(): array
    {
        return ['description'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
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
