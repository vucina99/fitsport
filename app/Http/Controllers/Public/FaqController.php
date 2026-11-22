<?php

namespace App\Http\Controllers\Public;

use App\Models\Faq;
use Inertia\Response;

class FaqController extends PublicController
{
    public function __invoke(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('faq');
        $faqs = Faq::query()->visibleToPublic()->ordered()->get();

        // No FAQPage markup: Google limits FAQ rich results to authoritative government and health sites.
        return $this->render('public/Faq', $this->pageSeo('faq', $page), [
            'page' => $this->presenter->page($page, $locale),
            'faqs' => $faqs->map(fn (Faq $f) => $this->presenter->faq($f, $locale))->all(),
        ]);
    }
}
