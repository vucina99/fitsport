<?php

namespace App\Support;

use App\Content\Club;
use App\Content\Clubs;
use App\Content\SiteSettings;

/**
 * Site-wide public data shared with every page: contact block and the clubs.
 */
class PublicContext
{
    public function __construct(
        private readonly Clubs $clubs,
        private readonly SiteSettings $settings,
    ) {}

    /**
     * Every club with its own contact details (each club has its own phone and address).
     *
     * @return list<array{id: int, slug: string, name: string, demo: bool, verified: bool, openingSoon: bool, address: ?string, mapsHref: ?string, phone: ?string, phoneHref: ?string, email: ?string, hoursSummary: ?string, href: string}>
     */
    public function locations(string $locale): array
    {
        return array_map(fn (Club $club) => [
            'id' => $club->id,
            'slug' => $club->slug,
            'name' => $club->name($locale),
            'demo' => false,
            'verified' => $club->verified,
            'openingSoon' => $club->openingSoon,
            'address' => $club->address(),
            'mapsHref' => $club->mapsHref(),
            'phone' => $club->phone,
            'phoneHref' => $this->phoneHref($club->phone),
            'email' => $club->email,
            'hoursSummary' => $this->hoursSummary($club, $locale),
            'href' => LocalizedRoutes::url('locations.show', $locale, ['location' => $club->slug], false),
        ], $this->clubs->all());
    }

    /** A dialable tel: link, or null when the value is not a phone number. */
    public function phoneHref(?string $phone): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $phone) ?? '';

        return strlen(ltrim($digits, '+')) >= 6 ? 'tel:'.$digits : null;
    }

    /** The first verified club: reference for the contact block and the One Pass prices. */
    public function primaryLocation(): ?Club
    {
        return $this->clubs->primary();
    }

    /**
     * @return array<string, mixed>
     */
    public function site(string $locale): array
    {
        $club = $this->primaryLocation();
        $phone = $this->settings->phone() ?? $club?->phone;
        $locations = $this->locations($locale);

        // All three networks are always shown (owner, 22.11.2026); a profile that is not
        // set yet has href null and renders as a placeholder icon.
        $labels = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'];
        $profiles = $this->settings->socials();
        $socials = array_map(fn (string $key) => [
            'key' => $key,
            'label' => $labels[$key],
            'href' => $profiles[$key] ?? null,
        ], array_keys($labels));

        return [
            'name' => $this->settings->name(),
            'phone' => $phone,
            'phoneHref' => $this->phoneHref($phone),
            'email' => $this->settings->email() ?? $club?->email,
            'address' => $club?->address(),
            'hoursSummary' => $club ? $this->hoursSummary($club, $locale) : null,
            'socials' => $socials,
            'locations' => $locations,
            'sharedHours' => $this->sharedHours($locations),
            'app' => $this->settings->app(),
            'tracking' => $this->tracking(),
        ];
    }

    /**
     * Only the ids the browser needs. The scripts themselves load client side,
     * and only after the visitor consents to the matching cookie category.
     *
     * @return array{gaId: ?string, pixelId: ?string}
     */
    public function tracking(): array
    {
        return [
            'gaId' => $this->settings->analyticsId(),
            'pixelId' => $this->settings->pixelId(),
        ];
    }

    /**
     * One line for the whole site when every club keeps the same hours, so the
     * hours are shown once instead of under each club.
     *
     * @param  list<array<string, mixed>>  $locations
     */
    public function sharedHours(array $locations): ?string
    {
        $summaries = array_unique(array_map(fn (array $club) => $club['hoursSummary'], $locations));

        return count($locations) > 0 && count($summaries) === 1 ? $summaries[0] : null;
    }

    /** "Svaki dan 06:00-23:00" when all seven days match, otherwise null (the club page shows the table). */
    public function hoursSummary(Club $club, string $locale): ?string
    {
        $hours = $club->hours;
        if (count($hours) !== 7 || in_array(null, $hours, true)) {
            return null;
        }

        $first = reset($hours);
        foreach ($hours as $window) {
            if ($window !== $first) {
                return null;
            }
        }

        return trans('ui.locations.every_day', [], $locale).' '.$first[0].'-'.$first[1];
    }
}
