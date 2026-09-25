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

        $remindedCount = $appointmentService->sendPaymentDeadlineReminders($clinicId);

        $this->info("تم إرسال {$remindedCount} إشعار تذكيري لمهلة السداد بنجاح.");

        return Command::SUCCESS;
    }
}
