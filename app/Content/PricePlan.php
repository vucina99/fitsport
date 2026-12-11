<?php

namespace App\Content;

use App\Enums\PriceUnit;

/**
 * One price from resources/content/pricing.php, in whole RSD. A plan with
 * commitment_months is paid in that many monthly instalments (One Pass).
 */
final readonly class PricePlan
{
    /**
     * @param  array{slug: string, sort: int, name: array<string, string>, description: ?array<string, string>}  $category
     * @param  array<string, mixed>  $copy  translated fields: name, description, conditions
     */
    public function __construct(
        public int $id,
        public array $category,
        private array $copy,
        public int $price,
        public PriceUnit $unit,
        public ?int $commitmentMonths,
        public bool $featured,
        public bool $demo,
        /** A group class One Pass covers: the list shows its One Pass rates next to the price. */
        public bool $withOnePass = false,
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

    public function categorySlug(): string
    {
        return $this->category['slug'];
    }
}
