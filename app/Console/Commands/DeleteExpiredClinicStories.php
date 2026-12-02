<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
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

        $multiDatabase = (bool) config('tenancy.multi_database', true)
            && config('database.default') !== 'sqlite'
            && ! app()->runningUnitTests();

        if (! $multiDatabase) {
            if (Schema::hasTable('stories')) {
                $res = $storyService->deleteExpiredStories();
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

                        if (! Schema::connection('tenant')->hasTable('stories')) {
                            continue;
                        }

                        $res = $storyService->deleteExpiredStories();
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

        $this->info("تمت المعالجة بنجاح: تم حذف {$deleted} ستوري منتهية من إجمالي {$total} ستوري.");

        if ($failed > 0) {
            $this->warn("تحذير: فشل حذف ملفات التخزين لـ {$failed} ستوري، وستتم إعادة المحاولة في التشغيل القادم.");
        }

        return Command::SUCCESS;
    }
}
