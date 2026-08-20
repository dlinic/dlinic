<?php

namespace App\Console\Commands;

use App\Services\Admin\ClinicService;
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
    public function handle(ClinicService $clinicService): int
    {
        $this->info('جاري فحص عقود العيادات التي تقترب من الانتهاء...');

        $expiring = $clinicService->checkExpiringContracts();
        $count = count($expiring);

        $this->info("تم فحص العقود بنجاح: تم العثور على {$count} عيادة تقترب عقودها من الانتهاء.");

        return Command::SUCCESS;
    }
}
