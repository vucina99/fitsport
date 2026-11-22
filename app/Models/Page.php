<?php

namespace App\Models;

use App\Contracts\HasRichText;
use App\Enums\ContentStatus;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Concerns\Publishable;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Editorial copy for one public page key (see ARCHITECTURE.md page registry).
 * Legal pages (requires_legal_approval) stay noindex and show a draft notice
 * until legal_approved_at is set.
 */
#[Fillable([
    'key', 'title', 'lead', 'body', 'seo_title', 'seo_description', 'status',
    'is_indexable', 'requires_legal_approval', 'translation_status',
])]
class Page extends Model implements HasRichText
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasTranslationReview, HasTranslations, Publishable;

    public const KEYS = [
        'home', 'about', 'locations', 'pricing', 'trainings', 'schedule', 'equipment', 'gallery',
        'corporate', 'partners', 'faq', 'news', 'contact', 'feedback', 'privacy', 'cookies', 'terms',
    ];

    public const LEGAL_KEYS = ['privacy', 'cookies', 'terms'];

    /** @var list<string> */
    public array $translatable = ['title', 'lead', 'body', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'is_indexable' => 'boolean',
            'requires_legal_approval' => 'boolean',
            'legal_approved_at' => 'datetime',
        ];
    }

    public function richTextFields(): array
    {
        return ['body'];
    }

    /** Pages have no demo flag. */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), ContentStatus::Published->value);
    }

    #[Scope]
    protected function forKey(Builder $query, string $key): void
    {
        $query->where($query->qualifyColumn('key'), $key);
    }

    public function isLegalDraft(): bool
    {
        return $this->requires_legal_approval && $this->legal_approved_at === null;
    }

    /**
     * Whether the SR page may be indexed (EN additionally needs an approved translation).
     */
    public function isIndexableNow(): bool
    {
        return $this->status === ContentStatus::Published && $this->is_indexable && ! $this->isLegalDraft();
    }
}
