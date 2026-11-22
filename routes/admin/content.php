<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\LocationVerificationController;
use App\Http\Controllers\Admin\OpeningHoursController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PageLegalApprovalController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TranslationQueueController;
use Illuminate\Support\Facades\Route;

// Loaded inside the authenticated admin group (prefix "admin", name "admin.").
// Module A: locations, hours, verification, pages, translations queue,
// settings, redirects + SEO overview, activity log.

Route::resource('locations', LocationController::class)->except('show');
Route::put('locations/{location}/hours', [OpeningHoursController::class, 'update'])->name('locations.hours.update');
Route::post('locations/{location}/verify', [LocationVerificationController::class, 'store'])->name('locations.verify');
Route::post('locations/{location}/unverify', [LocationVerificationController::class, 'destroy'])->name('locations.unverify');

// Page keys are fixed (Page::KEYS): no create or delete.
Route::get('pages', [PageController::class, 'index'])->name('pages.index');
Route::get('pages/{page:key}/edit', [PageController::class, 'edit'])->name('pages.edit');
Route::put('pages/{page:key}', [PageController::class, 'update'])->name('pages.update');
Route::post('pages/{page:key}/legal-approve', [PageLegalApprovalController::class, 'store'])->name('pages.legal-approve');

Route::get('translations', TranslationQueueController::class)->name('translations.index');

// Administrators only. The controllers also authorize through SiteSettingsPolicy
// and ActivityLogPolicy; the route middleware is defence in depth.
Route::middleware('can:manage-settings')->group(function () {
    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::resource('redirects', RedirectController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('activity', ActivityLogController::class)->name('activity.index');
});
