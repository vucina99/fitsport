<?php

namespace App\Http\Controllers\Public;

use App\Models\Location;
use Inertia\Response;

/**
 * Editorial pages whose content is a CMS page record (title, lead, rich body).
 */
class PageController extends PublicController
{
    public function about(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('about');
        $locations = Location::query()->visibleToPublic()->ordered()->with('openingHours')->get();

        return $this->render('public/About', $this->pageSeo('about', $page, hasDemoContent: $locations->contains('is_demo', true)), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $locations->map(fn (Location $l) => $this->presenter->locationCard($l, $locale))->all(),
        ]);
    }

    public function equipment(): Response
    {
        return $this->editorial('equipment', 'public/Equipment');
    }

    public function corporate(): Response
    {
        return $this->editorial('corporate', 'public/Corporate');
    }

    public function legal(string $pageKey): Response
    {
        return $this->editorial($pageKey, 'public/Legal');
    }

    private function editorial(string $key, string $component): Response
    {
        $page = $this->pageRecord($key);

        return $this->render($component, $this->pageSeo($key, $page), [
            'page' => $this->presenter->page($page, $this->locale()),
        ]);
    }
}
