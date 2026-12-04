<?php

use App\Support\PerformanceIndexMigration;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

return new class extends PerformanceIndexMigration
{
    protected function schema(): Builder
    {
        return Schema::connection(config('tenancy.central_connection', 'central'));
    }

    protected function indexes(): array
    {
        return [
            'clinics' => [
                'perf_clinics_status_ends' => ['status', 'ends_at'],
                'perf_clinics_created' => ['created_at'],
                'perf_clinics_status_name' => ['status', 'name'],
                'perf_clinics_status_app_id' => ['status', 'app_type', 'id'],
                'perf_clinics_ends' => ['ends_at'],
                'perf_clinics_name' => ['name'],
                'perf_clinics_starts_ends' => ['starts_at', 'ends_at'],
            ],
            'packages' => ['perf_packages_active_name' => ['is_active', 'name']],
            'app_versions' => ['perf_app_versions_lookup' => ['is_active', 'platform', 'app_type']],
            'clinic_app_crash_logs' => [
                'perf_crash_logs_created' => ['created_at'],
                'perf_crash_logs_app_created' => ['clinic_app_id', 'created_at'],
                'perf_crash_logs_status' => ['status'],
            ],
            'platform_broadcasts' => ['perf_broadcasts_target_platform' => ['target_audience', 'platform', 'created_at']],
            'admin_sessions' => ['perf_admin_sessions_active' => ['user_id', 'revoked_at', 'last_activity']],
            'users' => ['perf_users_admin_suspended' => ['is_super_admin', 'is_suspended', 'id']],
            'blocked_phones' => ['perf_blocked_phones_created' => ['created_at']],
            'activity_logs' => [
                'perf_central_activity_created' => ['created_at'],
                'perf_central_activity_clinic_id' => ['clinic_id', 'id'],
                'perf_central_activity_action' => ['clinic_id', 'action', 'created_at'],
            ],
        ];
    }
};
