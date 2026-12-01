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

    'dynadot' => [
        'api_key' => env('DYNADOT_API_KEY'),
        'api_secret' => env('DYNADOT_API_SECRET'),

        // Temporary legacy API search configuration.
        'search_batch_size' => (int) env('DYNADOT_SEARCH_BATCH_SIZE', 100),
    ],

    'domain_pricing' => [
        'currency' => env('DOMAIN_PRICING_CURRENCY', 'USD'),
        'markup_percent' => (float) env('DOMAIN_PRICING_MARKUP_PERCENT', 20),
    ],

    'safepay' => [
        'environment' => env('SAFEPAY_ENV', 'sandbox'),

        'base_url' => env(
            'SAFEPAY_BASE_URL',
            'https://sandbox.api.getsafepay.com'
        ),

        'api_key' => env('SAFEPAY_API_KEY'),
        'secret_key' => env('SAFEPAY_SECRET_KEY'),
        'webhook_secret' => env('SAFEPAY_WEBHOOK_SECRET'),

        'currency' => env('SAFEPAY_CURRENCY', 'PKR'),
        'timeout' => (int) env('SAFEPAY_TIMEOUT', 30),
    ],
];
