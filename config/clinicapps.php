<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Simulate Build Factory
    |--------------------------------------------------------------------------
    |
    | لما تكون true (الافتراضي حاليًا): ClinicAppService::triggerBuild() بيكتب
    | ملفات Placeholder نصية بس (aab/ipa/json)، من غير أي استدعاء حقيقي لـ
    | Gradle أو Xcode أو Fastlane. مناسب لمرحلة تطوير وتجربة الـ APIs.
    |
    | لما تكون false: بيتم استدعاء ClinicAppService::runRealBuild() فعليًا،
    | واللي بتشغّل أوامر Fastlane حقيقية وتنتظر نتيجتها الفعلية.
    |
    | ⚠️ لا تُفعّل false إلا بعد التأكد من توفر:
    |   - Android SDK + Gradle مثبّتين على السيرفر (لبناء أندرويد).
    |   - بيئة macOS فعلية أو خدمة CI/CD سحابية تدعم macOS (لبناء iOS).
    |   - ملف Fastfile مُجهّز مسبقًا بداخل مشروع NativePHP بـ Lanes باسم
    |     "android build" و "ios build".
    |
    */
    'simulate_build' => env('CLINIC_APPS_SIMULATE_BUILD', true),

    /*
    |--------------------------------------------------------------------------
    | Multi-Language (i18n) Support Feature Flag
    |--------------------------------------------------------------------------
    |
    | When false (default):
    | - Force locale=ar and dir=rtl across Blade views, Mobile routes, and APIs.
    | - Ignore Accept-Language header and non-Arabic locale query parameters.
    | - Hide and disable the language switcher UI.
    |
    | When true:
    | - Allow ar/en locale switching, RTL/LTR layout transitions.
    | - Honor Accept-Language header in APIs.
    | - Expose multi_language_enabled flag in clinic-app/config payload.
    |
    */
    'multi_language_enabled' => env('CLINIC_MULTI_LANGUAGE_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Mobile App Flavor / Target Mode
    |--------------------------------------------------------------------------
    | 'aggregator'  : Unified Dlinic app with multiple doctors, clinic switcher,
    |                 and fixed official Dlinic branding (#0875D1/#00A6B5).
    | 'white_label' : Dedicated standalone clinic app for a single doctor/clinic
    |                 with customizable branding.
    |
    */
    'app_mode' => env('MOBILE_APP_MODE', 'aggregator'),

];