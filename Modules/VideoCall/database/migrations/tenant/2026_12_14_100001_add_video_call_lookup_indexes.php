<?php

use App\Support\PerformanceIndexMigration;

// Audit report (database section): indexes for queries that scanned the whole table.
return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['video_calls' => [
            'perf_video_calls_room_id' => ['room_id'],
            'perf_video_calls_clinic_date_time' => ['clinic_id', 'call_date', 'start_time'],
            'perf_video_calls_clinic_patient_date' => ['clinic_id', 'patient_id', 'call_date'],
        ]];
    }
};
