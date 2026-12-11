<?php

namespace App\Http\Controllers\Public;

use Inertia\Response;

class FaqController extends PublicController
{
    public function __invoke(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('faq');

        // No FAQPage markup: Google limits FAQ rich results to authoritative government and health sites.
        return $this->render('public/Faq', $this->pageSeo('faq', $page), [
            'page' => $this->presenter->page($page, $locale),
            'faqs' => array_map(fn (array $faq) => $this->presenter->faq($faq, $locale), $this->pages->faqs()),
        ]);
    }
}
