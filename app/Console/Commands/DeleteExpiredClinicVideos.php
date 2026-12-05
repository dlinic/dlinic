<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Clinic\ClinicVideoService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class DeleteExpiredClinicVideos extends Command
{
    protected $signature = 'clinic-videos:delete-expired';

    protected $description = 'Delete expired clinic videos from R2/local storage and database';

    public function handle(ClinicVideoService $videoService, TenantManager $tenantManager): int
    {
        $deleted = 0;
        $failed = 0;
        $total = 0;

        $report = $tenantManager->forEachDatabaseWithReport(function () use ($videoService, &$deleted, &$failed, &$total): void {
            if (! Schema::hasTable('clinic_videos')) {
                return;
            }

            $res = $videoService->deleteExpiredVideos();
            $deleted += $res['deleted'];
            $failed += $res['failed'];
            $total += $res['total'];
        });

        foreach ($report['failed'] as $database => $error) {
            $failed++;
            $this->warn("Database {$database}: {$error}");
        }

        $this->info("تمت المعالجة بنجاح: تم حذف {$deleted} فيديو منتهٍ من إجمالي {$total} فيديو.");

        if ($failed > 0) {
            $this->warn("تحذير: فشل حذف ملفات التخزين لـ {$failed} فيديو، وستتم إعادة المحاولة في التشغيل القادم.");
        }

        return Command::SUCCESS;
    }
}
