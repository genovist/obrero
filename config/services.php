<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // LGU staff are only invited at these email domains (and their subdomains, like victoriascity.gov.ph).
    'staff_email_domains' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('STAFF_EMAIL_DOMAINS', 'gov.ph')))))),

    'sms' => [
        // log (development: SMS go to the log file) | semaphore (production)
        'driver' => env('SMS_DRIVER', 'log'),
        'semaphore_key' => env('SEMAPHORE_API_KEY'),
        'sender_name' => env('SMS_SENDER_NAME'),
        // Ask for an SMS code at sign-up and at staff login. Off while there is no
        // paid SMS provider: numbers are then saved as "not confirmed" and staff
        // check them by phone before approving.
        'codes' => (bool) env('SMS_CODES', true),
    ],

];
