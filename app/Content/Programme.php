<?php

namespace App\Content;

/**
 * A training programme (Tae Bo, HIIT, ...) from resources/content/programmes.php.
 */
final readonly class Programme
{
    /**
     * @param  array<string, mixed>  $copy  translated fields: name, summary, description
     */
    public function __construct(
        public int $id,
        public string $slug,
        private array $copy,
        public ?int $intensity,
        public ?int $duration,
    ) {}

    public function text(string $field, string $locale): ?string
    {
        $value = ContentFiles::localized($this->copy[$field] ?? null, $locale);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function name(string $locale): string
    {
        return (string) $this->text('name', $locale);
    }
}
