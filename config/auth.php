<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'api' => [
            'driver' => 'jwt',
            'provider' => 'users',
        ],
        'staff' => [
            'driver' => 'sanctum',
            'provider' => 'staff',
        ],
        'clinic_web' => [
            'driver' => 'session',
            'provider' => 'staff',
        ],
        'patient' => [
            'driver' => 'sanctum',
            'provider' => 'patients',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],
        'staff' => [
            'driver' => 'eloquent',
            'model' => App\Models\ClinicStaff::class,
        ],
        'patients' => [
            'driver' => 'eloquent',
            'model' => App\Models\Patient::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => (int) env('AUTH_PASSWORD_THROTTLE', 60),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OTP Generation Lock Lease (Seconds)
    |--------------------------------------------------------------------------
    |
    | Atomic lock lease duration in seconds for OTP generation to ensure the lock
    | remains held across external SMS/WhatsApp gateway network round-trips.
    |
    */
    'otp_generation_lock_seconds' => (int) env('AUTH_OTP_GENERATION_LOCK_SECONDS', 30),

    'otp_ttl_minutes' => (int) env('AUTH_OTP_TTL_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Test-only fixed OTP
    |--------------------------------------------------------------------------
    |
    | When set, local/testing environments use this code instead of a random
    | one and skip the external SMS provider. It is ignored in production.
    |
    */
    'otp_test_code' => env('AUTH_OTP_TEST_CODE'),

    // Trial period only (no SMS company yet): also use the fixed code on the live server.
    // Anyone can then register any number: turn off before launch
    // (platform:check-production-config fails while it is on).
    'otp_test_code_on_live' => (bool) env('AUTH_OTP_TEST_CODE_ON_LIVE', false),

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

    'admin_require_two_factor' => (bool) env('ADMIN_REQUIRE_TWO_FACTOR', true),

];
