<?php

namespace App\Http\Controllers\Public;

use Inertia\Response;

class PartnerController extends PublicController
{
    public function __invoke(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('partners');
        $partners = $this->pages->partners();

        // An empty partner page is not worth indexing.
        return $this->render('public/Partners', $this->pageSeo('partners', $page, hasDemoContent: $partners === []), [
            'page' => $this->presenter->page($page, $locale),
            'partners' => array_map(fn (array $partner) => $this->presenter->partner($partner, $locale), $partners),
        ]);
    }
}
