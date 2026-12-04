<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return [
            'clinic_billing' => [
                'perf_billing_status_created' => ['payment_status', 'created_at'],
                'perf_billing_clinic_type_ends' => ['clinic_id', 'invoice_type', 'ends_at'],
                'perf_billing_clinic_type_id' => ['clinic_id', 'invoice_type', 'id'],
                'perf_billing_starts' => ['starts_at'],
                'perf_billing_created_id' => ['created_at', 'id'],
            ],
            'payments' => [
                'perf_payments_status_created' => ['status', 'created_at', 'id'],
                'perf_payments_patient_status' => ['patient_id', 'status'],
            ],
            'clinic_payment_gateways' => ['perf_gateways_name_active' => ['gateway_name', 'is_active']],
        ];
    }
};
