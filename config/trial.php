<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Free Trial Duration (Days)
    |--------------------------------------------------------------------------
    */
    'duration_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | First Trial Day to Start Sending Daily Reminders (Day 3 through Day 7)
    |--------------------------------------------------------------------------
    */
    'reminder_start_day' => 3,

    /*
    |--------------------------------------------------------------------------
    | Allowed Mutating Route Names During Trial Mode (POST/PUT/PATCH/DELETE)
    |--------------------------------------------------------------------------
    | Single source of truth for non-read requests permitted while a clinic is
    | on its 7-day free trial. Everything outside this list and `allowed_paths`
    | is blocked with 403 TRIAL_RESTRICTED (JSON) or a trial modal redirect.
    */
    'allowed_route_names' => [
        // 1. Auth, session, password change, locale & preferences
        'login',
        'logout',
        'mobile.login*',
        'mobile.logout*',
        'mobile.auth.session',
        'mobile.force-change-password*',
        'mobile.set-locale*',
        'mobile.locale*',
        'mobile.preferences*',

        // 2. Push device token registration
        'mobile.device-token*',

        // 3. Reading / marking notifications as read
        'mobile.doctor-admin.notifications.read',
        'mobile.doctor-admin.notifications.read-all',
        'mobile.notifications.read',
        'mobile.notifications.read-all',

        // 4. Security / telemetry / error reporting
        'csp.report',

        // 5. Subscription, Paymob checkout & Doctor KYC upload
        'mobile.doctor-admin.subscription*',

        // 6. Clinic preparation during trial (Item 7: branch, schedules, services & pricing, clinic/doctor profile)
        'mobile.doctor-admin.clinic-profile*',
        'mobile.doctor-admin.branding*',
        'mobile.doctor-admin.settings*',
        'mobile.doctor-admin.schedules*',
        'mobile.doctor-admin.services-pricing*',
        'mobile.doctor-admin.services.*',
        'mobile.doctor-admin.service-categories.*',
        'mobile.doctor-admin.doctor-certificates*',
        'mobile.doctor-admin.doctor-awards*',
        'api.v1.branches.store',
        'api.v1.doctor.branches.store',
        'api.v1.branches.schedules.update',
        'api.v1.doctor.branches.schedules.update',

        // 7. The same allowances on the clinic web dashboard ({slug} subdomain)
        'clinic.login.submit',
        'clinic.logout',
        'clinic.password.force*',
        'clinic.notifications.read',
        'clinic.notifications.read-all',
        'clinic.subscription*',
        'clinic.clinic-profile*',
        'clinic.branding*',
        'clinic.settings*',
        'clinic.schedules*',
        'clinic.services-pricing*',
        'clinic.services.*',
        'clinic.service-categories.*',
        'clinic.doctor-certificates*',
        'clinic.doctor-awards*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Mutating URL Path Patterns During Trial Mode
    |--------------------------------------------------------------------------
    */
    'allowed_paths' => [
        // Auth & session
        'login',
        'logout',
        'mobile/login*',
        'mobile/logout*',
        'mobile/auth/session',
        'mobile/force-change-password*',
        'mobile/set-locale*',
        'mobile/locale*',
        'mobile/preferences*',
        'api/v1/auth/*',
        'api/staff/login*',
        'api/staff/logout*',
        'api/patient/login*',
        'api/patient/logout*',

        // Device tokens (push registration)
        'mobile/device-token*',
        'api/v1/notifications/device-token*',
        'api/v1/device-tokens*',

        // Notifications read/read-all only (broadcast remains blocked!)
        'mobile/doctor-admin/notifications/*/read',
        'mobile/doctor-admin/notifications/read-all',
        'mobile/notifications/*/read',
        'mobile/notifications/read-all',
        'api/v1/notifications/*/read',
        'api/v1/notifications/read-all',

        // Telemetry, crash reports & CSP reports
        'csp-report',
        'api/v1/telemetry/*',
        'api/v1/clinic-app/telemetry*',
        'api/v1/clinic-app/crash-report*',

        // Subscription, platform Paymob checkout, KYC upload & webhooks
        'mobile/doctor-admin/subscription*',
        'api/v1/billing/*',
        '*webhook*',
        '*callback*',

        // Clinic preparation during trial (Item 7: branch, schedules, services/pricing, clinic & doctor profile)
        'mobile/doctor-admin/clinic-profile*',
        'mobile/doctor-admin/branding*',
        'mobile/doctor-admin/settings*',
        'mobile/doctor-admin/schedules*',
        'mobile/doctor-admin/services*',
        'mobile/doctor-admin/service-categories*',
        'mobile/doctor-admin/doctor-certificates*',
        'mobile/doctor-admin/doctor-awards*',
        'api/v1/branches',
        'api/v1/branches/*',
        'api/v1/doctor/branches',
        'api/v1/doctor/branches/*',
        'api/v1/doctor/branches-schedules*',
        'api/v1/clinic/appointment-settings*',
        'api/v1/clinic/settings*',
        'api/v1/doctor/settings*',
        'api/v1/services',
        'api/v1/services/*',
        'api/v1/doctor/services',
        'api/v1/doctor/services/*',
        'api/v1/service-categories',
        'api/v1/service-categories/*',
    ],
];
