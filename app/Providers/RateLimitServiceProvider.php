<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Throttles for public forms and the admin login.
 */
class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Contact and complaint forms: a few honest submissions, then a cool-down.
        RateLimiter::for('public-forms', fn (Request $request) => [
            Limit::perMinute((int) config('fitsport.rate_limits.forms_per_minute', 3))->by('form-min:'.$request->ip()),
            Limit::perHour((int) config('fitsport.rate_limits.forms_per_hour', 12))->by('form-hour:'.$request->ip()),
        ]);

        // Newsletter confirm/unsubscribe links: generous for people, a wall for token guessing.
        RateLimiter::for('newsletter-links', fn (Request $request) => Limit::perMinute(20)->by('newsletter:'.$request->ip()));

        // Admin login: per email+IP and per IP, so one address cannot be hammered.
        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);
    }
}
