<?php

use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\ComplaintWorkflowController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MediaPickerController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\PartnerController;
use Illuminate\Support\Facades\Route;

// Loaded inside the authenticated admin group (prefix "admin", name "admin.").
// Module C: news, partners, media library, contact messages, complaints.

Route::resource('news', NewsController::class)->except('show')->parameters(['news' => 'post']);
Route::resource('partners', PartnerController::class)->except('show');

// JSON endpoint for the MediaPicker component (declared before the resource routes).
Route::get('media/picker', MediaPickerController::class)->name('media.picker');
Route::resource('media', MediaController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['media' => 'media']);

Route::controller(ContactMessageController::class)->prefix('messages')->name('messages.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{message}', 'show')->name('show');
    Route::post('{message}/archive', 'archive')->name('archive');
    Route::delete('{message}', 'destroy')->name('destroy');
});

// Complaints are private: admin only, never public, never in the sitemap.
Route::prefix('complaints')->name('complaints.')->group(function () {
    Route::get('/', [ComplaintController::class, 'index'])->name('index');
    Route::get('{complaint}', [ComplaintController::class, 'show'])->name('show');
    Route::delete('{complaint}', [ComplaintController::class, 'destroy'])->name('destroy');
    Route::post('{complaint}/status', [ComplaintWorkflowController::class, 'status'])->name('status');
    Route::post('{complaint}/note', [ComplaintWorkflowController::class, 'note'])->name('note');
    Route::post('{complaint}/priority', [ComplaintWorkflowController::class, 'priority'])->name('priority');
    Route::post('{complaint}/assign', [ComplaintWorkflowController::class, 'assign'])->name('assign');
});
