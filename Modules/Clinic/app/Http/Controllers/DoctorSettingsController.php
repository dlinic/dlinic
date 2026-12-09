<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Mobile\DoctorAdminHubService;
use Modules\Clinic\Http\Resources\ClinicApiPayloadResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorSettingsController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    /**
     * Get doctor profile summary & settings for mobile app / API clients.
     *
     * GET /api/v1/doctor/settings
     * GET /api/v1/doctor-admin/settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     */
    public function getSettings(Request $request): JsonResponse
    {
        $clinicId = $request->header('X-Clinic-ID') ?? $request->query('clinic_id');
        if ($clinicId && class_exists(Clinic::class)) {
            $clinicExists = Clinic::where('id', $clinicId)->exists();
            if (!$clinicExists) {
                return $this->respond($request, [
                    'success' => false,
                    'message' => __('العيادة المطلوبة غير موجودة.'),
                ], 404);
            }
        }

        $data = $this->adminHubService->getSettingsData();

        $vacationMessage = $this->resolveLocalizedText($data['vacation_message_en'] ?? null, $data['vacation_message'] ?? '');
        $autoReplyText = $this->resolveLocalizedText($data['auto_reply_text_en'] ?? null, $data['auto_reply_text'] ?? '');

        return $this->respond($request, [
            'success' => true,
            'message' => __('تم استرجاع بيانات وإعدادات الطبيب والعيادة بنجاح.'),
            'data' => [
                'doctor_name'      => $data['doctor_name'] ?? '',
                'specialty'        => $data['specialty'] ?? '',
                'branches_count'   => (int) ($data['branches_count'] ?? 0),
                'experience_years' => (int) ($data['experience_years'] ?? 0),
                'doctor_title'     => $data['doctor_title'] ?? '',
                'doctor_avatar'    => $data['doctor_avatar'] ?? '',
                'clinic_id'        => $data['clinic_id'] ?? null,
                'clinic_name'      => $data['clinic_name'] ?? '',
                'settings'         => [
                    'live_status'               => $data['live_status'] ?? 'available',
                    'instant_booking'           => (bool) ($data['instant_booking'] ?? true),
                    'emergency_sos'             => (bool) ($data['emergency_sos'] ?? true),
                    'vacation_mode'             => (bool) ($data['vacation_mode'] ?? false),
                    'vacation_message'          => $vacationMessage,
                    'vacation_message_en'       => $data['vacation_message_en'] ?? null,
                    'bilingual_content_enabled' => (bool) ($data['bilingual_content_enabled'] ?? false),
                    'multi_language_enabled'    => (bool) ($data['multi_language_enabled'] ?? false),
                    'slot_duration'             => (int) ($data['slot_duration'] ?? 20),
                    'max_queue_capacity'        => (int) ($data['max_queue_capacity'] ?? 16),
                    'auto_confirm_booking'      => (bool) ($data['auto_confirm_booking'] ?? true),
                    'parent_reminder_hours'     => (int) ($data['parent_reminder_hours'] ?? 2),
                    'video_calls_enabled'       => (bool) ($data['video_calls_enabled'] ?? true),
                    'chat_consultation_enabled' => (bool) ($data['chat_consultation_enabled'] ?? true),
                    'auto_reply_enabled'        => (bool) ($data['auto_reply_enabled'] ?? true),
                    'auto_reply_text'           => $autoReplyText,
                    'auto_reply_text_en'        => $data['auto_reply_text_en'] ?? null,
                    'sound_alerts'              => (bool) ($data['sound_alerts'] ?? true),
                    'new_booking_notification'  => (bool) ($data['new_booking_notification'] ?? true),
                    'payment_notification'      => (bool) ($data['payment_notification'] ?? true),
                    'daily_summary_whatsapp'    => (bool) ($data['daily_summary_whatsapp'] ?? true),
                    'biometrics_enabled'        => (bool) ($data['biometrics_enabled'] ?? true),
                    'app_lock_timeout'          => (string) ($data['app_lock_timeout'] ?? '5'),
                ],
            ],
        ]);
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new ClinicApiPayloadResource($payload))->resolve($request), $status);
    }

    /**
     * Resolve a bilingual text field for the active API locale.
     */
    private function resolveLocalizedText(?string $english, ?string $arabic): string
    {
        $locale = strtolower(str_replace('_', '-', (string) app()->getLocale()));

        if (str_starts_with($locale, 'en')) {
            $candidate = is_string($english) ? trim($english) : '';

            if ($candidate !== '') {
                return $candidate;
            }
        }

        return (string) ($arabic ?? '');
    }
}
