<?php

namespace App\Http\Controllers\Public;

use App\Content\Club;
use App\Content\Clubs;
use App\Content\Gallery;
use App\Content\Photo;
use App\Content\PriceList;
use App\Content\PricePlan;
use App\Content\Timetable;
use App\Support\LocalizedRoutes;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Inertia\Response;

class LocationController extends PublicController
{
    /** Photos sent to the page: the first twelve are tiles, all of them open in the lightbox. */
    private const GALLERY_LIMIT = 48;

    public function index(Clubs $clubs): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('locations');

        return $this->render('public/Locations', $this->pageSeo('locations', $page), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => array_map(fn (Club $club) => $this->presenter->locationCard($club, $locale), $clubs->all()),
        ]);
    }

    public function show(string $location, Clubs $clubs, PriceList $prices, Timetable $timetable, Gallery $gallery): Response
    {
        $locale = $this->locale();
        $club = $clubs->find($location);
        abort_if($club === null, 404);

        $plans = $prices->forClub($club);
        $weekStart = CarbonImmutable::now(config('fitsport.timezone'))->startOfWeek();
        $sessions = $timetable->week($weekStart, [$club->slug]);
        $photos = $gallery->photos($club->slug);
        $others = array_values(array_filter($clubs->all(), fn (Club $other) => $other->id !== $club->id));

        $name = $club->name($locale);
        $parameters = ['sr' => ['location' => $club->slug], 'en' => ['location' => $club->slug]];

        // Prices of a club that is not verified yet are demo: they keep the page out of the index.
        $showsDemo = collect($plans)->contains(fn ($plan) => $plan->demo);

        $seo = $this->seo->forPage(
            key: 'locations.show',
            locale: $locale,
            title: $club->text('seo_title', $locale) ?? $name,
            description: $club->text('seo_description', $locale) ?? (string) $club->text('intro', $locale),
            parameters: $parameters,
            indexable: $club->isIndexable() && ! $showsDemo,
            englishApproved: (bool) config('seo.english_approved'),
        );

        $seo->addJsonLd($this->seo->breadcrumbs([
            [__('ui.nav.home'), route("{$locale}.home")],
            [__('ui.nav_group.locations'), route("{$locale}.locations")],
            [$name, LocalizedRoutes::url('locations.show', $locale, ['location' => $club->slug])],
        ]));

        $images = $this->shareImages($club);
        if (isset($images['og'])) {
            $seo->ogImage($images['og']);
        }

        if ($club->verified) {
            $seo->addJsonLd($this->gymSchema($club, $locale, $plans, $images));
        }

        return $this->render('public/LocationShow', $seo, [
            'location' => $this->presenter->locationDetail($club, $locale),
            'priceGroups' => $this->presenter->priceGroups($plans, $locale, $prices->groupNotes($club)),
            'sessions' => array_map(fn ($slot) => $this->presenter->session($slot, $locale), $sessions),
            'weekStart' => $weekStart->format('Y-m-d'),
            'gallery' => array_map(fn (Photo $photo) => $this->presenter->photo($photo, $locale), array_slice($photos, 0, self::GALLERY_LIMIT)),
            'galleryTotal' => count($photos),
            'others' => array_map(fn (Club $other) => $this->presenter->locationCard($other, $locale), $others),
            'preview' => false,
        ]);
    }

    /**
     * Crops of the club's own photos in public/img/og, named after the club ("fit-sport-centar-16x9.jpg"):
     * the share image and the 16:9, 4:3 and 1:1 photos Google asks for in structured data.
     *
     * @return array<string, string>
     */
    private function shareImages(Club $club): array
    {
        $base = 'img/og/fit-sport-'.Str::slug($club->name('sr'));
        $images = [];

        foreach (['og', '16x9', '4x3', '1x1'] as $variant) {
            if (is_file(public_path("{$base}-{$variant}.jpg"))) {
                $images[$variant] = asset("{$base}-{$variant}.jpg");
            }
        }

        return $images;
    }

    /**
     * ExerciseGym (a LocalBusiness subtype) built only from verified facts: geo only from a
     * sourced map link, no rating or reviews.
     *
     * @param  list<PricePlan>  $plans
     * @param  array<string, string>  $images
     * @return array<string, mixed>
     */
    private function gymSchema(Club $club, string $locale, array $plans, array $images): array
    {
        $days = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $hours = [];
        foreach ($club->hours as $day => $window) {
            if ($window !== null) {
                $hours[] = [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => 'https://schema.org/'.$days[$day],
                    'opens' => $window[0],
                    'closes' => $window[1],
                ];
            }
        }

        $prices = collect($plans)->reject(fn (PricePlan $plan) => $plan->demo)->pluck('price');
        $url = LocalizedRoutes::url('locations.show', $locale, ['location' => $club->slug]);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'ExerciseGym',
            '@id' => LocalizedRoutes::url('locations.show', 'sr', ['location' => $club->slug]).'#gym',
            'name' => 'Fit Sport '.$club->name('sr'),
            'url' => $url,
            'image' => array_values(array_intersect_key($images, array_flip(['16x9', '4x3', '1x1']))) ?: [asset('img/logoes/02_logo_dvobojni.png')],
            'logo' => asset('img/logoes/02_logo_dvobojni.png'),
            'parentOrganization' => ['@id' => $this->seo->organizationId()],
            'telephone' => $club->phone,
            'email' => $club->email,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $club->addressLine,
                'addressLocality' => $club->city,
                'postalCode' => $club->postalCode,
                'addressCountry' => 'RS',
            ]),
            'geo' => $club->latitude !== null && $club->longitude !== null ? [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $club->latitude,
                'longitude' => (float) $club->longitude,
            ] : null,
            'openingHoursSpecification' => $hours ?: null,
            'priceRange' => $prices->isNotEmpty()
                ? number_format((int) $prices->min(), 0, ',', '.').'-'.number_format((int) $prices->max(), 0, ',', '.').' RSD'
                : null,
            'currenciesAccepted' => 'RSD',
            'hasMap' => $club->mapUrl,
        ]);
    }
}
