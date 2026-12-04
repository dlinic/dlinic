<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['video_calls' => ['perf_video_calls_created_clinic' => ['created_at', 'clinic_id', 'status']]];
    }
};
