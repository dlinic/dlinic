<?php

namespace App\Console\Commands;

use Modules\Clinic\Jobs\CheckExpiringContractsJob;
use Illuminate\Console\Command;

class CheckExpiringContracts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'contracts:check-expiring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'إجراء فحص يومي لعقود العيادات المنتهية أو القريبة من الانتهاء وإرسال تنبيهات للأدمن';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('جاري فحص عقود العيادات التي تقترب من الانتهاء...');

        CheckExpiringContractsJob::dispatch();

        $this->info('تم جدولة فحص عقود العيادات بنجاح.');

        return Command::SUCCESS;
    }
}
