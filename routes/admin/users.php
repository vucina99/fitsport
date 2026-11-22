<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserStatusController;
use Illuminate\Support\Facades\Route;

// Loaded inside the authenticated admin group (prefix "admin", name "admin.").
// CMS accounts (administrators only, enforced by UserPolicy) and "Moj nalog"
// (every signed-in CMS user, own name and password only).

Route::resource('users', UserController::class)->except('show');
Route::post('users/{user}/deactivate', [UserStatusController::class, 'deactivate'])->name('users.deactivate');
Route::post('users/{user}/activate', [UserStatusController::class, 'activate'])->name('users.activate');

Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
// Throttled: the form checks the current password.
Route::put('account', [AccountController::class, 'update'])->middleware('throttle:10,1')->name('account.update');
