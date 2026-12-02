<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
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

        $multiDatabase = (bool) config('tenancy.multi_database', true)
            && config('database.default') !== 'sqlite'
            && ! app()->runningUnitTests();

        if (! $multiDatabase) {
            if (Schema::hasTable('clinic_videos')) {
                $res = $videoService->deleteExpiredVideos();
                $deleted += $res['deleted'];
                $failed += $res['failed'];
                $total += $res['total'];
            }
        } else {
            try {
                foreach (Clinic::query()->get() as $clinic) {
                    try {
                        $tenantManager->switchDatabase($clinic->getDatabaseName());
                        $tenantManager->setTenant($clinic);

                        if (! Schema::connection('tenant')->hasTable('clinic_videos')) {
                            continue;
                        }

                        $res = $videoService->deleteExpiredVideos();
                        $deleted += $res['deleted'];
                        $failed += $res['failed'];
                        $total += $res['total'];
                    } catch (\Throwable $e) {
                        $failed++;
                        $this->warn("Clinic {$clinic->id}: ".$e->getMessage());
                    }
                }
            } finally {
                $tenantManager->enableCentralBypass();
            }
        }

        $this->info("تمت المعالجة بنجاح: تم حذف {$deleted} فيديو منتهٍ من إجمالي {$total} فيديو.");

        if ($failed > 0) {
            $this->warn("تحذير: فشل حذف ملفات التخزين لـ {$failed} فيديو، وستتم إعادة المحاولة في التشغيل القادم.");
        }

        return Command::SUCCESS;
    }
}
