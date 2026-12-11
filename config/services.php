<?php

declare(strict_types=1);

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
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel'              => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | BiPay — debt query of the institution (SAT Ica)
    |--------------------------------------------------------------------------
    |
    | Server to server only, with the HTTP client of the framework. The values
    | come from the environment and are NEVER written in this file: without
    | BIPAY_USERNAME, BIPAY_PASSWORD and BIPAY_BASE_URL the public consultation
    | answers with the in-person alternative instead of guessing.
    |
    */
    'bipay' => [
        'base_url' => env('BIPAY_BASE_URL'),
        'username' => env('BIPAY_USERNAME'),
        'password' => env('BIPAY_PASSWORD'),
        // Party the institution queries with; BiPay documents 0008.
        'party_id' => env('BIPAY_PARTY_ID', '0008'),
        // Seconds a request may wait for the service.
        'timeout' => env('BIPAY_TIMEOUT', 15),
    ],

];
