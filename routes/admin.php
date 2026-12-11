<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin (Serbian UI, never indexed, no public registration)
|--------------------------------------------------------------------------
| Only the work that happens day to day: contact messages, complaints and
| suggestions, news and user accounts. Everything else on the site (clubs,
| prices, timetable, FAQ, gallery, pages) lives in resources/content and
| changes through code.
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        require __DIR__.'/admin/inbox.php';
        require __DIR__.'/admin/users.php';
    });
});
