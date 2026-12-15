<?php

return [
    'fixtures' => (bool) env('CLINICFLOWS_FIXTURES', false),
    'emulator' => (bool) env('CLINICFLOWS_EMULATOR', false),
    'android_cdp_port' => (int) env('CLINICFLOWS_ANDROID_CDP_PORT', 9223),
    // Test accounts for the local booking-flow checks: set them in .env, never in the code.
    'seed_credentials' => [
        'patient_phone' => env('CLINICFLOWS_PATIENT_PHONE'),
        'patient_password' => env('CLINICFLOWS_PATIENT_PASSWORD'),
        'doctor_phone' => env('CLINICFLOWS_DOCTOR_PHONE'),
        'doctor_password' => env('CLINICFLOWS_DOCTOR_PASSWORD'),
    ],
];
