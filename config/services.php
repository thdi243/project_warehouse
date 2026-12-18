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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'url' => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        'driver_group' => env('FONNTE_DRIVER_GROUP', '120363412725093520@g.us'),
        'proxy' => env('FONNTE_PROXY', null),
        'timeout' => (int)env('FONNTE_TIMEOUT', 25),
        'connect_timeout' => (int)env('FONNTE_CONNECT_TIMEOUT', 10),
    ],

    'production' => [
        'url' => env('PRODUCTION_URL', 'http://10.11.10.130:8095'),
    ],

    'engineering' => [
        'url'     => env('ENGINEERING_API_URL', 'http://127.0.0.1:8000'),
        'api_key' => env('ENGINEERING_MTC_API_KEY', ''),
        'timeout' => (int) env('ENGINEERING_API_TIMEOUT', 15),
    ],

];
