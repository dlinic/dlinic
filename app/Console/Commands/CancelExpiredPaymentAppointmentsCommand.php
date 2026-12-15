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

        $totalCancelled = 0;
        $failedClinics = 0;

        // 100 clinics at a time (ids only), and one clinic's error never stops the others.
        Clinic::query()->select('id')->orderBy('id')->chunkById(100, function ($clinics) use ($tenantManager, $appointmentService, &$totalCancelled, &$failedClinics): void {
            foreach ($clinics as $clinic) {
                try {
                    $totalCancelled += (int) $tenantManager->runForRequiredClinic((int) $clinic->id,
                        fn () => $appointmentService->cancelExpiredPaymentAppointments($clinic->id)
                    );
                } catch (\Throwable $exception) {
                    $failedClinics++;
                    report($exception);
                    $this->error("تعذر فحص العيادة #{$clinic->id}: ".$exception->getMessage());
                }
            }
        });

        $this->info("تم إلغاء وتحرير [{$totalCancelled}] موعداً بنجاح عبر كافة العيادات.");

        // A failed clinic makes the run fail, so the scheduler and the failure alerts see it.
        return $failedClinics > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
