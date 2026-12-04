<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return [
            'personal_access_tokens' => [
                'perf_tenant_tokens_last_used' => ['last_used_at'],
                'perf_tenant_tokens_type_used' => ['tokenable_type', 'last_used_at'],
                'perf_tenant_tokens_name_used' => ['name', 'last_used_at'],
            ],
            'patient_otps' => [
                'perf_otps_created_phone' => ['created_at', 'phone'],
                'perf_otps_used_created' => ['is_used', 'created_at'],
            ],
        ];
    }
};
