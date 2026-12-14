<?php

namespace App\Http\Controllers\Public;

use App\Http\Requests\Public\NewsletterRequest;
use App\Services\Newsletter\NewsletterService;
use App\Support\Seo\SeoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Newsletter sign-up, the confirmation link and unsubscribing. The pages behind
 * the e-mail links are personal, so they are never indexed.
 */
class NewsletterController extends PublicController
{
    public function store(NewsletterRequest $request, NewsletterService $newsletter): RedirectResponse
    {
        if (filled($request->input('website'))) {
            // Honeypot hit: answer like a success so bots learn nothing, store nothing.
            Log::info('Newsletter form honeypot triggered.');

            return back()->with('newsletter', 'pending');
        }

        $newsletter->subscribe((string) $request->validated('email'), $this->locale(), $request);

        return back()->with('newsletter', 'pending');
    }

    public function confirm(string $token, NewsletterService $newsletter): Response
    {
        $subscriber = $newsletter->findByToken($token);
        $state = $subscriber !== null && $newsletter->confirm($subscriber) ? 'confirmed' : 'invalid';

        return $this->status($state)->toResponse(request())->setStatusCode($state === 'invalid' ? 404 : 200);
    }

    /**
     * GET asks first (mail scanners open links on their own), POST unsubscribes.
     * Mail apps send the RFC 8058 one-click POST to the same address.
     */
    public function unsubscribe(Request $request, string $token, NewsletterService $newsletter): Response
    {
        $subscriber = $newsletter->findByToken($token);

        if ($subscriber === null) {
            return $this->status('invalid')->toResponse($request)->setStatusCode(404);
        }

        if ($request->isMethod('post')) {
            $newsletter->unsubscribe($subscriber);

            if ($request->input('List-Unsubscribe') === 'One-Click') {
                return response()->noContent();
            }

            return redirect()->to($request->url());
        }

        $state = $subscriber->unsubscribed_at !== null ? 'unsubscribed' : 'unsubscribe';

        return $this->status($state)->toResponse($request);
    }

    private function status(string $state): \Inertia\Response
    {
        $title = __("ui.newsletter.pages.{$state}_title");
        $seo = SeoData::make($title.' | '.config('seo.site_name'), $title)->noindex();

        return $this->render('public/Newsletter', $seo, ['state' => $state]);
    }
}
