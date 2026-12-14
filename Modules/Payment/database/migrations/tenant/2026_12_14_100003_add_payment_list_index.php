<?php

use App\Support\PerformanceIndexMigration;

// Audit report (database section): indexes for queries that scanned the whole table.
return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['payments' => [
            'perf_payments_clinic_status_created' => ['clinic_id', 'status', 'created_at'],
        ]];
    }
};
