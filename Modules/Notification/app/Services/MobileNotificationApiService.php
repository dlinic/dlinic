<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Patient\Models\Patient;

class MobileNotificationApiService
{
    public function __construct(protected PushNotificationService $pushService) {}

    public function registerDeviceToken(object $user, string $token, string $platform): void
    {
        $this->pushService->registerDeviceToken($user, $token, $platform);
    }

    public function removeDeviceToken(object $user, string $token): void
    {
        $this->pushService->removeDeviceToken($user, $token);
    }

    public function broadcastOverview(int $clinicId): array
    {
        $clinic = Clinic::find($clinicId);
        abort_unless($clinic, 404, __('العيادة المطلوبة غير موجودة.'));

        $patientsCount = Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->count();
        $secretaryCount = ClinicStaff::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->where('staff_type', '<>', 'doctor')
            ->count();

        $recent = MobilePatientNotification::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('type', 'clinic_broadcast')
            ->latest()
            ->limit(10)
            ->get(['id', 'title', 'message', 'created_at']);

        return [
            'success' => true,
            'clinic' => ['id' => $clinic->id, 'name' => $clinic->name, 'slug' => $clinic->slug],
            'audiences' => [
                'patients' => ['key' => 'patients', 'count' => $patientsCount],
                'secretary' => ['key' => 'secretary', 'count' => $secretaryCount],
            ],
            'recent_broadcasts' => $recent,
        ];
    }

    public function broadcast(int $clinicId, array $data): int
    {
        $audience = $data['target_audience'] ?? 'patients';
        $title = $data['title'];
        $message = $data['description'];

        $patients = in_array($audience, ['patients', 'all'], true)
            ? Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->get()
            : collect();
        $staff = in_array($audience, ['secretary', 'all'], true)
            ? ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('is_active', true)->where('staff_type', '<>', 'doctor')->get()
            : collect();

        foreach ($patients as $patient) {
            MobilePatientNotification::create([
                'clinic_id' => $clinicId,
                'patient_id' => $patient->id,
                'type' => 'clinic_broadcast',
                'title' => $title,
                'message' => $message,
                'action_url' => '/mobile/notifications',
                'action_label' => 'عرض الإشعار',
                'action_label_en' => 'View notification',
                'icon' => 'campaign',
                'color' => 'primary',
            ]);
        }

        $patientTypes = [Patient::class, \App\Models\Patient::class];
        $staffTypes = [ClinicStaff::class, \App\Models\ClinicStaff::class];

        $tokens = DeviceToken::query()
            ->where(function ($query) use ($patients, $staff, $patientTypes, $staffTypes): void {
                if ($patients->isNotEmpty()) {
                    $query->orWhere(fn ($sub) => $sub->whereIn('tokenable_type', $patientTypes)->whereIn('tokenable_id', $patients->modelKeys()));
                }
                if ($staff->isNotEmpty()) {
                    $query->orWhere(fn ($sub) => $sub->whereIn('tokenable_type', $staffTypes)->whereIn('tokenable_id', $staff->modelKeys()));
                }
            })
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($tokens !== []) {
            $this->pushService->send($tokens, $title, $message, [
                'type' => 'clinic_broadcast',
                'clinic_id' => (string) $clinicId,
                'target_audience' => $audience,
            ]);
        }

        return count($patients) + count($staff);
    }
}
