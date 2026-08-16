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

];