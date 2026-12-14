<?php

use App\Support\PerformanceIndexMigration;

// Audit report (database section): indexes for queries that scanned the whole table.
return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['appointments' => [
            'perf_appointments_clinic_pay_deadline' => ['clinic_id', 'payment_status', 'status', 'payment_deadline_at'],
            'perf_appointments_status_date_rem24' => ['status', 'appointment_date', 'attendance_reminder_24h_sent_at'],
            'perf_appointments_clinic_patient_date' => ['clinic_id', 'patient_id', 'appointment_date', 'start_time'],
            'perf_appointments_clinic_branch_queue' => ['clinic_id', 'branch_id', 'appointment_date', 'queue_status', 'queue_number'],
        ]];
    }
};
