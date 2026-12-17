<?php

namespace App\Support\Seo;

use App\Support\LocalizedRoutes;

/**
 * Builds consistent SeoData for localized public routes:
 * self canonical, reciprocal hreflang (sr-RS, en, x-default) and robots rules.
 */
final class SeoBuilder
{
    /**
     * @param  array{sr?: array<string, mixed>, en?: array<string, mixed>}  $parameters  route parameters per locale
     * @param  bool  $indexable  false for drafts, demo content, legal drafts
     * @param  bool  $englishApproved  false keeps the English version out of the index
     */
    public function forPage(
        string $key,
        string $locale,
        string $title,
        string $description,
        array $parameters = [],
        bool $indexable = true,
        bool $englishApproved = true,
    ): SeoData {
        $urls = [];
        foreach (LocalizedRoutes::LOCALES as $candidate) {
            $urls[$candidate] = LocalizedRoutes::url($key, $candidate, $parameters[$candidate] ?? []);
        }

        $seo = SeoData::make($this->title($title), $this->description($description))
            ->canonical($urls[$locale])
            ->noindex(! $indexable)
            ->ogImage($this->absolute(config('seo.default_og_image')));

        // A finished English page kept out of the index: Google still follows its links to the Serbian pages.
        if ($indexable && $locale !== 'sr' && ! $englishApproved) {
            $seo->excluded();
        }

        // Reciprocal hreflang only when both language versions are indexable.
        if ($indexable && $englishApproved) {
            $seo->alternates([
                ['hreflang' => config('seo.hreflang.sr'), 'href' => $urls['sr']],
                ['hreflang' => config('seo.hreflang.en'), 'href' => $urls['en']],
                ['hreflang' => 'x-default', 'href' => $urls['sr']],
            ]);
        }

        return $seo;
    }

    /**
     * BreadcrumbList structured data. Items are [name, url] pairs, last one is the current page.
     *
     * @param  list<array{0: string, 1: string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn (array $item, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item[0],
                    'item' => $item[1],
                ],
                $items,
                array_keys($items),
            ),
        ];
    }

    /**
     * WebSite markup for the home page: the site name Google shows next to the results.
     * One name for both languages (site names work per domain, not per subfolder).
     *
     * @return array<string, mixed>
     */
    public function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $this->homeUrl().'#website',
            'name' => config('seo.site_name'),
            'alternateName' => $this->alternateNames(),
            'url' => $this->homeUrl(),
            'publisher' => ['@id' => $this->organizationId()],
        ];
    }

    /**
     * Other names people use for the brand, in order of preference, ending with the domain.
     *
     * @return list<string>
     */
    public function alternateNames(): array
    {
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url(url('/'), PHP_URL_HOST)));

        return array_values(array_unique(array_filter([
            ...config('seo.alternate_names', []),
            $host !== '' && str_contains($host, '.') ? $host : null,
        ])));
    }

    public function organizationId(): string
    {
        return $this->homeUrl().'#organization';
    }

    /** The home page with its trailing slash, the form Google shows in its examples. */
    public function homeUrl(): string
    {
        return rtrim(url('/'), '/').'/';
    }

    public function title(string $title): string
    {
        $site = (string) config('seo.site_name');

        if ($title === '' || $title === $site) {
            return $site;
        }

        if (str_contains($title, 'Fit Sport')) {
            return $title;
        }

        return $title.config('seo.title_separator').$site;
    }

    public function description(string $description): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($description)) ?? '');

        return mb_strlen($plain) > 160 ? rtrim(mb_substr($plain, 0, 157)).'...' : $plain;
    }

    public function absolute(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : url($path);
    }
}
