<?php

namespace App\Content;

/**
 * Copy of one public page from resources/content/pages.php.
 */
final readonly class Page
{
    /**
     * @param  array<string, mixed>  $copy  translated fields: title, lead, body, seo_title, seo_description
     */
    public function __construct(
        public string $key,
        private array $copy,
        public bool $indexable = true,
        public bool $legalDraft = false,
    ) {}

    /** A translated field, null when empty. */
    public function text(string $field, string $locale): ?string
    {
        $value = ContentFiles::localized($this->copy[$field] ?? null, $locale);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function title(string $locale): string
    {
        return (string) $this->text('title', $locale);
    }

    /** Whether search engines may index the page (English additionally needs seo.english_approved). */
    public function isIndexable(): bool
    {
        return $this->indexable && ! $this->legalDraft;
    }
}
