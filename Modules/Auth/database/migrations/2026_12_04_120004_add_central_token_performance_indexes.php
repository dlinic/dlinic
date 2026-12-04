<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['personal_access_tokens' => [
            'perf_central_tokens_last_used' => ['last_used_at'],
            'perf_central_tokens_type_used' => ['tokenable_type', 'last_used_at'],
            'perf_central_tokens_name_used' => ['name', 'last_used_at'],
        ]];
    }
};
