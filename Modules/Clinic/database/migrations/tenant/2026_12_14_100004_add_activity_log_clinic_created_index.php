<?php

use App\Support\PerformanceIndexMigration;

// Audit report (database section): indexes for queries that scanned the whole table.
return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['activity_logs' => [
            'perf_activity_clinic_created' => ['clinic_id', 'created_at'],
        ]];
    }
};
