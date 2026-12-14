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
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'credentials_file' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
        'credentials_json' => env('FIREBASE_CREDENTIALS_JSON'),
        'client_email' => env('FIREBASE_CLIENT_EMAIL'),
        'private_key' => env('FIREBASE_PRIVATE_KEY'),
        // Legacy fallback
        'server_key' => env('FCM_SERVER_KEY'),
        'sender_id' => env('FCM_SENDER_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paymob Payment Gateway
    |--------------------------------------------------------------------------
    | Paymob doctor accounts are stored per doctor in the encrypted database.
    | This config keeps only the provider endpoint; merchant credentials are
    | never read from the application environment.
    */
    // Signing key for the booking ticket QR (PEM or base64 PEM). Empty: a key is made once in storage/app/private.
    'booking_qr' => [
        'private_key' => env('BOOKING_QR_PRIVATE_KEY'),
    ],

    'paymob' => [
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com/api'),
    ],

    'webrtc' => [
        'stun_urls' => array_values(array_filter(array_map('trim', explode(',', env('WEBRTC_STUN_URLS', 'stun:stun.l.google.com:19302'))))),
        'turn_urls' => array_values(array_filter(array_map('trim', explode(',', env('WEBRTC_TURN_URLS', ''))))),
        'turn_secret' => env('WEBRTC_TURN_SECRET'),
        'turn_ttl' => (int) env('WEBRTC_TURN_TTL', 3600),
        'turn_username' => env('WEBRTC_TURN_USERNAME'),
        'turn_credential' => env('WEBRTC_TURN_CREDENTIAL'),
        // Cloudflare Realtime TURN: a key id and its API token; each call gets short-lived credentials.
        'cloudflare_turn_key_id' => env('CLOUDFLARE_TURN_KEY_ID'),
        'cloudflare_turn_api_token' => env('CLOUDFLARE_TURN_API_TOKEN'),
        'cloudflare_turn_ttl' => (int) env('CLOUDFLARE_TURN_TTL', 14400),
        // Usage screen in the admin panel: the account id and a token with "Account Analytics: Read".
        'cloudflare_account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
        'cloudflare_analytics_token' => env('CLOUDFLARE_ANALYTICS_API_TOKEN'),
        'turn_free_gb' => (float) env('CLOUDFLARE_TURN_FREE_GB', 1000),
        'turn_price_per_gb' => (float) env('CLOUDFLARE_TURN_PRICE_PER_GB', 0.05),
    ],

    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'from_number' => env('TWILIO_FROM_NUMBER'),
    ],

    'ultramsg' => [
        'instance_id' => env('ULTRAMSG_INSTANCE_ID'),
        'token' => env('ULTRAMSG_TOKEN'),
    ],

    // Booking message to a patient booked at reception who has no app account (details + app link).
    // Off until a messaging provider is connected; channel is sms or whatsapp.
    'booking_message' => [
        'enabled' => (bool) env('BOOKING_MESSAGE_ENABLED', false),
        'channel' => env('BOOKING_MESSAGE_CHANNEL', 'sms'),
        'app_link' => env('BOOKING_MESSAGE_APP_LINK', env('APP_URL')),
    ],

    'r2' => [
        'account_id' => env('R2_ACCOUNT_ID'),
        'access_key_id' => env('R2_ACCESS_KEY_ID'),
        'secret_access_key' => env('R2_SECRET_ACCESS_KEY'),
        'public_bucket' => env('R2_PUBLIC_BUCKET'),
        'private_bucket' => env('R2_PRIVATE_BUCKET'),
        'public_url' => env('R2_PUBLIC_URL'),
        'endpoint' => env('R2_ENDPOINT'),
    ],
];
