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

        $default = $locations[0] ?? null;
        $selected = collect($locations)->firstWhere('slug', $request->query('location')) ?? $default;

        $plans = $selected
            ? PricePlan::query()->visibleToPublic()->currentlyValid()
                ->where('location_id', $selected['id'])->with('category')->ordered()->get()
            : collect();

        // Demo location views stay out of the index.
        $hasDemo = ($selected['demo'] ?? false) || $plans->contains('is_demo', true);
        $seo = $this->pageSeo('pricing', $page, hasDemoContent: $hasDemo);

        // Another club's price list is its own noindex view (those prices also live on the club page).
        // The default club or an unknown value shows the clean page, so it keeps the clean canonical.
        if ($selected !== null && $selected['slug'] !== ($default['slug'] ?? null)) {
            $seo->variant((string) $this->variantUrl('pricing', ['location' => $selected['slug']]));
        }

        return $this->render('public/Pricing', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $locations,
            'selected' => $selected['slug'] ?? null,
            'groups' => $this->presenter->priceGroups($plans, $locale),
            'hasUnconfirmed' => $plans->contains('needs_confirmation', true),
        ]);
    }
}
