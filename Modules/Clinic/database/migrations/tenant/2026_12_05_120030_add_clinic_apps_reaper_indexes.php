<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return [
            'clinic_apps' => [
                'perf_clinic_apps_status_updated' => ['status', 'updated_at'],
            ],
        ];
    }
};
