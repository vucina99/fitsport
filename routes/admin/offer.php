<?php

use App\Http\Controllers\Admin\ClassSessionController;
use App\Http\Controllers\Admin\ClassSessionStatusController;
use App\Http\Controllers\Admin\PriceCategoryController;
use App\Http\Controllers\Admin\PricePlanController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\TrainingTypeController;
use Illuminate\Support\Facades\Route;

// Loaded inside the authenticated admin group (prefix "admin", name "admin.").
// Module B: prices, training programs, trainers and the class schedule.

Route::post('prices/reorder', [PricePlanController::class, 'reorder'])->name('prices.reorder');
Route::post('prices/{price}/duplicate', [PricePlanController::class, 'duplicate'])->name('prices.duplicate');
Route::resource('prices', PricePlanController::class)->except('show');

Route::resource('price-categories', PriceCategoryController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['price-categories' => 'priceCategory']);

Route::patch('training-types/{trainingType}/draft', [TrainingTypeController::class, 'draft'])->name('training-types.draft');
Route::resource('training-types', TrainingTypeController::class)
    ->except('show')
    ->parameters(['training-types' => 'trainingType']);

Route::resource('trainers', TrainerController::class)->except('show');

Route::post('sessions/{session}/cancel', [ClassSessionStatusController::class, 'cancel'])->name('sessions.cancel');
Route::post('sessions/{session}/reinstate', [ClassSessionStatusController::class, 'reinstate'])->name('sessions.reinstate');
Route::patch('sessions/{session}/full', [ClassSessionStatusController::class, 'toggleFull'])->name('sessions.toggle-full');
Route::resource('sessions', ClassSessionController::class)->except('show');
