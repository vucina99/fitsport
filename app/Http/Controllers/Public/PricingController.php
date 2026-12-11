<?php

namespace App\Http\Controllers\Public;

use App\Content\Clubs;
use App\Content\PriceList;
use App\Support\PublicContext;
use Illuminate\Http\Request;
use Inertia\Response;

class PricingController extends PublicController
{
    public function __invoke(Request $request, PublicContext $context, Clubs $clubs, PriceList $prices): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('pricing');
        $locations = $context->locations($locale);

        $default = $locations[0] ?? null;
        $selected = collect($locations)->firstWhere('slug', $request->query('location')) ?? $default;

        $club = $selected ? $clubs->find($selected['slug']) : null;
        $plans = $club ? $prices->forClub($club) : [];

        // Views with demo prices (a club that is not verified yet) stay out of the index.
        $seo = $this->pageSeo('pricing', $page, hasDemoContent: collect($plans)->contains(fn ($plan) => $plan->demo));

        // Another club's price list is its own noindex view (those prices also live on the club page).
        // The default club or an unknown value shows the clean page, so it keeps the clean canonical.
        if ($selected !== null && $selected['slug'] !== ($default['slug'] ?? null)) {
            $seo->variant((string) $this->variantUrl('pricing', ['location' => $selected['slug']]));
        }

        return $this->render('public/Pricing', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $locations,
            'selected' => $selected['slug'] ?? null,
            'groups' => $this->presenter->priceGroups($plans, $locale, $club ? $prices->groupNotes($club) : []),
            'hasUnconfirmed' => false,
        ]);
    }
}
