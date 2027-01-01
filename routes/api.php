<?php

use App\Http\Controllers\Api\HireController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\PublicJobController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

/*
 * JSON API for a future mobile app and for other websites. Guide: devsite/index.html
 * Anything the website shows only after login needs a token here, behind the same role rules.
 */
Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public on the website too.
    Route::get('/categories', [ReferenceController::class, 'categories'])->name('categories');
    Route::get('/barangays', [ReferenceController::class, 'barangays'])->name('barangays');

    // For other websites. Nothing here may identify a person (see PublicJobResource).
    Route::get('/public/jobs', [PublicJobController::class, 'index'])->name('public.jobs');
    Route::get('/public/jobs/{job}', [PublicJobController::class, 'show'])->whereNumber('job')->name('public.job');

    // The same limit on wrong passwords as the website, counted together.
    Route::post('/login', [TokenController::class, 'store'])->middleware('throttle:login')->name('login');
    Route::post('/logout', [TokenController::class, 'destroy'])->middleware('auth:sanctum')->name('logout');
    Route::get('/me', [TokenController::class, 'me'])->middleware(['auth:sanctum', 'password.fresh'])->name('me');

    Route::middleware(['auth:sanctum', 'password.fresh', 'agreements', 'role:worker'])->group(function () {
        Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{job}', [JobController::class, 'show'])->whereNumber('job')->name('jobs.show');
        Route::post('/jobs/{job}/apply', [JobController::class, 'apply'])->whereNumber('job')->middleware('verified.profile')->name('jobs.apply');
    });

    Route::middleware(['auth:sanctum', 'password.fresh', 'agreements', 'role:employer'])->prefix('hire')->name('hire.')->group(function () {
        // Only once their barangay, city or Obreros approved the account.
        Route::middleware('verified.profile')->group(function () {
            Route::get('/workers', [HireController::class, 'workers'])->name('workers');
            Route::get('/workers/{worker}', [HireController::class, 'worker'])->whereNumber('worker')->name('worker');
            Route::post('/jobs', [HireController::class, 'post'])->name('post');
        });

        Route::get('/jobs', [HireController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/{job}', [HireController::class, 'job'])->whereNumber('job')->name('job');
        Route::post('/jobs/{job}/close', [HireController::class, 'close'])->whereNumber('job')->name('close');
        Route::post('/applications/{application}', [HireController::class, 'stage'])->whereNumber('application')->name('stage');
    });
});
