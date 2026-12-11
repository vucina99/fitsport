<?php

namespace App\Http\Controllers\Public;

use App\Content\Clubs;
use App\Http\Requests\Public\ContactMessageRequest;
use App\Services\Contact\ContactMessageService;
use App\Support\PublicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Response;

class ContactController extends PublicController
{
    public function show(PublicContext $context, Clubs $clubs): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('contact');
        $primary = $clubs->primary();

        return $this->render('public/Contact', $this->pageSeo('contact', $page), [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $context->locations($locale),
            'primary' => $primary ? $this->presenter->locationDetail($primary, $locale) : null,
        ]);
    }

    public function store(ContactMessageRequest $request, ContactMessageService $messages): RedirectResponse
    {
        if (filled($request->input('website'))) {
            // Honeypot hit: answer like a success so bots learn nothing, store nothing.
            Log::info('Contact form honeypot triggered.');

            return back()->with('success', __('ui.contact.sent'));
        }

        $messages->submit($request->payload(), $request);

        return back()->with('success', __('ui.contact.sent'));
    }
}
