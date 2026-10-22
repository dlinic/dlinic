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

    /*
    |--------------------------------------------------------------------------
    | FCM — Firebase Cloud Messaging (HTTP v1 & Legacy Fallback)
    |--------------------------------------------------------------------------
    | Supports HTTP v1 API with Service Account JSON, as required by Google
    | since June 2024.
    */
    'fcm' => [
        'project_id'       => env('FIREBASE_PROJECT_ID'),
        'credentials_file' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
        'credentials_json' => env('FIREBASE_CREDENTIALS_JSON'),
        'client_email'     => env('FIREBASE_CLIENT_EMAIL'),
        'private_key'      => env('FIREBASE_PRIVATE_KEY'),
        // Legacy fallback
        'server_key'       => env('FCM_SERVER_KEY'),
        'sender_id'        => env('FCM_SENDER_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paymob Payment Gateway
    |--------------------------------------------------------------------------
    | Centralized Paymob gateway credentials used across appointment bookings
    | and platform subscriptions.
    */
    'paymob' => [
        'base_url'               => env('PAYMOB_BASE_URL', 'https://accept.paymob.com/api'),
        'api_key'                => env('PAYMOB_API_KEY'),
        'integration_id'         => env('PAYMOB_INTEGRATION_ID'),
        'integration_id_card'    => env('PAYMOB_INTEGRATION_ID_CARD', env('PAYMOB_INTEGRATION_ID')),
        'integration_id_wallet'  => env('PAYMOB_INTEGRATION_ID_WALLET'),
        'integration_id_kiosk'   => env('PAYMOB_INTEGRATION_ID_KIOSK'),
        'integration_id_valu'    => env('PAYMOB_INTEGRATION_ID_VALU'),
        'iframe_id'              => env('PAYMOB_IFRAME_ID'),
        'hmac_secret'            => env('PAYMOB_HMAC_SECRET'),

        // Platform level (for SaaS subscriptions & clinic renewals)
        'platform_api_key'               => env('PAYMOB_PLATFORM_API_KEY', env('PAYMOB_API_KEY')),
        'platform_integration_id'        => env('PAYMOB_PLATFORM_INTEGRATION_ID', env('PAYMOB_INTEGRATION_ID')),
        'platform_wallet_integration_id' => env('PAYMOB_PLATFORM_WALLET_INTEGRATION_ID', env('PAYMOB_INTEGRATION_ID_WALLET')),
        'platform_iframe_id'             => env('PAYMOB_PLATFORM_IFRAME_ID', env('PAYMOB_IFRAME_ID')),
        'platform_hmac_secret'           => env('PAYMOB_PLATFORM_HMAC_SECRET', env('PAYMOB_HMAC_SECRET')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Moyasar Payment Gateway (Saudi Arabia & Gulf: Mada, Apple Pay, STC Pay)
    |--------------------------------------------------------------------------
    */
    'moyasar' => [
        'base_url'        => env('MOYASAR_BASE_URL', 'https://api.moyasar.com/v1'),
        'api_key'         => env('MOYASAR_SECRET_KEY'),
        'publishable_key' => env('MOYASAR_PUBLISHABLE_KEY'),
        'currency'        => env('MOYASAR_CURRENCY', 'SAR'),
    ],

    'webrtc' => [
        'stun_urls' => array_values(array_filter(array_map('trim', explode(',', env('WEBRTC_STUN_URLS', 'stun:stun.l.google.com:19302'))))),
        'turn_urls' => array_values(array_filter(array_map('trim', explode(',', env('WEBRTC_TURN_URLS', ''))))),
        'turn_secret' => env('WEBRTC_TURN_SECRET'),
        'turn_ttl' => (int) env('WEBRTC_TURN_TTL', 3600),
        'turn_username' => env('WEBRTC_TURN_USERNAME'),
        'turn_credential' => env('WEBRTC_TURN_CREDENTIAL'),
    ],
];

