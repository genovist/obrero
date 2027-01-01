<?php

use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\ReferenceController;
use Illuminate\Support\Facades\Route;

/*
 * JSON API for a future mobile app. Guide: docs/api.md
 * Anything the website shows only after login needs a token here, behind the same role rules.
 */
Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public on the website too.
    Route::get('/categories', [ReferenceController::class, 'categories'])->name('categories');
    Route::get('/barangays', [ReferenceController::class, 'barangays'])->name('barangays');

    Route::middleware(['auth:sanctum', 'password.fresh', 'agreements', 'role:worker'])->group(function () {
        Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{job}', [JobController::class, 'show'])->whereNumber('job')->name('jobs.show');
    });
});
