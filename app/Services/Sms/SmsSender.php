<?php

namespace App\Services\Sms;

interface SmsSender
{
    /** Returns the provider's reference, or null if it only logged. Throws on failure. */
    public function send(string $phone, string $message): ?string;
}
