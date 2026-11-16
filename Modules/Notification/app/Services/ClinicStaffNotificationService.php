<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use App\Notifications\Staff\NewPatientJoinedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ClinicStaffNotificationService
{
    /**
     * Dispatch notification to doctor and secretary/staff when a new patient joins the clinic.
     *
     * @param Patient $patient
     * @param string $source 'registration' | 'qr_scan'
     */
    public function notifyNewPatientJoined(Patient $patient, string $source = 'registration'): void
    {
        if (! $patient->clinic_id) {
            return;
        }

        try {
            $clinicId = (int) $patient->clinic_id;

            // Fetch active staff for this clinic (doctor + staff with patient permissions)
            $staffMembers = ClinicStaff::where('clinic_id', $clinicId)
                ->where('is_active', true)
                ->get()
                ->filter(function (ClinicStaff $staff) {
                    return $staff->staff_type === 'doctor'
                        || $staff->hasPermission('view_patients')
                        || $staff->hasPermission('manage_patients');
                });

            if ($staffMembers->isEmpty()) {
                return;
            }

            // Dispatch database notification to all matching staff
            Notification::send($staffMembers, new NewPatientJoinedNotification($patient, $source));

            // Optional push notification if FCM service is configured
            $this->sendPushIfAvailable($staffMembers, $patient, $source);

            Log::info("Dispatched new patient joined notification for patient #{$patient->id} to {$staffMembers->count()} staff in clinic #{$clinicId}");
        } catch (\Throwable $e) {
            // Keep user registration flow uninterrupted
            Log::warning("Failed to dispatch new patient notification for patient #{$patient->id}: " . $e->getMessage());
        }
    }

    /**
     * Attempt sending FCM push notification if service and device tokens exist.
     *
     * @param iterable<ClinicStaff> $staffMembers
     */
    protected function sendPushIfAvailable(iterable $staffMembers, Patient $patient, string $source): void
    {
        try {
            if (! class_exists(\Modules\Notification\Services\PushNotificationService::class)) {
                return;
            }

            $pushService = app(\Modules\Notification\Services\PushNotificationService::class);
            $title = 'انضمام مريض جديد للعيادة';
            $body = $source === 'qr_scan'
                ? "قام المريض {$patient->name} بمسح كود العيادة والانضمام لسجل المرضى."
                : "تم تسجيل مريض جديد بالعيادة: {$patient->name}.";

            foreach ($staffMembers as $staff) {
                if (method_exists($staff, 'deviceTokens') && $staff->deviceTokens()->exists()) {
                    $tokens = $staff->deviceTokens()->pluck('token')->filter()->all();
                    if (! empty($tokens)) {
                        $pushService->sendToTokens($tokens, $title, $body, [
                            'type' => 'new_patient_joined',
                            'patient_id' => (string) $patient->id,
                            'clinic_id' => (string) $patient->clinic_id,
                            'action_url' => route('mobile.doctor-admin.patients', ['search' => $patient->phone]),
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Silently log push failures
            Log::debug("Push notification skipped for new patient: " . $e->getMessage());
        }
    }
}
