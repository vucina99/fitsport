<?php

namespace App\Support;

use App\Models\Location;
use App\Models\Setting;
use App\Services\ContentCache;

/**
 * Site-wide public data shared with every page: contact block, visible locations.
 * Cached through ContentCache, so any CMS change invalidates it.
 */
class PublicContext
{
    public function __construct(private readonly ContentCache $cache) {}

    /**
     * Locations the current visitor may see, with their own contact details
     * (each club has its own phone and address).
     *
     * @return list<array{id: int, slug: string, name: string, demo: bool, verified: bool, address: ?string, phone: ?string, phoneHref: ?string, email: ?string, hoursSummary: ?string, href: string}>
     */
    public function locations(string $locale): array
    {
        $demo = (bool) config('fitsport.show_demo_content');

        return $this->cache->remember("public.locations.v2.{$locale}.".($demo ? 'demo' : 'live'), fn () => Location::query()
            ->visibleToPublic()
            ->ordered()
            ->with('openingHours')
            ->get()
            ->map(fn (Location $location) => [
                'id' => $location->id,
                'slug' => $location->slug,
                'name' => $location->getTranslation('name', $locale),
                'demo' => $location->is_demo,
                'verified' => $location->is_verified,
                'address' => $this->address($location),
                'phone' => $location->phone,
                'phoneHref' => $this->phoneHref($location->phone),
                'email' => $location->email,
                'hoursSummary' => $this->hoursSummary($location, $locale),
                'href' => LocalizedRoutes::url('locations.show', $locale, ['location' => $location->slug], false),
            ])
            ->values()
            ->all());
    }

    /** A dialable tel: link, or null when the stored value is not a phone number. */
    public function phoneHref(?string $phone): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $phone) ?? '';

        return strlen(ltrim($digits, '+')) >= 6 ? 'tel:'.$digits : null;
    }

    /** Memoised for the request: the first real, published location (reference for the contact block). */
    private ?Location $primary = null;

    private bool $primaryLoaded = false;

    public function primaryLocation(): ?Location
    {
        if (! $this->primaryLoaded) {
            // Models are never cached across requests (cache.serializable_classes is off), so only the id is.
            $id = $this->cache->remember('public.primary-location-id', fn () => Location::query()
                ->where('status', 'published')
                ->where('is_demo', false)
                ->ordered()
                ->value('id'));

            $this->primary = $id ? Location::query()->with('openingHours')->find($id) : null;
            $this->primaryLoaded = true;
        }

        return $this->primary;
    }

    /**
     * @return array<string, mixed>
     */
    public function site(string $locale): array
    {
        $location = $this->primaryLocation();
        $phone = Setting::get('contact.phone') ?? $location?->phone;
        $locations = $this->locations($locale);

        // All three networks are always shown (owner, 22.11.2026); a profile not entered in
        // the settings yet has href null and renders as a placeholder icon.
        $socials = collect([
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
        ])->map(fn (string $label, string $key) => [
            'key' => $key,
            'label' => $label,
            'href' => filled($href = Setting::get("social.{$key}")) ? $href : null,
        ])->values()->all();

        return [
            'name' => Setting::get('site.name') ?? 'Fit Sport',
            'phone' => $phone,
            'phoneHref' => $this->phoneHref($phone),
            'email' => Setting::get('contact.email') ?? $location?->email,
            'address' => $location ? $this->address($location) : null,
            'hoursSummary' => $location ? $this->hoursSummary($location, $locale) : null,
            'socials' => $socials,
            'locations' => $locations,
            'sharedHours' => $this->sharedHours($locations),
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
        $id = function (string $key): ?string {
            $value = Setting::get($key);
            $value = is_scalar($value) ? trim((string) $value) : '';

            return $value === '' ? null : $value;
        };

        return [
            'gaId' => $id('analytics.id'),
            'pixelId' => $id('meta.pixel_id'),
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

    public function address(Location $location): ?string
    {
        // Without a street address a bare postal code and city is not an address.
        if (blank($location->address_line)) {
            return null;
        }

        $parts = array_filter([$location->address_line, trim(($location->postal_code ?? '').' '.($location->city ?? ''))]);

        return $parts ? implode(', ', $parts) : null;
    }

    /** "Svaki dan 06:00-23:00" when all days match, otherwise null (the full table is shown on location pages). */
    public function hoursSummary(Location $location, string $locale): ?string
    {
        $hours = $location->openingHours;
        if ($hours->count() !== 7) {
            return null;
        }

        $first = $hours->first();
        $same = $hours->every(fn ($row) => ! $row->is_closed
            && $row->opens_at === $first->opens_at
            && $row->closes_at === $first->closes_at);

        if (! $same) {
            return null;
        }

        return trans('ui.locations.every_day', [], $locale).' '.substr((string) $first->opens_at, 0, 5).'-'.substr((string) $first->closes_at, 0, 5);
    }
}
