<?php

namespace App\Support\Seo;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Head metadata for one public response. Rendered server-side by the Blade root
 * view and mirrored client-side by the SeoHead component.
 *
 * @implements Arrayable<string, mixed>
 */
final class SeoData implements Arrayable
{
    public const INDEX = 'index, follow, max-image-preview:large';

    public const NOINDEX = 'noindex, nofollow';

    private ?string $canonical = null;

    private bool $indexable = true;

    /** @var list<array{hreflang: string, href: string}> */
    private array $alternates = [];

    /** @var list<array<string, mixed>> */
    private array $jsonLd = [];

    private ?string $ogImage = null;

    private string $ogType = 'website';

    public function __construct(
        private string $title,
        private string $description,
    ) {}

    public static function make(string $title, string $description): self
    {
        return new self($title, $description);
    }

    public function canonical(?string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function noindex(bool $noindex = true): self
    {
        if ($noindex) {
            $this->indexable = false;
        }

        return $this;
    }

    /**
     * A filtered or paged view of a listing (another week, one club, page 2). It is not a
     * duplicate of the clean URL, so it is canonical to itself and kept out of the index,
     * instead of mixing noindex with a canonical that points somewhere else.
     */
    public function variant(string $url): self
    {
        $this->canonical = $url;
        $this->indexable = false;
        $this->alternates = [];

        return $this;
    }

    public function isIndexable(): bool
    {
        return $this->indexable;
    }

    /**
     * @param  list<array{hreflang: string, href: string}>  $alternates
     */
    public function alternates(array $alternates): self
    {
        $this->alternates = $alternates;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    public function addJsonLd(array $schema): self
    {
        $this->jsonLd[] = $schema;

        return $this;
    }

    public function ogImage(?string $url): self
    {
        $this->ogImage = $url;

        return $this;
    }

    public function ogType(string $type): self
    {
        $this->ogType = $type;

        return $this;
    }

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $indexable = $this->indexable && (bool) config('seo.allow_indexing');

        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'robots' => $indexable ? self::INDEX : self::NOINDEX,
            // hreflang only between indexable pages (Google ignores or flags the rest)
            'alternates' => $indexable ? $this->alternates : [],
            // structured data only on pages we allow to be indexed
            'jsonLd' => $indexable ? $this->jsonLd : [],
            'ogImage' => $this->ogImage,
            'ogType' => $this->ogType,
            'siteName' => (string) config('seo.site_name'),
        ];
    }
}
