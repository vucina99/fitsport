<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\ErrorPages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Old-site URLs are answered before routing so unmatched paths can still redirect.
        $middleware->prepend(HandleRedirects::class);
        // Global so 404s for unmatched URLs get the headers too.
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // One-click unsubscribe comes from mail apps without a session; the secret token is the proof.
        $middleware->preventRequestForgery(except: [
            'newsletter/odjava/*',
            'en/newsletter/unsubscribe/*',
        ]);

        $middleware->alias([
            'locale' => SetLocale::class,
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Branded, localized error pages for public visitors (debug pages stay in local dev).
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            return app(ErrorPages::class)->render($response, $request);
        });
    })->create();
