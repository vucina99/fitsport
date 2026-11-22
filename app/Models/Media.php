<?php

namespace App\Models;

use App\Enums\MediaCollection;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/**
 * Uploaded image. `path` is the re-encoded original; `variants` holds WebP
 * renditions keyed sm/md/lg. Create through MediaUploadService.
 */
#[Fillable([
    'disk', 'path', 'variants', 'mime', 'size', 'width', 'height', 'alt', 'caption', 'credit',
    'license', 'source_url', 'is_demo', 'collection', 'location_id', 'sort_order', 'uploaded_by',
])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, HasTranslations;

    protected $table = 'media';

    /** @var list<string> */
    public array $translatable = ['alt', 'caption'];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'is_demo' => 'boolean',
            'collection' => MediaCollection::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        if (! config('fitsport.show_demo_content')) {
            $query->where($query->qualifyColumn('is_demo'), false);
        }
    }

    #[Scope]
    protected function inCollection(Builder $query, MediaCollection|string $collection): void
    {
        $query->where($query->qualifyColumn('collection'), $collection instanceof MediaCollection ? $collection->value : $collection);
    }

    /**
     * Public URL of the re-encoded original.
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk($this->disk)->url($this->path));
    }

    /**
     * URL of a WebP variant, falling back to the original.
     */
    public function variantUrl(string $size): string
    {
        $path = $this->variants[$size] ?? null;

        return $path ? Storage::disk($this->disk)->url($path) : $this->url;
    }

    /**
     * @return array<string, string> size => url
     */
    public function variantUrls(): array
    {
        return collect($this->variants ?? [])
            ->map(fn (string $path) => Storage::disk($this->disk)->url($path))
            ->all();
    }

    /**
     * "url 480w, url 960w, ..." for the WebP variants.
     */
    public function srcset(): string
    {
        $widths = config('fitsport.uploads.variants', []);

        return collect($this->variants ?? [])
            ->map(fn (string $path, string $size) => Storage::disk($this->disk)->url($path).' '.($widths[$size] ?? $this->width).'w')
            ->implode(', ');
    }

    /**
     * Every stored file (original plus variants), used when deleting.
     *
     * @return list<string>
     */
    public function allPaths(): array
    {
        return array_values(array_filter([$this->path, ...array_values($this->variants ?? [])]));
    }
}
