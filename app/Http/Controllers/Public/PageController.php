<?php

namespace App\Http\Controllers\Public;

use App\Content\Club;
use App\Content\Clubs;
use App\Services\Pricing\OnePassOffer;
use Inertia\Response;

/**
 * Editorial pages whose content is page copy (title, lead, rich body).
 */
class PageController extends PublicController
{
    public function about(Clubs $clubs, OnePassOffer $onePass): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('about');
        $offer = $onePass->for($clubs->primary(), $locale);

        return $this->render('public/About', $this->pageSeo('about', $page), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => array_map(fn (Club $club) => $this->presenter->locationCard($club, $locale), $clubs->all()),
            // The monthly saving with One Pass, from the price list; 0 when there is none.
            'onePassSaving' => $offer['best']['savingPercent'] ?? 0,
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
