<?php

namespace App\Support;

use App\Http\Middleware\HandleInertiaRequests;
use App\Support\Seo\SeoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Renders branded, localized error pages through Inertia for public visitors.
 */
class ErrorPages
{
    private const HANDLED = [403, 404, 419, 429, 500, 503];

    public function render(Response $response, Request $request): Response
    {
        $status = $response->getStatusCode();

        if (! in_array($status, self::HANDLED, true) || $request->expectsJson()) {
            return $response;
        }

        // Keep the framework's detailed pages while debugging server errors.
        if ($status >= 500 && config('app.debug')) {
            return $response;
        }

        // Expired CSRF token on a form: send the visitor back with a readable message.
        if ($status === 419 && $request->hasSession()) {
            return back()->with('error', __('ui.errors.419_text'));
        }

        $locale = $request->is('en', 'en/*') ? 'en' : LocalizedRoutes::DEFAULT_LOCALE;
        App::setLocale($locale);

        try {
            // Error pages always use the public layout and dictionary, also under /admin.
            $request->attributes->set('fitsport.public_error', true);
            Inertia::share(app(HandleInertiaRequests::class)->share($request));

            $title = __("ui.errors.{$status}_title");
            $seo = SeoData::make($title.' | '.config('seo.site_name'), $title)->noindex();

            return Inertia::render('public/Error', [
                'status' => $status,
                'seo' => $seo->toArray(),
            ])->toResponse($request)->setStatusCode($status);
        } catch (Throwable $exception) {
            report($exception);

            return $response;
        }
    }
}
