<?php

namespace App\Console\Commands;

use App\Services\Booking\AppointmentService;
use Illuminate\Console\Command;

class SendPaymentDeadlineRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:send-payment-reminders {--clinic= : Specific Clinic ID to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'إرسال إشعارات تذكيرية للمرضى قبل انتهاء مهلة سداد الحجز بساعتين';

    /**
     * Execute the console command.
     */
    public function handle(AppointmentService $appointmentService): int
    {
        $clinicId = $this->option('clinic') ? (int) $this->option('clinic') : null;

        $this->info('بدء فحص الحجوزات المعلقة لإرسال تذكيرات مهلة السداد...');

        // Once per clinic database, so clinics with a database of their own are reminded too.
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        if ($clinicId) {
            $remindedCount = (int) $tenantManager->runForClinicIdShared($clinicId, fn () => $appointmentService->sendPaymentDeadlineReminders($clinicId));
        } else {
            $report = $tenantManager->forEachDatabaseWithReport(fn () => $appointmentService->sendPaymentDeadlineReminders(null));
            $remindedCount = (int) array_sum(array_map('intval', $report['results']));
            foreach ($report['failed'] as $database => $error) {
                $this->error("Payment reminders failed for {$database}: {$error}");
            }
        }

        $this->info("تم إرسال {$remindedCount} إشعار تذكيري لمهلة السداد بنجاح.");

        // A clinic database that failed makes the run fail, so the scheduler and failure alerts see it.
        return empty($report['failed'] ?? []) ? Command::SUCCESS : Command::FAILURE;
    }
}
