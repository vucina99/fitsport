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
     * Locations the current visitor may see, for navigation and switchers.
     *
     * @return list<array{id: int, slug: string, name: string, demo: bool}>
     */
    public function locations(string $locale): array
    {
        $demo = (bool) config('fitsport.show_demo_content');

        return $this->cache->remember("public.locations.{$locale}.".($demo ? 'demo' : 'live'), fn () => Location::query()
            ->visibleToPublic()
            ->ordered()
            ->get(['id', 'slug', 'name', 'is_demo'])
            ->map(fn (Location $location) => [
                'id' => $location->id,
                'slug' => $location->slug,
                'name' => $location->getTranslation('name', $locale),
                'demo' => $location->is_demo,
            ])
            ->values()
            ->all());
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

        $socials = collect([
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
        ])->map(fn (string $label, string $key) => [
            'key' => $key,
            'label' => $label,
            'href' => Setting::get("social.{$key}"),
        ])->filter(fn (array $social) => filled($social['href']))->values()->all();

        return [
            'name' => Setting::get('site.name') ?? 'Fit Sport',
            'phone' => $phone,
            'phoneHref' => $phone ? 'tel:'.preg_replace('/[^\d+]/', '', (string) $phone) : null,
            'email' => Setting::get('contact.email') ?? $location?->email,
            'address' => $location ? $this->address($location) : null,
            'hoursSummary' => $location ? $this->hoursSummary($location, $locale) : null,
            'socials' => $socials,
        ];
    }

    public function address(Location $location): ?string
    {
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
