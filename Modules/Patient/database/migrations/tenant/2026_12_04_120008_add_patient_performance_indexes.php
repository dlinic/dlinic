<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return [
            'patients' => [
                'perf_patients_phone' => ['phone'],
                'perf_patients_clinic_id' => ['clinic_id', 'id'],
            ],
            'qa_questions' => ['perf_qa_published_status_created' => ['is_published', 'status', 'created_at']],
            'account_deletion_requests' => ['perf_deletion_status_created' => ['status', 'created_at', 'id']],
        ];
    }
};
