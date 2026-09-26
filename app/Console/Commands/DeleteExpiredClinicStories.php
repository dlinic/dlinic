<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Clinic\StoryService;
use Illuminate\Console\Command;

class DeleteExpiredClinicStories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic-stories:delete-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'حذف ستوريز العيادة المنتهية الصلاحية (مرور 24 ساعة) من التخزين وقاعدة البيانات تلقائياً';

    /**
     * Execute the console command.
     */
    public function handle(StoryService $storyService): int
    {
        $this->info('جاري فحص وحذف ستوريز العيادة التي تجاوزت 24 ساعة...');

        $result = $storyService->deleteExpiredStories();

        $this->info("تمت المعالجة بنجاح: تم حذف {$result['deleted']} ستوري منتهية من إجمالي {$result['total']} ستوري.");

        if ($result['failed'] > 0) {
            $this->warn("تحذير: فشل حذف ملفات التخزين لـ {$result['failed']} ستوري، وستتم إعادة المحاولة في التشغيل القادم.");
        }

        return Command::SUCCESS;
    }
}
