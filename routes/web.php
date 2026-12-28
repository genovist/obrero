<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PinController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\Employer\JobPostController;
use App\Http\Controllers\Employer\WorkerDirectoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobBoardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PaperController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'landing'])->name('landing');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/safety', [HomeController::class, 'safety'])->name('safety');
Route::get('/privacy', [HomeController::class, 'privacy'])->name('privacy');
Route::get('/terms', [HomeController::class, 'terms'])->name('terms');

// Sign up and log in: mobile number, SMS code, 6-digit PIN.
Route::middleware('guest')->group(function () {
    Route::get('/signup', [SignupController::class, 'create'])->name('signup');
    Route::post('/signup', [SignupController::class, 'sendCode'])->middleware('throttle:otp')->name('signup.send');
    Route::get('/signup/code', [SignupController::class, 'showCode'])->name('signup.code');
    Route::post('/signup/code', [SignupController::class, 'verifyCode'])->name('signup.verify');
    Route::post('/signup/resend', [SignupController::class, 'resend'])->middleware('throttle:otp')->name('signup.resend');
    Route::get('/signup/pin', [SignupController::class, 'showPin'])->name('signup.pin');
    Route::post('/signup/pin', [SignupController::class, 'store'])->name('signup.store');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    Route::get('/login/code', [LoginController::class, 'showCode'])->name('login.code');
    Route::post('/login/code', [LoginController::class, 'verifyCode'])->middleware('throttle:login')->name('login.verify');
});

// Pick a new PIN after staff gave a temporary one.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/pin', [PinController::class, 'edit'])->name('pin.edit');
    Route::post('/pin', [PinController::class, 'update'])->name('pin.update');
});

Route::middleware(['auth', 'pin.fresh'])->group(function () {
    Route::get('/home', [HomeController::class, 'home'])->name('home');

    // Profile and papers, for workers and employers.
    Route::get('/me', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/me', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/me/visibility', [ProfileController::class, 'visibility'])->name('profile.visibility');
    Route::get('/me/papers', [PaperController::class, 'index'])->name('papers.index');
    Route::post('/me/papers', [PaperController::class, 'store'])->name('papers.store');
    Route::post('/me/papers/submit', [PaperController::class, 'submit'])->name('papers.submit');
    Route::get('/papers/{document}', [PaperController::class, 'show'])->name('papers.show');

    // Messages between an employer and a worker.
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->name('messages.store');
    Route::post('/messages/{conversation}/share-number', [MessageController::class, 'shareNumber'])->name('messages.share');

    Route::get('/report/{user}', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/report/{user}', [ReportController::class, 'store'])->name('reports.store');

    // Workers: the job board.
    Route::middleware('role:worker')->group(function () {
        Route::get('/jobs', [JobBoardController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{jobPost}', [JobBoardController::class, 'show'])->name('jobs.show');
        Route::post('/jobs/{jobPost}/apply', [JobBoardController::class, 'apply'])->name('jobs.apply');
    });

    // Employers: find workers and post jobs.
    Route::middleware('role:employer')->prefix('hire')->group(function () {
        Route::get('/workers', [WorkerDirectoryController::class, 'index'])->name('workers.index');
        Route::get('/workers/{worker}', [WorkerDirectoryController::class, 'show'])->name('workers.show');
        Route::post('/workers/{worker}/contact', [WorkerDirectoryController::class, 'contact'])->name('workers.contact');

        Route::get('/jobs', [JobPostController::class, 'index'])->name('posts.index');
        Route::get('/jobs/new', [JobPostController::class, 'create'])->name('posts.create');
        Route::post('/jobs', [JobPostController::class, 'store'])->name('posts.store');
        Route::get('/jobs/{jobPost}', [JobPostController::class, 'show'])->name('posts.show');
        Route::post('/jobs/{jobPost}/close', [JobPostController::class, 'close'])->name('posts.close');
        Route::post('/applications/{application}', [JobPostController::class, 'stage'])->name('applications.stage');
    });

    // Obrero staff.
    Route::middleware('role:staff')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [QueueController::class, 'index'])->name('queue');
        Route::get('/review/{user}', [QueueController::class, 'show'])->name('review');
        Route::post('/documents/{document}', [QueueController::class, 'reviewDocument'])->name('documents.review');
        Route::post('/review/{user}/approve', [QueueController::class, 'approve'])->name('approve');
        Route::post('/review/{user}/reject', [QueueController::class, 'reject'])->name('reject');
        Route::get('/log', [QueueController::class, 'log'])->name('log');
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports');
        Route::post('/reports/{report}', [ReportsController::class, 'update'])->name('reports.update');
        Route::post('/users/{user}/status', [ReportsController::class, 'status'])->name('users.status');
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
        Route::post('/accounts/{user}/pin', [AccountController::class, 'resetPin'])->name('accounts.pin');
    });
});
