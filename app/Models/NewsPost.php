<?php

namespace App\Models;

use App\Contracts\HasRichText;
use App\Enums\NewsStatus;
use App\Models\Concerns\HasTranslationReview;
use App\Models\Concerns\Publishable;
use Database\Factories\NewsPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * News post with per-locale slugs. Scheduled posts become live automatically
 * once published_at has passed (no cron needed for visibility).
 */
#[Fillable([
    'slug', 'title', 'excerpt', 'body', 'cover_media_id', 'status', 'published_at', 'author_id',
    'is_demo', 'is_indexable', 'seo_title', 'seo_description', 'translation_status',
])]
class NewsPost extends Model implements HasRichText
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory, HasTranslationReview, HasTranslations, Publishable;

    /** @var list<string> */
    public array $translatable = ['slug', 'title', 'excerpt', 'body', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return [
            'status' => NewsStatus::class,
            'published_at' => 'datetime',
            'newsletter_sent_at' => 'datetime',
            'is_demo' => 'boolean',
            'is_indexable' => 'boolean',
        ];
    }

    public function richTextFields(): array
    {
        return ['body'];
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Live posts: published (published_at empty or past) or scheduled with a past published_at.
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $now = now();
        $status = $query->qualifyColumn('status');
        $publishedAt = $query->qualifyColumn('published_at');

        $query->where(function (Builder $q) use ($now, $status, $publishedAt) {
            $q->where(function (Builder $p) use ($now, $status, $publishedAt) {
                $p->where($status, NewsStatus::Published->value)
                    ->where(fn (Builder $d) => $d->whereNull($publishedAt)->orWhere($publishedAt, '<=', $now));
            })->orWhere(function (Builder $s) use ($now, $status, $publishedAt) {
                $s->where($status, NewsStatus::Scheduled->value)
                    ->whereNotNull($publishedAt)
                    ->where($publishedAt, '<=', $now);
            });
        });
    }

    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $this->published($query);

        if (! static::demoContentEnabled()) {
            $query->where($query->qualifyColumn('is_demo'), false);
        }
    }

    /** Posts the editor marked for Google: the only ones in the sitemap. */
    #[Scope]
    protected function indexable(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_indexable'), true);
    }

    #[Scope]
    protected function latestFirst(Builder $query): void
    {
        $query->orderByDesc($query->qualifyColumn('published_at'))->orderByDesc($query->qualifyColumn('id'));
    }

    #[Scope]
    protected function whereLocalizedSlug(Builder $query, string $locale, string $slug): void
    {
        $query->where($query->qualifyColumn('slug').'->'.$locale, $slug);
    }

    public function isLive(): bool
    {
        if ($this->published_at !== null && $this->published_at->isFuture()) {
            return false;
        }

        return $this->status === NewsStatus::Published
            || ($this->status === NewsStatus::Scheduled && $this->published_at !== null);
    }

    public function isPublished(): bool
    {
        return $this->isLive();
    }

    /**
     * Per-locale slug uniqueness (JSON columns cannot carry a unique index portably).
     */
    public static function slugTaken(string $locale, string $slug, ?int $ignoreId = null): bool
    {
        return static::query()
            ->whereLocalizedSlug($locale, $slug)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}
