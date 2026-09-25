<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Booking\AppointmentService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;

class CancelExpiredPaymentAppointmentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:cancel-expired-payments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'إلغاء المواعيد التي انتهت مهلة سدادها الإلكتروني دون دفع وتحرير الخانات والمواعيد';

    /**
     * Execute the console command.
     */
    public function handle(TenantManager $tenantManager, AppointmentService $appointmentService): int
    {
        $this->info('بدء فحص وإلغاء المواعيد المنتهية مهلة سدادها...');

        $clinics = Clinic::all();
        $totalCancelled = 0;

        foreach ($clinics as $clinic) {
            $dbName = $clinic->getDatabaseName();
            if ($dbName && config('database.default') !== 'sqlite') {
                $tenantManager->switchDatabase($dbName);
            }
            $tenantManager->setTenant($clinic);

            $cancelledCount = $appointmentService->cancelExpiredPaymentAppointments($clinic->id);
            $totalCancelled += $cancelledCount;
        }

        $this->info("تم إلغاء وتحرير [{$totalCancelled}] موعداً بنجاح عبر كافة العيادات.");

        return Command::SUCCESS;
    }
}
