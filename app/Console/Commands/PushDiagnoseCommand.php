<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Services\PushNotificationService;

/**
 * Shows why phone notifications may not arrive for a clinic: whether Firebase is set
 * up on the server and which accounts have a registered phone. Prints no keys or tokens.
 */
class PushDiagnoseCommand extends Command
{
    protected $signature = 'push:diagnose {clinic : Clinic id} {--patient= : Patient id to check} {--send-to-staff= : Staff id to send one test alert to}';

    protected $description = 'Check Firebase setup and registered phones for a clinic (no secrets printed)';

    public function handle(TenantManager $tenantManager, PushNotificationService $push): int
    {
        $clinic = Clinic::find((int) $this->argument('clinic'));
        if (! $clinic) {
            $this->error('Clinic not found.');

            return self::FAILURE;
        }
        $tenantManager->setTenant($clinic);

        $credentials = null;
        $accessToken = null;
        try {
            $credentials = $push->getCredentials();
            $accessToken = $push->getAccessToken();
        } catch (\Throwable $e) {
            $this->warn('Firebase error: '.get_class($e));
        }
        $this->line('Firebase key file loaded: '.($credentials ? 'yes' : 'NO'));
        $this->line('Firebase project id: '.(! empty($credentials['project_id'] ?? config('services.fcm.project_id')) ? 'yes' : 'NO'));
        $this->line('Google access token: '.($accessToken ? 'yes' : 'NO'));

        $staffTypes = [\App\Models\ClinicStaff::class, ClinicStaff::class];
        $rows = ClinicStaff::where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->with('role.permissions')
            ->get()
            ->map(fn (ClinicStaff $s) => [
                $s->id,
                $s->name,
                $s->staff_type,
                $s->hasPermission('manage_appointments') ? 'yes' : 'no',
                DeviceToken::whereIn('tokenable_type', $staffTypes)->where('tokenable_id', $s->id)->count(),
            ]);
        $this->table(['Staff id', 'Name', 'Type', 'Gets booking alerts', 'Phones registered'], $rows->all());

        if ($patientId = $this->option('patient')) {
            $this->line('Patient '.$patientId.' phones registered: '.count($push->getPatientTokens((int) $patientId)));
        }

        // Send one real test alert and show what Google answered.
        if ($staffId = $this->option('send-to-staff')) {
            $tokens = $push->getStaffTokens((int) $staffId);
            if ($tokens === []) {
                $this->warn('This staff member has no registered phone.');

                return self::SUCCESS;
            }

            $report = $push->sendWithReport($tokens, 'تجربة إشعار', 'لو ظهر الإشعار ده يبقى الإشعارات شغالة.', ['type' => 'test']);
            $this->line('Phones: '.count($tokens)
                .' | accepted by Google: '.count($report['succeeded_tokens'] ?? [])
                .' | rejected: '.count($report['failed_tokens'] ?? [])
                .' | unclear: '.count($report['unknown_tokens'] ?? []));
            if (! empty($report['failed_tokens'])) {
                $this->line('The rejection reason is in storage/logs/laravel.log ("FCM v1 send failed").');
            }
        }

        return self::SUCCESS;
    }
}
