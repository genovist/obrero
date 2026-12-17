<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** For local development and tests: writes the SMS to the log instead of sending it. */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): ?string
    {
        Log::info("SMS to {$phone}: {$message}");

        return null;
    }
}
