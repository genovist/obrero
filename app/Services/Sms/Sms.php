<?php

namespace App\Services\Sms;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Every SMS Obreros sends goes through here, so each one is logged and the
 * monthly cost is visible. Keep SMS to essentials: codes, verification,
 * new messages and job updates.
 */
class Sms
{
    public function __construct(private SmsSender $sender) {}

    /** People without a mobile number get nothing by SMS; they see everything in the app. */
    public function send(?string $phone, string $kind, string $message): bool
    {
        if ($phone === null || $phone === '') {
            return false;
        }

        try {
            $ref = $this->sender->send($phone, $message);
            SmsLog::create(['phone' => $phone, 'kind' => $kind, 'body' => $message,
                'status' => $ref === null ? 'logged' : 'sent', 'provider_ref' => $ref]);

            return true;
        } catch (Throwable $e) {
            Log::warning('SMS failed', ['phone' => $phone, 'kind' => $kind, 'error' => $e->getMessage()]);
            SmsLog::create(['phone' => $phone, 'kind' => $kind, 'body' => $message, 'status' => 'failed']);

            return false;
        }
    }
}
