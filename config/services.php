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
        'token' => '',
    ],

    'resend' => [
        'key' => '',
    ],

    // Cloudflare Email Sending (send only). Usually set from Site Settings › Email Clients.
    'cloudflare_email' => [
        'account_id' => env('CLOUDFLARE_EMAIL_ACCOUNT_ID', ''),
        'token' => env('CLOUDFLARE_EMAIL_API_TOKEN', ''),
    ],

    'mailgun' => [
        'transport' => 'mailgun',
        'domain' => '',
        'secret' => '',
        'endpoint' => '',
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stripe' => [
        'public' => env('STRIPE_PUBLIC_KEY'),
        'secret' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'USD'),
    ],

    // Usually set from Site Settings > Payment Gateways, not the environment.
    'paystack' => [
        'public' => env('PAYSTACK_PUBLIC_KEY'),
        'secret' => env('PAYSTACK_SECRET_KEY'),
        'currency' => env('PAYSTACK_CURRENCY', 'NGN'),
        'base_url' => 'https://api.paystack.co',
    ],

];
