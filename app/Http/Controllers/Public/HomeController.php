<?php

namespace App\Http\Controllers\Public;

use App\Models\Location;
use App\Models\NewsPost;
use App\Models\PricePlan;
use App\Models\Setting;
use App\Models\TrainingType;
use App\Services\Schedule\ClassScheduleService;
use App\Support\PublicContext;
use Inertia\Response;

class HomeController extends PublicController
{
    public function __invoke(PublicContext $context, ClassScheduleService $schedule): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('home');

        $locations = Location::query()->visibleToPublic()->ordered()->with(['openingHours', 'heroMedia'])->get();
        $primary = $context->primaryLocation();

        $programs = TrainingType::query()->visibleToPublic()->ordered()->limit(6)->get();

        $prices = $primary
            ? PricePlan::query()->visibleToPublic()->currentlyValid()->where('location_id', $primary->id)
                ->with('category')->ordered()->limit(4)->get()
            : collect();

        $upcoming = $schedule->upcoming(5);
        $news = NewsPost::query()->visibleToPublic()->latestFirst()->with('cover')->limit(3)->get();

        $hasDemo = $locations->contains('is_demo', true)
            || $programs->contains('is_demo', true)
            || $upcoming->contains('is_demo', true)
            || $news->contains('is_demo', true);

        $seo = $this->pageSeo('home', $page, hasDemoContent: $hasDemo);
        if ($organization = $this->organizationSchema()) {
            $seo->addJsonLd($organization);
        }

        return $this->render('public/Home', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'hero' => [
                'hours' => $primary ? $context->hoursSummary($primary, $locale) : null,
                'opens' => $primary?->openingHours->first()?->opensAtShort(),
                'closes' => $primary?->openingHours->first()?->closesAtShort(),
            ],
            'locations' => $locations->map(fn (Location $l) => $this->presenter->locationCard($l, $locale))->all(),
            'programs' => $programs->map(fn ($t) => $this->presenter->trainingType($t, $locale))->all(),
            'prices' => $prices->map(fn ($p) => $this->presenter->pricePlan($p, $locale))->all(),
            'pricesLocation' => $primary?->getTranslation('name', $locale),
            'upcoming' => $upcoming->map(fn ($s) => $this->presenter->session($s, $locale))->all(),
            'news' => $news->map(fn ($n) => $this->presenter->newsCard($n, $locale))->all(),
        ]);
    }

    /**
     * Organization markup built only from settings marked as verified in the CMS.
     *
     * @return array<string, mixed>|null
     */
    private function organizationSchema(): ?array
    {
        $verified = Setting::verified();

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => Setting::get('site.name', 'Fit Sport'),
            'url' => url('/'),
            'logo' => asset('img/logoes/02_logo_dvobojni.png'),
            'email' => $verified['contact.email'] ?? null,
            'telephone' => $verified['contact.phone'] ?? null,
            'sameAs' => array_values(array_filter([
                $verified['social.instagram'] ?? null,
                $verified['social.facebook'] ?? null,
            ])) ?: null,
        ]);

        return count($schema) > 4 ? $schema : null;
    }
}
