<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Clinic\ClinicVideoService;
use Illuminate\Console\Command;

class DeleteExpiredClinicVideos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic-videos:delete-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'حذف الفيديوهات التعريفية المنتهية الصلاحية من التخزين وقاعدة البيانات تلقائياً مع إعادة المحاولة إذا فشل حذف التخزين';

    /**
     * Execute the console command.
     */
    public function handle(ClinicVideoService $videoService): int
    {
        $this->info('جاري فحص وحذف فيديوهات العيادة منتهية الصلاحية...');

        $result = $videoService->deleteExpiredVideos();

        $this->info("تمت المعالجة بنجاح: تم حذف {$result['deleted']} فيديو منتهٍ من إجمالي {$result['total']} فيديو.");

        if ($result['failed'] > 0) {
            $this->warn("تحذير: فشل حذف ملفات التخزين لـ {$result['failed']} فيديو، وستتم إعادة المحاولة في التشغيل القادم.");
        }

        return Command::SUCCESS;
    }
}
