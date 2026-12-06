<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Simulate Build Factory
    |--------------------------------------------------------------------------
    |
    | لما تكون true: ClinicAppService::triggerBuild() بيكتب
    | ملفات Placeholder نصية بس (aab/ipa/json)، من غير أي استدعاء حقيقي لـ
    | Gradle أو Xcode أو Fastlane. مناسب لمرحلة تطوير وتجربة الـ APIs.
    |
    | لما تكون false (الافتراضي): بيتم استدعاء ClinicAppService::runRealBuild() فعليًا،
    | واللي بتشغّل أوامر Fastlane حقيقية وتنتظر نتيجتها الفعلية.
    |
    | ⚠️ لا تُفعّل false إلا بعد التأكد من توفر:
    |   - Android SDK + Gradle مثبّتين على السيرفر (لبناء أندرويد).
    |   - عامل البناء نفسه يعمل على macOS مع Xcode (لبناء iOS).
    |   - ملف Fastfile مُجهّز مسبقًا بداخل مشروع NativePHP بـ Lanes باسم
    |     "android build" و "ios build".
    |
    */
    'simulate_build' => env('CLINIC_APPS_SIMULATE_BUILD', false),
    'ios_build_enabled' => (bool) env('CLINIC_APPS_IOS_BUILD_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Public Website / App-only Mobile UI
    |--------------------------------------------------------------------------
    |
    | The /mobile screens are the WebView UI used by the installed NativePHP
    | app. They must not be reachable from a normal browser. Set
    | PUBLIC_SITE_URL to redirect web visitors at / to a marketing site, or
    | leave it empty to show the built-in "app only" page. MOBILE_PREVIEW_TOKEN
    | allows a temporary link such as /mobile/preferences?preview_token=...
    | for testing on a production server.
    |
    */
    'public_site_url' => env('PUBLIC_SITE_URL'),
    'mobile_preview_token' => env('MOBILE_PREVIEW_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Real Build Queue & Isolation Settings
    |--------------------------------------------------------------------------
    */
    'build_queue' => env('CLINIC_APPS_BUILD_QUEUE', 'builds'),
    'build_queue_connection' => env(
        'CLINIC_APPS_BUILD_QUEUE_CONNECTION',
        match (env('QUEUE_CONNECTION', 'database')) { 'database' => 'database_builds', 'redis' => 'redis_builds', default => null }
    ),
    'platform_build_timeout' => (int) env('CLINIC_APPS_PLATFORM_BUILD_TIMEOUT', 3600),
    'build_queue_stale_after' => (int) env('CLINIC_APPS_BUILD_QUEUE_STALE_AFTER', 86400),
    'artifact_retention_days' => (int) env('CLINIC_APPS_ARTIFACT_RETENTION_DAYS', 90),
    // Explicitly opt in only signing-specific variables required by the Fastlane project.
    'build_signing_env' => array_filter(array_map('trim', explode(',', (string) env('CLINIC_APPS_BUILD_SIGNING_ENV', '')))),
    // Optional isolated PHP/Node directories, prepended only for build subprocesses.
    'build_tool_paths' => array_values(array_filter(array_map('trim', explode(PATH_SEPARATOR, (string) env('CLINIC_APPS_BUILD_TOOL_PATHS', ''))))),
    'build_project_path' => env('CLINIC_APPS_BUILD_PROJECT_PATH'),
    'allow_parallel_builds' => (bool) env('CLINIC_APPS_ALLOW_PARALLEL_BUILDS', false),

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
