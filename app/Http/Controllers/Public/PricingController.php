<?php

namespace App\Http\Controllers\Public;

use App\Models\PricePlan;
use App\Support\PublicContext;
use Illuminate\Http\Request;
use Inertia\Response;

class PricingController extends PublicController
{
    public function __invoke(Request $request, PublicContext $context): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('pricing');
        $locations = $context->locations($locale);

        $selected = collect($locations)->firstWhere('slug', $request->query('location')) ?? ($locations[0] ?? null);

        $plans = $selected
            ? PricePlan::query()->visibleToPublic()->currentlyValid()
                ->where('location_id', $selected['id'])->with('category')->ordered()->get()
            : collect();

        // Canonical is always the clean URL; demo location views stay out of the index.
        $hasDemo = ($selected['demo'] ?? false) || $plans->contains('is_demo', true);

        return $this->render('public/Pricing', $this->pageSeo('pricing', $page, hasDemoContent: $hasDemo), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $locations,
            'selected' => $selected['slug'] ?? null,
            'groups' => $this->presenter->priceGroups($plans, $locale),
            'hasUnconfirmed' => $plans->contains('needs_confirmation', true),
        ]);
    }
}
