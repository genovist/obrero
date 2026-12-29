<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Services\Sms\Sms;
use Illuminate\Support\Facades\Hash;

/** One-time SMS codes for sign-up and staff login. */
class OtpService
{
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;

    public function __construct(private Sms $sms) {}

    public function send(string $phone, string $purpose): void
    {
        OtpCode::where('phone', $phone)->where('purpose', $purpose)->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $this->sms->send($phone, 'otp', "OBREROS: {$code} ang imo code. Indi ini ipakita kay bisan sin-o. Valid for ".self::TTL_MINUTES.' minutes.');
    }

    public function verify(string $phone, string $purpose, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)->where('purpose', $purpose)
            ->whereNull('used_at')->where('expires_at', '>', now())->latest('id')->first();

        if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['used_at' => now()]);

        return true;
    }
}
