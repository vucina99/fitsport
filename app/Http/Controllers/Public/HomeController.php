<?php

namespace App\Http\Controllers\Public;

use App\Content\Club;
use App\Content\Clubs;
use App\Content\PriceList;
use App\Content\PricePlan;
use App\Content\Programmes;
use App\Content\SiteSettings;
use App\Content\Timetable;
use App\Enums\PriceUnit;
use App\Models\NewsPost;
use App\Services\Pricing\OnePassOffer;
use Inertia\Response;

class HomeController extends PublicController
{
    public function __invoke(Clubs $clubs, Programmes $programmes, PriceList $prices, Timetable $timetable, OnePassOffer $onePass, SiteSettings $settings): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('home');
        $primary = $clubs->primary();

        $upcoming = $timetable->upcoming(5);
        $news = NewsPost::query()->visibleToPublic()->latestFirst()->with('cover')->limit(3)->get();

        $seo = $this->pageSeo('home', $page, hasDemoContent: $news->contains('is_demo', true));
        $seo->addJsonLd($this->seo->website());
        if ($organization = $this->organizationSchema($settings)) {
            $seo->addJsonLd($organization);
        }

        return $this->render('public/Home', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'locations' => array_map(fn (Club $club) => $this->presenter->locationCard($club, $locale), $clubs->all()),
            'programs' => array_map(fn ($programme) => $this->presenter->trainingType($programme, $locale), array_slice($programmes->all(), 0, 6)),
            'prices' => array_map(fn ($plan) => $this->presenter->pricePlan($plan, $locale), $primary ? $this->cardPrices($prices->forClub($primary)) : []),
            'onePass' => $onePass->for($primary, $locale),
            'upcoming' => array_map(fn ($slot) => $this->presenter->session($slot, $locale), $upcoming),
            'news' => $news->map(fn ($n) => $this->presenter->newsCard($n, $locale))->all(),
        ]);
    }

    /**
     * The home price card (owner, 08.12.2026): One Pass on 12 and 6 months, the student plan,
     * the year paid at once and then the single month. No day pass and no group classes here.
     *
     * @param  list<PricePlan>  $plans
     * @return list<PricePlan>
     */
    private function cardPrices(array $plans): array
    {
        $rank = fn (PricePlan $plan): int => match (true) {
            $plan->categorySlug() === OnePassOffer::CATEGORY && $plan->commitmentMonths !== null => 0,
            $plan->categorySlug() === OnePassOffer::STUDENT_CATEGORY => 1,
            $plan->unit === PriceUnit::Year => 2,
            default => 3,
        };

        return collect($plans)
            ->filter(fn (PricePlan $plan) => $plan->categorySlug() !== 'grupni' && $plan->unit !== PriceUnit::Day)
            ->sortBy([
                fn (PricePlan $a, PricePlan $b) => $rank($a) <=> $rank($b),
                fn (PricePlan $a, PricePlan $b) => $b->commitmentMonths <=> $a->commitmentMonths,
            ])
            ->values()
            ->all();
    }

    /**
     * Organization markup built only from values confirmed in resources/content/site.php.
     *
     * @return array<string, mixed>|null
     */
    private function organizationSchema(SiteSettings $settings): ?array
    {
        $socials = $settings->socials();

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $this->seo->organizationId(),
            // Same name and alternate names as the WebSite markup (Google site names guide).
            'name' => config('seo.site_name'),
            'alternateName' => $this->seo->alternateNames(),
            'url' => $this->seo->homeUrl(),
            'logo' => asset('img/logoes/02_logo_dvobojni.png'),
            'email' => $settings->isVerified('email') ? $settings->email() : null,
            'telephone' => $settings->isVerified('phone') ? $settings->phone() : null,
            'sameAs' => array_values(array_filter(
                $socials,
                fn (?string $href, string $network) => $href !== null && $settings->isVerified($network),
                ARRAY_FILTER_USE_BOTH,
            )) ?: null,
        ]);

        return count($schema) > 6 ? $schema : null;
    }
}
