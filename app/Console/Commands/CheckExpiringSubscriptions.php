<?php

namespace App\Console\Commands;

use Modules\Payment\Jobs\CheckExpiringSubscriptionsJob;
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
    public function handle(): int
    {
        $this->info('جاري فحص اشتراكات العيادات المنتهية والتي تقترب من الانتهاء...');

        CheckExpiringSubscriptionsJob::dispatch();

        $this->info('تم جدولة فحص اشتراكات العيادات بنجاح.');

        return Command::SUCCESS;
    }
}
