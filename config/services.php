<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'verification' => [
        'kavehNegarUrl' => env('KAVEHNEGAR_API_URL'),
        'kavehNegarToken' => env('KAVEHNEGAR_API_KEY'),
        'max_otp_retry_count' => env('MAX_OTP_RETRY_COUNT', 3),
        'max_otp_attempts' => env('MAX_OPT_ATTEMPTS', 3),
        'block_seconds' => env('BLOCK_SECONDS', 120),
        "expire_at" => env('MAX_OTP_EXPIRE', 60),
        'code_expire_seconds' => env('MAX_OTP_CODE_EXPIRE', 180),
    ],

    'zohal' => [
        'base_url' => env('ZOHAL_BASE_URL', 'https://service.zohal.io/api/v0/services/'),
        'token' => env('ZOHAL_TOKEN'),
    ]

];
