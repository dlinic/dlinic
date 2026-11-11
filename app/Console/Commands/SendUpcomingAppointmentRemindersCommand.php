<?php

namespace App\Console\Commands;

use App\Services\Booking\AppointmentService;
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
     * Execute the console command.
     */
    public function handle(AppointmentService $appointmentService): int
    {
        $clinicId = $this->option('clinic') ? (int) $this->option('clinic') : null;

        $this->info('بدء فحص الحجوزات المؤكدة لإرسال تذكيرات الحضور الذكية...');

        $result = $appointmentService->sendUpcomingAppointmentReminders($clinicId);

        $this->info("تم إرسال {$result['reminders_24h_sent']} تذكير (24 ساعة) و {$result['reminders_2h_sent']} تذكير (ساعتين) بنجاح. الإجمالي: {$result['total_sent']}.");

        return Command::SUCCESS;
    }
}
