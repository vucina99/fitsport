<?php

namespace App\Content;

/**
 * One club from resources/content/clubs.php. A club that is not verified yet
 * is public, but stays out of the index, the sitemap and structured data.
 * openingSoon: the gym is not open yet; the site says "Uskoro otvaramo".
 * hasSchedule: false for a gym without group classes; its page has no timetable.
 */
final readonly class Club
{
    /**
     * @param  array<int, array{0: string, 1: string}|null>  $hours  ISO day => [opens, closes], null when closed
     * @param  array<string, mixed>  $copy  translated fields: name, tagline, intro, story, highlights, amenities, seo_title, seo_description
     * @param  string|null  $mapQuery  what to search for in Google Maps when the club has no place link
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $accent,
        public bool $verified,
        private bool $indexable,
        public ?string $addressLine,
        public ?string $city,
        public ?string $postalCode,
        public ?string $phone,
        public ?string $email,
        public ?string $mapUrl,
        public array $hours,
        private array $copy,
        public ?Photo $hero = null,
        private ?string $mapQuery = null,
        public bool $openingSoon = false,
        public bool $hasSchedule = true,
        public ?string $latitude = null,
        public ?string $longitude = null,
    ) {}

    /**
     * @param  array<string, mixed>  $row  one entry of resources/content/clubs.php
     */
    public static function fromContent(array $row, ?Photo $hero): self
    {
        return new self(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            accent: (string) $row['accent'],
            verified: (bool) $row['verified'],
            indexable: (bool) ($row['indexable'] ?? true),
            addressLine: $row['address_line'] ?? null,
            city: $row['city'] ?? null,
            postalCode: $row['postal_code'] ?? null,
            phone: $row['phone'] ?? null,
            email: $row['email'] ?? null,
            mapUrl: $row['map_url'] ?? null,
            hours: $row['hours'] ?? [],
            copy: array_intersect_key($row, array_flip([
                'name', 'tagline', 'intro', 'story', 'highlights', 'amenities', 'seo_title', 'seo_description',
            ])),
            hero: $hero,
            mapQuery: $row['map_query'] ?? null,
            openingSoon: (bool) ($row['opening_soon'] ?? false),
            hasSchedule: (bool) ($row['schedule'] ?? true),
            latitude: isset($row['latitude']) ? (string) $row['latitude'] : null,
            longitude: isset($row['longitude']) ? (string) $row['longitude'] : null,
        );
    }

    public function name(string $locale): string
    {
        return (string) $this->text('name', $locale);
    }

    /** A translated text field, null when empty. */
    public function text(string $field, string $locale): ?string
    {
        $value = ContentFiles::localized($this->copy[$field] ?? null, $locale);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * A translated list field (highlights, amenities).
     *
     * @return list<mixed>
     */
    public function list(string $field, string $locale): array
    {
        return array_values(array_filter((array) ContentFiles::localized($this->copy[$field] ?? null, $locale)));
    }

    /** Allowed in the sitemap, hreflang and structured data. */
    public function isIndexable(): bool
    {
        return $this->verified && $this->indexable;
    }

    /** Street, then postal code and city; null without a street address. */
    public function address(): ?string
    {
        if (blank($this->addressLine)) {
            return null;
        }

        $parts = array_filter([$this->addressLine, trim(($this->postalCode ?? '').' '.($this->city ?? ''))]);

        return implode(', ', $parts);
    }

    /**
     * Where a tap on the address goes: the sourced place link of a verified club,
     * otherwise a Google Maps search for the address (a Maps URL, which opens the
     * Maps app on a phone). Null without an address.
     */
    public function mapsHref(): ?string
    {
        if ($this->address() === null) {
            return null;
        }

        if ($this->verified && filled($this->mapUrl)) {
            return $this->mapUrl;
        }

        $query = filled($this->mapQuery) ? (string) $this->mapQuery : (string) $this->address();

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
    }
}
