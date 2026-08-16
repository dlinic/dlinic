<?php

namespace App\Console\Commands;

use App\Services\Admin\BillingService;
use Illuminate\Console\Command;

class CheckExpiringSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:check-expiring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'إجراء فحص يومي لاشتراكات العيادات المنتهية أو القريبة من الانتهاء وإرسال تنبيهات للأدمن';

    /**
     * Execute the console command.
     */
    public function handle(BillingService $billingService): int
    {
        $this->info('جاري فحص اشتراكات العيادات المنتهية والتي تقترب من الانتهاء...');

        $expiring = $billingService->checkExpiringSubscriptions();
        $count = count($expiring);

        $this->info("تم فحص العيادات بنجاح: تم العثور على {$count} عيادة بحاجة إلى تسجيل فاتورة جديدة.");

        return Command::SUCCESS;
    }
}
