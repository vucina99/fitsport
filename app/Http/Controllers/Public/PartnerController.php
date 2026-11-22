<?php

namespace App\Http\Controllers\Public;

use App\Models\Partner;
use Inertia\Response;

class PartnerController extends PublicController
{
    public function __invoke(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('partners');
        $partners = Partner::query()->visibleToPublic()->ordered()->with('logo')->get();

        return $this->render('public/Partners', $this->pageSeo('partners', $page, hasDemoContent: $partners->contains('is_demo', true) || $partners->isEmpty()), [
            'page' => $this->presenter->page($page, $locale),
            'partners' => $partners->map(fn (Partner $p) => $this->presenter->partner($p, $locale))->all(),
        ]);
    }
}
