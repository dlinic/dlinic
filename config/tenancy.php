<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tenancy Mode
    |--------------------------------------------------------------------------
    |
    | Determines how the application resolves the current tenant (clinic).
    |
    | 'hub'       – The shared Dlinic platform. The tenant is resolved
    |               dynamically per-request from the authenticated user,
    |               X-Clinic-ID header, Sanctum token abilities, or QR code.
    |
    | 'dedicated' – A standalone white-label app for a single clinic.
    |               The tenant is locked to `dedicated_clinic_slug` and
    |               no workspace-switching UI or QR scanning is needed.
    |
    */
    'mode' => env('TENANCY_MODE', 'hub'),

    /*
    |--------------------------------------------------------------------------
    | Dedicated Clinic Slug
    |--------------------------------------------------------------------------
    |
    | When tenancy mode is 'dedicated', this slug identifies the single
    | clinic this application instance serves. Ignored in 'hub' mode.
    |
    */
    'dedicated_clinic_slug' => env('DEDICATED_CLINIC_SLUG'),

    /*
    |--------------------------------------------------------------------------
    | Central Tenant Slug
    |--------------------------------------------------------------------------
    |
    | The slug of the central/default tenant created by CentralTenantSeeder.
    | In hub mode, this clinic acts as the platform-level workspace.
    |
    */
    'central_tenant_slug' => env('CENTRAL_TENANT_SLUG', 'dlinic'),

    /*
    |--------------------------------------------------------------------------
    | Clinic Web Portal Subdomain Settings
    |--------------------------------------------------------------------------
    */
    'web_portal_domain' => env('TENANCY_WEB_PORTAL_DOMAIN', 'localhost'),
    'web_portal_reserved_subdomains' => ['www', 'admin', 'api', 'app', 'mail', 'cdn', 'static'],

    /*
    |--------------------------------------------------------------------------
    | Database Isolation Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, each clinic has its own physical database on the server.
    | The TenantManager dynamically switches the 'tenant' connection.
    |
    */
    'multi_database' => env('TENANCY_MULTI_DATABASE', true),

    'central_connection' => env('TENANCY_CENTRAL_CONNECTION', 'central'),
    'tenant_connection' => env('TENANCY_TENANT_CONNECTION', 'tenant'),

    'tenant_database_prefix' => env('TENANT_DB_PREFIX', 'dlinic_clinic_'),

    /*
    | Default tenant database name for central platform / shared clinics:
    */
    'default_tenant_database' => env('DEFAULT_TENANT_DATABASE', 'dlinic_app'),

    /*
    |--------------------------------------------------------------------------
    | System-Level Tables (No Tenant Scoping)
    |--------------------------------------------------------------------------
    |
    | These tables contain platform-wide shared data and must NOT be filtered
    | by clinic_id. Their corresponding Models should NOT use BelongsToTenant.
    |
    */
    'system_tables' => [
        'users',
        'specialties',
        'features',
        'permissions',
        'packages',
        'package_feature',
        'patient_global_profiles',
        'patient_otps',
    ],

];
