<?php

namespace App\Http\Middleware;

use App\Support\LocalizedRoutes;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the locale fixed by the route group (sr at the root, en under /en).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        $locale = LocalizedRoutes::isLocale($locale) ? $locale : LocalizedRoutes::DEFAULT_LOCALE;

        App::setLocale($locale);
        Carbon::setLocale($locale === 'sr' ? 'sr_Latn' : 'en');

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Content-Language', $locale === 'sr' ? 'sr-Latn-RS' : 'en');

        return $response;
    }
}
