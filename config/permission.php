<?php

return [
    'models' => [
        'permission' => App\Models\AdminPermission::class,
        'role' => App\Models\AdminRole::class,
    ],
    'table_names' => [
        'roles' => 'admin_roles',
        'permissions' => 'admin_permissions',
        'model_has_permissions' => 'admin_model_has_permissions',
        'model_has_roles' => 'admin_model_has_roles',
        'role_has_permissions' => 'admin_role_has_permissions',
    ],
    'column_names' => [
        'role_pivot_key' => null,
        'permission_pivot_key' => null,
        'model_morph_key' => 'model_id',
        'team_foreign_key' => 'team_id',
    ],
    // Panel Gate integration enforces active users, root-only operations and role grants only.
    'register_permission_check_method' => false,
    'register_octane_reset_listener' => false,
    'events_enabled' => false,
    'teams' => false,
    'use_passport_client_credentials' => false,
    'display_permission_in_exception' => false,
    'display_role_in_exception' => false,
    'enable_wildcard_permission' => false,
    'cache' => [
        'expiration_time' => DateInterval::createFromDateString('24 hours'),
        'key' => 'clinic.super_admin.spatie.permissions',
        'store' => 'default',
    ],
];
