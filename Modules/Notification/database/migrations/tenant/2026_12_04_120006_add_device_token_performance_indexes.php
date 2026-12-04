<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['device_tokens' => [
            'perf_device_tokens_type_platform' => ['tokenable_type', 'platform'],
            'perf_device_tokens_type_created' => ['tokenable_type', 'created_at'],
        ]];
    }
};
