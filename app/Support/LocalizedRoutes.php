<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Single source of truth for public page slugs per locale.
 *
 * Serbian lives at the root, English under /en with English slugs.
 * Route names follow "{locale}.{key}".
 */
final class LocalizedRoutes
{
    public const LOCALES = ['sr', 'en'];

    public const DEFAULT_LOCALE = 'sr';

    /** @var array<string, array{sr: string, en: string}> */
    public const PAGES = [
        'home' => ['sr' => '', 'en' => ''],
        'about' => ['sr' => 'o-nama', 'en' => 'about'],
        'locations' => ['sr' => 'lokacije', 'en' => 'locations'],
        'locations.show' => ['sr' => 'lokacije/{location}', 'en' => 'locations/{location}'],
        'pricing' => ['sr' => 'cenovnik', 'en' => 'pricing'],
        'one-pass' => ['sr' => 'one-pass', 'en' => 'one-pass'],
        'trainings' => ['sr' => 'treninzi', 'en' => 'trainings'],
        'schedule' => ['sr' => 'raspored', 'en' => 'schedule'],
        'equipment' => ['sr' => 'oprema', 'en' => 'equipment'],
        'gallery' => ['sr' => 'galerija', 'en' => 'gallery'],
        'corporate' => ['sr' => 'korporativni-fitnes', 'en' => 'corporate-fitness'],
        'partners' => ['sr' => 'partneri', 'en' => 'partners'],
        'faq' => ['sr' => 'faq', 'en' => 'faq'],
        'news' => ['sr' => 'novosti', 'en' => 'news'],
        'news.show' => ['sr' => 'novosti/{slug}', 'en' => 'news/{slug}'],
        'contact' => ['sr' => 'kontakt', 'en' => 'contact'],
        'feedback' => ['sr' => 'zalbe-i-sugestije', 'en' => 'feedback'],
        'privacy' => ['sr' => 'politika-privatnosti', 'en' => 'privacy-policy'],
        'cookies' => ['sr' => 'kolacici', 'en' => 'cookies'],
        // Newsletter: the sign-up form posts here; the links in the e-mails open the other two.
        'newsletter' => ['sr' => 'newsletter', 'en' => 'newsletter'],
        'newsletter.confirm' => ['sr' => 'newsletter/potvrda/{token}', 'en' => 'newsletter/confirm/{token}'],
        'newsletter.unsubscribe' => ['sr' => 'newsletter/odjava/{token}', 'en' => 'newsletter/unsubscribe/{token}'],
    ];

    /** Pages with their own copy and SEO in resources/content/pages.php. */
    public const STATIC_PAGE_KEYS = [
        'home', 'about', 'locations', 'pricing', 'one-pass', 'trainings', 'schedule', 'equipment', 'gallery',
        'corporate', 'partners', 'faq', 'news', 'contact', 'feedback', 'privacy', 'cookies',
    ];

    public static function isLocale(?string $locale): bool
    {
        return in_array($locale, self::LOCALES, true);
    }

    public static function prefix(string $locale): string
    {
        return $locale === self::DEFAULT_LOCALE ? '' : $locale;
    }

    /** Path pattern relative to the locale prefix, e.g. "lokacije/{location}". */
    public static function slug(string $key, string $locale): string
    {
        return self::PAGES[$key][$locale];
    }

    /** Absolute path pattern including the prefix, e.g. "/en/locations/{location}". */
    public static function pattern(string $key, string $locale): string
    {
        $path = trim(self::prefix($locale).'/'.self::slug($key, $locale), '/');

        return '/'.$path;
    }

    /**
     * Patterns for every page in one locale, consumed by the frontend $url() helper.
     *
     * @return array<string, string>
     */
    public static function patterns(string $locale): array
    {
        $patterns = [];
        foreach (array_keys(self::PAGES) as $key) {
            $patterns[$key] = self::pattern($key, $locale);
        }

        return $patterns;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function url(string $key, string $locale, array $parameters = [], bool $absolute = true): string
    {
        return route("{$locale}.{$key}", $parameters, $absolute);
    }

    public static function routeName(string $key, string $locale): string
    {
        return "{$locale}.{$key}";
    }

    /**
     * Split the current route name into [locale, key], or null for non-public routes.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function parse(?string $routeName): ?array
    {
        if ($routeName === null || ! str_contains($routeName, '.')) {
            return null;
        }

        [$locale, $key] = explode('.', $routeName, 2);

        if (! self::isLocale($locale) || ! array_key_exists($key, self::PAGES)) {
            return null;
        }

        return [$locale, $key];
    }

    public static function currentKey(): ?string
    {
        return self::parse(Route::currentRouteName())[1] ?? null;
    }

    public static function otherLocale(string $locale): string
    {
        return $locale === 'sr' ? 'en' : 'sr';
    }
}
