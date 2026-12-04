<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['notifications' => [
            'perf_notifications_owner_unread' => ['notifiable_type', 'notifiable_id', 'read_at', 'created_at'],
        ]];
    }
};
