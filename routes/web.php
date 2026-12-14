<?php

use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\FaqController;
use App\Http\Controllers\Public\FeedbackController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LocationController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\NewsletterController;
use App\Http\Controllers\Public\OnePassController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PartnerController;
use App\Http\Controllers\Public\PricingController;
use App\Http\Controllers\Public\ScheduleController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\TrainingController;
use App\Support\LocalizedRoutes;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site, one route group per locale
|--------------------------------------------------------------------------
| Serbian at the root, English under /en. Slugs come from LocalizedRoutes.
*/

Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

// The old site exposed its schedule as public JSON. It is gone for good.
Route::get('api/treninzi', fn () => response('', 410))->name('legacy.schedule-api');

foreach (LocalizedRoutes::LOCALES as $locale) {
    $slug = fn (string $key) => LocalizedRoutes::slug($key, $locale);

    Route::middleware("locale:{$locale}")
        ->prefix(LocalizedRoutes::prefix($locale))
        ->name("{$locale}.")
        ->group(function () use ($slug) {
            Route::get($slug('home') ?: '/', HomeController::class)->name('home');
            Route::get($slug('about'), [PageController::class, 'about'])->name('about');
            Route::get($slug('locations'), [LocationController::class, 'index'])->name('locations');
            Route::get($slug('locations.show'), [LocationController::class, 'show'])->name('locations.show');
            Route::get($slug('pricing'), PricingController::class)->name('pricing');
            Route::get($slug('one-pass'), OnePassController::class)->name('one-pass');
            Route::get($slug('trainings'), TrainingController::class)->name('trainings');
            Route::get($slug('schedule'), ScheduleController::class)->name('schedule');
            Route::get($slug('equipment'), [PageController::class, 'equipment'])->name('equipment');
            Route::get($slug('gallery'), GalleryController::class)->name('gallery');
            Route::get($slug('corporate'), [PageController::class, 'corporate'])->name('corporate');
            Route::get($slug('partners'), PartnerController::class)->name('partners');
            Route::get($slug('faq'), FaqController::class)->name('faq');
            Route::get($slug('news'), [NewsController::class, 'index'])->name('news');
            Route::get($slug('news.show'), [NewsController::class, 'show'])->name('news.show');
            Route::get($slug('contact'), [ContactController::class, 'show'])->name('contact');
            Route::post($slug('contact'), [ContactController::class, 'store'])
                ->middleware('throttle:public-forms')
                ->name('contact.store');
            Route::get($slug('feedback'), [FeedbackController::class, 'show'])->name('feedback');
            Route::post($slug('feedback'), [FeedbackController::class, 'store'])
                ->middleware('throttle:public-forms')
                ->name('feedback.store');
            Route::post($slug('newsletter'), [NewsletterController::class, 'store'])
                ->middleware('throttle:public-forms')
                ->name('newsletter');
            Route::get($slug('newsletter.confirm'), [NewsletterController::class, 'confirm'])
                ->middleware('throttle:newsletter-links')
                ->name('newsletter.confirm');
            // POST also answers one-click unsubscribe from mail apps (RFC 8058), so it is exempt from CSRF.
            Route::match(['get', 'post'], $slug('newsletter.unsubscribe'), [NewsletterController::class, 'unsubscribe'])
                ->middleware('throttle:newsletter-links')
                ->name('newsletter.unsubscribe');
            Route::get($slug('privacy'), [PageController::class, 'legal'])->defaults('pageKey', 'privacy')->name('privacy');
            Route::get($slug('cookies'), [PageController::class, 'legal'])->defaults('pageKey', 'cookies')->name('cookies');
        });
}

require __DIR__.'/admin.php';
