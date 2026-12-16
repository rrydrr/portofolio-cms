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

    'turnstile' => [
        'key' => env('TURNSTILE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
        'hostnames' => array_values(array_filter(array_map(
            static fn (string $hostname): string => strtolower(trim($hostname)),
            explode(',', (string) env('TURNSTILE_HOSTNAMES', '')),
        ))),
    ],

    'portfolio_api' => [
        'hmac_secret' => env('PORTFOLIO_API_HMAC_SECRET'),
        'signature_ttl_seconds' => (int) env('PORTFOLIO_API_HMAC_TTL', 300),
    ],

    'portfolio_webhook' => [
        'url' => env('PORTFOLIO_REVALIDATE_WEBHOOK_URL'),
        'secret' => env('PORTFOLIO_REVALIDATE_WEBHOOK_SECRET'),
        'timeout_seconds' => (int) env('PORTFOLIO_REVALIDATE_WEBHOOK_TIMEOUT', 3),
    ],

];
