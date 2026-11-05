<?php

return [
    'fixtures' => (bool) env('CLINICFLOWS_FIXTURES', false),
    'emulator' => (bool) env('CLINICFLOWS_EMULATOR', false),
    'android_cdp_port' => (int) env('CLINICFLOWS_ANDROID_CDP_PORT', 9223),
    'seed_credentials' => [
        'patient_phone' => '01099248764',
        'patient_password' => 'mosaber305',
        'doctor_phone' => '01234567890',
        'doctor_password' => '123456789',
    ],
];
