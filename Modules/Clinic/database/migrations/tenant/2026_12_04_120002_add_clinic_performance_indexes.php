<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return [
            'clinic_staff' => [
                'perf_staff_type_kyc_id' => ['staff_type', 'kyc_status', 'id'],
                'perf_staff_phone' => ['phone'],
            ],
            'activity_logs' => [
                'perf_activity_created' => ['created_at'],
                'perf_activity_clinic_id' => ['clinic_id', 'id'],
                'perf_activity_clinic_action' => ['clinic_id', 'action', 'created_at'],
            ],
            'clinic_apps' => [
                'perf_clinic_apps_status_id' => ['status', 'id'],
                'perf_clinic_apps_ping' => ['last_telemetry_ping_at'],
                'perf_clinic_apps_crashes' => ['crash_reports_count'],
            ],
            'clinic_features' => [
                'perf_clinic_features_enabled_feature' => ['is_enabled', 'feature_id'],
                'perf_clinic_features_enabled_updated' => ['is_enabled', 'updated_at', 'id'],
                'perf_clinic_features_updated' => ['updated_at', 'id'],
            ],
        ];
    }
};
