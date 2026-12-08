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
    'callswitch' => [
        'webhook_token' => env('CALLSWITCH_WEBHOOK_TOKEN'),
    ],

    'google' => [
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY', env('GOOGLE_MAP_KEY')),
    ],

    'google_maps' => [
        'key' => env('GOOGLE_MAPS_API_KEY', env('GOOGLE_MAP_KEY')),
    ],

    'mysms' => [
        // Keep the current key as a fallback so existing live deployments continue
        // working; MY_SMS_API_KEY should be set in the environment going forward.
        'api_key' => env('MY_SMS_API_KEY', 'fes0Jtm5dUww0YyvQHnDsg'),
        'auth_token' => env('MY_SMS_AUTH_TOKEN'),
    ],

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

    'whatsapp' => [
        'base_url' => env('WHATSAPP_GATEWAY_URL', 'https://sachalabdullah.shop'),
        'api_key'  => env('WHATSAPP_API_KEY', ''),
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'key'    => env('STRIPE_KEY'),
    ],

    'shift4' => [
        'secret_key'     => env('SHIFT4_SECRET_KEY'),
        'public_key'     => env('SHIFT4_PUBLIC_KEY'),
        'api_url'        => env('SHIFT4_API_URL', 'https://api.shift4.com'),
        'js_url'         => env('SHIFT4_JS_URL', 'https://js.dev.shift4.com/shift4.js'),
        'currency'       => env('SHIFT4_CURRENCY', 'GBP'),
        'webhook_secret' => env('SHIFT4_WEBHOOK_SECRET'),
    ],

    'admin' => [
        'url' => env('ADMIN_URL', env('APP_URL', 'https://crowncarz.com/admin')),
    ],

];
