<?php

use App\Support\PerformanceIndexMigration;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

// Audit report (database section): the crash log list sorted by date without an index.
return new class extends PerformanceIndexMigration
{
    protected function schema(): Builder
    {
        return Schema::connection(config('tenancy.central_connection', 'central'));
    }

    protected function indexes(): array
    {
        return ['clinic_app_crash_logs' => [
            'perf_crash_logs_clinic_status_created' => ['clinic_id', 'status', 'created_at'],
        ]];
    }
};
