<?php

namespace App\Providers;

use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SemaphoreSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, function () {
            return config('services.sms.driver') === 'semaphore'
                ? new SemaphoreSmsSender(config('services.sms.semaphore_key'), config('services.sms.sender_name'))
                : new LogSmsSender;
        });
    }

    public function boot(): void
    {
        // SMS costs money: at most 3 codes per number per 10 minutes, 10 per IP per hour.
        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('otp:'.preg_replace('/\D/', '', (string) $request->input('phone', $request->session()->get('signup.phone')))),
            Limit::perHour(10)->by('otp-ip:'.$request->ip()),
        ]);

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinutes(15, 5)->by('login:'.preg_replace('/\D/', '', (string) $request->input('phone'))),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);
    }
}
