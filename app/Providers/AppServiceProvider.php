<?php

namespace App\Providers;

use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SemaphoreSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Face login uses our own routes (FaceController), which apply the account rules in Services\Login.
        Passkeys::ignoreRoutes();

        $this->app->singleton(SmsSender::class, function () {
            return config('services.sms.driver') === 'semaphore'
                ? new SemaphoreSmsSender(config('services.sms.semaphore_key'), config('services.sms.sender_name'))
                : new LogSmsSender;
        });
    }

    public function boot(): void
    {
        // SMS costs money: at most 3 codes per number per 10 minutes, 10 per IP per hour.
        // Sign-ups without a number only count against the IP, loosely, since a barangay desk shares one.
        RateLimiter::for('otp', function (Request $request) {
            $phone = preg_replace('/\D/', '', (string) $request->input('phone', $request->session()->get('signup.phone')));

            return $phone !== ''
                ? [Limit::perMinutes(10, 3)->by('otp:'.$phone), Limit::perHour(10)->by('otp-ip:'.$request->ip())]
                : [Limit::perHour(60)->by('signup-ip:'.$request->ip())];
        });

        // Face login: each try takes two requests.
        RateLimiter::for('face', fn (Request $request) => Limit::perMinute(30)->by('face:'.($request->user()?->id ?? $request->ip())));

        // The JSON API. Loose per IP, since many phones on one mobile network can share an address.
        RateLimiter::for('api', fn (Request $request) => $request->user()
            ? Limit::perMinute(120)->by('api:'.$request->user()->id)
            : Limit::perMinute(300)->by('api-ip:'.$request->ip()));

        // Wrong passwords: 5 tries per account per 15 minutes, 20 per IP per minute.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinutes(15, 5)->by('login:'.mb_strtolower(trim((string) $request->input('login') ?: ($request->user()?->id ?? ($request->hasSession() ? $request->session()->getId() : $request->ip()))))),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);
    }
}
