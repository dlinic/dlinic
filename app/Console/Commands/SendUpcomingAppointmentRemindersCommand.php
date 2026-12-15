<?php

namespace App\Console\Commands;

use App\Services\Booking\AppointmentService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;

class SendUpcomingAppointmentRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:send-attendance-reminders {--clinic= : Specific Clinic ID to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'إرسال إشعارات تذكيرية ذكية للمرضى قبل موعد الكشف بـ 24 ساعة وساعتين لتقليل نسبة التغيب (No-show)';

    /**
     * Execute the console command. Runs once per clinic database, so clinics with a
     * database of their own get their reminders too.
     */
    public function handle(AppointmentService $appointmentService, TenantManager $tenantManager): int
    {
        $clinicId = $this->option('clinic') ? (int) $this->option('clinic') : null;

        $this->info('بدء فحص الحجوزات المؤكدة لإرسال تذكيرات الحضور الذكية...');

        $totals = ['reminders_24h_sent' => 0, 'reminders_2h_sent' => 0, 'total_sent' => 0];
        $add = function (array $result) use (&$totals): void {
            foreach ($totals as $key => $value) {
                $totals[$key] = $value + (int) ($result[$key] ?? 0);
            }
        };

        if ($clinicId) {
            $add($tenantManager->runForClinicIdShared($clinicId, fn () => $appointmentService->sendUpcomingAppointmentReminders($clinicId)));
        } else {
            $report = $tenantManager->forEachDatabaseWithReport(fn () => $appointmentService->sendUpcomingAppointmentReminders(null));
            foreach ($report['results'] as $result) {
                if (is_array($result)) {
                    $add($result);
                }
            }
            foreach ($report['failed'] as $database => $error) {
                $this->error("Reminders failed for {$database}: {$error}");
            }
        }

        $this->info("تم إرسال {$totals['reminders_24h_sent']} تذكير (24 ساعة) و {$totals['reminders_2h_sent']} تذكير (ساعتين) بنجاح. الإجمالي: {$totals['total_sent']}.");

        // A clinic database that failed makes the run fail, so the scheduler and failure alerts see it.
        return empty($report['failed'] ?? []) ? Command::SUCCESS : Command::FAILURE;
    }
}
