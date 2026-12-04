<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['appointments' => [
            'perf_appointments_clinic_date_time' => ['clinic_id', 'appointment_date', 'start_time'],
        ]];
    }
};
