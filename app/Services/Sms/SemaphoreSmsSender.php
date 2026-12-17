<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Semaphore (semaphore.co), a Philippine SMS gateway. */
class SemaphoreSmsSender implements SmsSender
{
    public function __construct(private string $apiKey, private ?string $senderName) {}

    public function send(string $phone, string $message): ?string
    {
        $response = Http::asForm()->timeout(15)->post('https://api.semaphore.co/api/v4/messages', array_filter([
            'apikey' => $this->apiKey,
            'number' => $phone,
            'message' => $message,
            'sendername' => $this->senderName,
        ]));

        if (! $response->successful()) {
            throw new RuntimeException('Semaphore refused the SMS: HTTP '.$response->status());
        }

        return (string) ($response->json('0.message_id') ?? '');
    }
}
