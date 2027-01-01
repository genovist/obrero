<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Auth\AgreementController;
use App\Http\Controllers\Auth\FaceController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RecoveryController;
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

// Sign up and log in: username and password. A mobile number is optional.
Route::middleware('guest')->group(function () {
    Route::get('/signup', [SignupController::class, 'create'])->name('signup');
    Route::post('/signup', [SignupController::class, 'start'])->middleware('throttle:otp')->name('signup.send');
    Route::get('/signup/code', [SignupController::class, 'showCode'])->name('signup.code');
    Route::post('/signup/code', [SignupController::class, 'verifyCode'])->middleware('throttle:login')->name('signup.verify');
    Route::post('/signup/resend', [SignupController::class, 'resend'])->middleware('throttle:otp')->name('signup.resend');
    Route::get('/signup/password', [SignupController::class, 'showPassword'])->name('signup.password');
    Route::post('/signup/password', [SignupController::class, 'store'])->name('signup.store');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    Route::get('/login/code', [LoginController::class, 'showCode'])->name('login.code');
    Route::post('/login/code', [LoginController::class, 'verifyCode'])->middleware('throttle:login')->name('login.verify');

    // Face login: the phone checks the face and signs a challenge (passkeys).
    Route::post('/login/face/options', [FaceController::class, 'loginOptions'])->middleware('throttle:face')->name('face.login.options');
    Route::post('/login/face', [FaceController::class, 'login'])->middleware('throttle:face')->name('face.login');

    Route::get('/recover', [RecoveryController::class, 'show'])->name('recover');
    Route::post('/recover', [RecoveryController::class, 'recover'])->middleware('throttle:login')->name('recover.attempt');
});

// LGU staff: the emailed link that activates an account or sets a new password.
Route::get('/invitation/{token}', [InvitationController::class, 'show'])->middleware('throttle:60,1')->name('invitation.show');
Route::post('/invitation/{token}', [InvitationController::class, 'accept'])->middleware('throttle:20,1')->name('invitation.accept');

// Pick a new password after staff gave a temporary one; see a recovery code once.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password', [PasswordController::class, 'update'])->middleware('throttle:login')->name('password.update');
    Route::get('/agreements', [AgreementController::class, 'show'])->name('agreements.show');
    Route::post('/agreements', [AgreementController::class, 'store'])->name('agreements.store');
    Route::get('/recovery-code', [PasswordController::class, 'showRecoveryCode'])->name('recovery.show');
    Route::post('/recovery-code', [PasswordController::class, 'newRecoveryCode'])->middleware('throttle:login')->name('recovery.new');
});

Route::middleware(['auth', 'password.fresh', 'agreements'])->group(function () {
    // Set up face login on this phone, or remove a phone.
    Route::get('/face', [FaceController::class, 'edit'])->name('face.edit');
    Route::post('/face/options', [FaceController::class, 'setupOptions'])->middleware('throttle:face')->name('face.options');
    Route::post('/face', [FaceController::class, 'store'])->middleware('throttle:face')->name('face.store');
    Route::get('/face/skip', [FaceController::class, 'skip'])->name('face.skip');
    Route::delete('/face/{device}', [FaceController::class, 'destroy'])->whereNumber('device')->name('face.destroy');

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
        Route::post('/jobs/{jobPost}/apply', [JobBoardController::class, 'apply'])->middleware('verified.profile')->name('jobs.apply');
    });

    // Employers: find workers and post jobs.
    Route::middleware('role:employer')->prefix('hire')->group(function () {
        // Only once their barangay, city or Obreros approved the account.
        Route::middleware('verified.profile')->group(function () {
            Route::get('/workers', [WorkerDirectoryController::class, 'index'])->name('workers.index');
            Route::get('/workers/{worker}', [WorkerDirectoryController::class, 'show'])->name('workers.show');
            Route::post('/workers/{worker}/contact', [WorkerDirectoryController::class, 'contact'])->name('workers.contact');
            Route::get('/jobs/new', [JobPostController::class, 'create'])->name('posts.create');
            Route::post('/jobs', [JobPostController::class, 'store'])->name('posts.store');
        });

        Route::get('/jobs', [JobPostController::class, 'index'])->name('posts.index');
        Route::get('/jobs/{jobPost}', [JobPostController::class, 'show'])->name('posts.show');
        Route::post('/jobs/{jobPost}/close', [JobPostController::class, 'close'])->name('posts.close');
        Route::post('/applications/{application}', [JobPostController::class, 'stage'])->name('applications.stage');
    });

    // Obreros staff, and city and barangay staff for their own area (User::scopeReviewableBy).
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

        // Cities and their own staff. TeamController checks who may invite whom.
        Route::middleware('role:staff,super_admin')->group(function () {
            Route::get('/cities', [CityController::class, 'index'])->name('cities');
            Route::post('/cities', [CityController::class, 'store'])->name('cities.store');
        });
        Route::get('/team', [TeamController::class, 'mine'])->name('team.mine');
        Route::get('/cities/{city}/team', [TeamController::class, 'index'])->name('team');
        Route::post('/cities/{city}/team', [TeamController::class, 'invite'])->middleware('throttle:60,60')->name('team.invite');
        Route::post('/invitations/{invitation}/resend', [TeamController::class, 'resend'])->middleware('throttle:60,60')->name('invitations.resend');
        Route::post('/invitations/{invitation}/cancel', [TeamController::class, 'cancel'])->name('invitations.cancel');
        Route::post('/team/{user}/password', [TeamController::class, 'password'])->middleware('throttle:60,60')->name('team.password');
        Route::post('/team/{user}/status', [TeamController::class, 'status'])->name('team.status');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
        Route::post('/accounts/{user}/password', [AccountController::class, 'resetPassword'])->name('accounts.password');
    });
});
