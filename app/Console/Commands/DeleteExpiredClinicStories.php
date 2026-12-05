<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Clinic\StoryService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class DeleteExpiredClinicStories extends Command
{
    protected $signature = 'clinic-stories:delete-expired';

    protected $description = 'Delete expired clinic stories (>24h) from R2/local storage and database';

    public function handle(StoryService $storyService, TenantManager $tenantManager): int
    {
        $deleted = 0;
        $failed = 0;
        $total = 0;

        $report = $tenantManager->forEachDatabaseWithReport(function () use ($storyService, &$deleted, &$failed, &$total): void {
            if (! Schema::hasTable('stories')) {
                return;
            }

            $res = $storyService->deleteExpiredStories();
            $deleted += $res['deleted'];
            $failed += $res['failed'];
            $total += $res['total'];
        });

        foreach ($report['failed'] as $database => $error) {
            $failed++;
            $this->warn("Database {$database}: {$error}");
        }

        $this->info("تمت المعالجة بنجاح: تم حذف {$deleted} ستوري منتهية من إجمالي {$total} ستوري.");

        if ($failed > 0) {
            $this->warn("تحذير: فشل حذف ملفات التخزين لـ {$failed} ستوري، وستتم إعادة المحاولة في التشغيل القادم.");
        }

        return Command::SUCCESS;
    }
}
