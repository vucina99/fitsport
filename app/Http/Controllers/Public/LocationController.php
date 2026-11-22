<?php

namespace App\Http\Controllers\Public;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use App\Models\PricePlan;
use App\Services\Schedule\ClassScheduleService;
use App\Support\LocalizedRoutes;
use App\Support\PublicContext;
use Carbon\CarbonImmutable;
use Inertia\Response;

class LocationController extends PublicController
{
    /** Photos sent to the page: the first twelve are tiles, all of them open in the lightbox. */
    private const GALLERY_LIMIT = 48;

    public function index(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('locations');

        $locations = Location::query()->visibleToPublic()->ordered()->with(['openingHours', 'heroMedia'])->get();

        return $this->render('public/Locations', $this->pageSeo('locations', $page, hasDemoContent: $locations->contains('is_demo', true)), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $locations->map(fn (Location $l) => $this->presenter->locationCard($l, $locale))->all(),
        ]);
    }

    public function show(string $location, ClassScheduleService $schedule, PublicContext $context): Response
    {
        $locale = $this->locale();
        $model = $this->findVisible($location);
        $model->load(['openingHours', 'heroMedia']);

        $plans = PricePlan::query()->visibleToPublic()->currentlyValid()
            ->where('location_id', $model->id)->with('category')->ordered()->get();

        $weekStart = CarbonImmutable::now(config('fitsport.timezone'))->startOfWeek();
        $sessions = $schedule->weekFor($weekStart, ['location_ids' => [$model->id]]);

        $gallery = Media::query()->visibleToPublic()->inCollection(MediaCollection::Gallery)
            ->where('location_id', $model->id)->orderBy('sort_order')->limit(self::GALLERY_LIMIT)->get();

        $others = Location::query()->visibleToPublic()->ordered()->whereKeyNot($model->id)->with(['openingHours', 'heroMedia'])->get();

        // Any demo item on the page (hero photo, sample sessions, prices, photos or demo sister locations)
        // keeps the page out of the index, even for the verified location.
        $showsDemo = (bool) $model->heroMedia?->is_demo
            || $sessions->contains('is_demo', true)
            || $plans->contains('is_demo', true)
            || $gallery->contains('is_demo', true)
            || $others->contains('is_demo', true);

        $name = $model->getTranslation('name', $locale);
        $parameters = ['sr' => ['location' => $model->slug], 'en' => ['location' => $model->slug]];

        $seo = $this->seo->forPage(
            key: 'locations.show',
            locale: $locale,
            title: $model->getTranslation('seo_title', $locale) ?: $name,
            description: $model->getTranslation('seo_description', $locale) ?: (string) $model->getTranslation('intro', $locale),
            parameters: $parameters,
            indexable: $model->isIndexable() && ! $showsDemo,
            englishApproved: $model->isTranslationApproved(),
        );

        $seo->addJsonLd($this->seo->breadcrumbs([
            [__('ui.nav.home'), route("{$locale}.home")],
            [__('ui.nav_group.locations'), route("{$locale}.locations")],
            [$name, LocalizedRoutes::url('locations.show', $locale, ['location' => $model->slug])],
        ]));

        if ($model->allowsStructuredData()) {
            $seo->addJsonLd($this->gymSchema($model, $locale));
        }

        return $this->render('public/LocationShow', $seo, [
            'location' => $this->presenter->locationDetail($model, $locale),
            'priceGroups' => $this->presenter->priceGroups($plans, $locale),
            'sessions' => $sessions->map(fn ($s) => $this->presenter->session($s, $locale))->values()->all(),
            'weekStart' => $weekStart->format('Y-m-d'),
            'gallery' => $gallery->map(fn (Media $m) => $this->presenter->media($m, $locale))->all(),
            'galleryTotal' => $gallery->count() < self::GALLERY_LIMIT
                ? $gallery->count()
                : Media::query()->visibleToPublic()->inCollection(MediaCollection::Gallery)->where('location_id', $model->id)->count(),
            'others' => $others->map(fn (Location $l) => $this->presenter->locationCard($l, $locale))->all(),
            'preview' => $model->isPreviewOnly(),
        ]);
    }

    /**
     * Published real locations for everyone; demo/draft previews only when allowed.
     */
    private function findVisible(string $slug): Location
    {
        $location = Location::query()->where('slug', $slug)->first();
        abort_if($location === null, 404);

        $canPreview = (bool) auth()->user()?->canManageContent();
        if ($canPreview) {
            return $location;
        }

        $visible = Location::query()->visibleToPublic()->whereKey($location->id)->exists();
        abort_unless($visible, 404);

        if ($location->isPreviewOnly() && config('fitsport.demo_preview_requires_auth')) {
            abort(404);
        }

        return $location;
    }

    /**
     * ExerciseGym (a LocalBusiness subtype) built only from verified fields. No geo, rating or reviews.
     *
     * @return array<string, mixed>
     */
    private function gymSchema(Location $location, string $locale): array
    {
        $days = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        $hours = $location->openingHours
            ->reject(fn ($hour) => $hour->is_closed)
            ->map(fn ($hour) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/'.$days[$hour->day_of_week],
                'opens' => $hour->opensAtShort(),
                'closes' => $hour->closesAtShort(),
            ])->values()->all();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'ExerciseGym',
            'name' => 'Fit Sport '.$location->getTranslation('name', 'sr'),
            'url' => LocalizedRoutes::url('locations.show', $locale, ['location' => $location->slug]),
            'image' => asset('img/logoes/02_logo_dvobojni.png'),
            'telephone' => $location->phone,
            'email' => $location->email,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $location->address_line,
                'addressLocality' => $location->city,
                'postalCode' => $location->postal_code,
                'addressCountry' => 'RS',
            ]),
            'openingHoursSpecification' => $hours ?: null,
            'hasMap' => $location->map_url,
        ]);
    }
}
