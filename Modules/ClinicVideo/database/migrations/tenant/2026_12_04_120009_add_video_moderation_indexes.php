<?php

use App\Support\PerformanceIndexMigration;

return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return [
            'clinic_videos' => ['perf_videos_moderation_created' => ['moderation_status', 'created_at', 'id']],
            'stories' => ['perf_stories_moderation_created' => ['moderation_status', 'created_at', 'id']],
        ];
    }
};
