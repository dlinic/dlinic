<?php

declare(strict_types=1);

namespace Modules\Clinic\Jobs;

use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Services\PushNotificationService;

/**
 * Dispatches FCM push alerts to patients affected by a branch deactivation
 * asynchronously outside the HTTP request lifecycle.
 */
class SendBranchDeactivationPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    public int $timeout = 60;

    /**
     * @param  array<int, array{patient_id: int, title: string, message: string, action_url: string, appointment_id: int}>  $notifications
     */
    public function __construct(
        public readonly int $clinicId,
        public readonly array $notifications,
    ) {
        $this->onQueue(\App\Support\Queues::NOTIFICATIONS);
    }

    public function handle(TenantManager $tenantManager): void
    {
        if ($this->notifications === [] || ! class_exists(PushNotificationService::class)) {
            return;
        }

        $tenantManager->runForClinicId($this->clinicId, function (): void {
            $pushService = app(PushNotificationService::class);
            $patientIds = array_values(array_unique(array_filter(array_map(
                static fn (array $item): int => (int) ($item['patient_id'] ?? 0),
                $this->notifications
            ))));

            if ($patientIds === []) {
                return;
            }

            $patientsById = \Modules\Patient\Models\Patient::withoutGlobalScopes()
                ->whereIn('id', $patientIds)
                ->get(['id', 'clinic_id'])
                ->keyBy('id');

            foreach ($this->notifications as $item) {
                $patient = $patientsById->get((int) ($item['patient_id'] ?? 0));
                if (! $patient) {
                    continue;
                }

                try {
                    $pushService->sendToUser(
                        $patient,
                        (string) $item['title'],
                        (string) $item['message'],
                        [
                            'action_url'     => (string) $item['action_url'],
                            'appointment_id' => (int) $item['appointment_id'],
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::warning('[BranchDeactivationNotify] Push failed: ' . $e->getMessage(), [
                        'clinic_id'      => $this->clinicId,
                        'patient_id'     => $item['patient_id'] ?? null,
                        'appointment_id' => $item['appointment_id'] ?? null,
                    ]);
                }
            }
        });
    }
}
