<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Http\Requests\UpdateAppointmentSettingRequest;
use Modules\Appointment\Services\AppointmentSettingsService;
use Modules\Appointment\Http\Resources\AppointmentSettingsPayloadResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentSettingController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(protected AppointmentSettingsService $settingsService) {}

    /**
     * استخراج clinic_id من المستخدم الحالي.
     */
    protected function resolveClinicId(Request $request): ?int
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        if ($user instanceof ClinicStaff) {
            return (int) $user->clinic_id;
        }

        return $this->resolveActingClinicId($request, $user);
    }

    /**
     * جلب إعدادات الحجز الحالية للعيادة.
     *
     * GET /api/v1/appointment-settings
     */
    public function show(Request $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);
        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('تعذر تحديد معرف العيادة.'),
            ], 403);
        }

        return $this->moduleApiResponse((new AppointmentSettingsPayloadResource($this->settingsService->getSettingsPayload($clinicId)))->resolve($request));
    }

    /**
     * تحديث إعدادات الحجز للعيادة (سويتش نظام المواعيد / السعة / نافذة الحجز المسبق / شرط الموافقة المسبقة / مهلة السداد / الاستشارات والعربون / إرشادات التحضير).
     *
     * POST /api/v1/appointment-settings
     * PUT  /api/v1/appointment-settings
     */
    public function update(UpdateAppointmentSettingRequest $request): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);
        if (!$clinicId) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('تعذر تحديد معرف العيادة.'),
            ], 403);
        }

        return $this->moduleApiResponse((new AppointmentSettingsPayloadResource($this->settingsService->updateSettings($clinicId, $request->validated())))->resolve($request));
    }

    /**
     * جلب إرشادات التحضير للكشف الخاصة بالعيادة للمريض المصادق.
     * يعتمد على توكن المريض و هيدر X-Clinic-ID لتحديد العيادة.
     *
     * GET /api/v1/patient/preparation-instructions
     * GET /api/v1/patient/appointment-settings/preparation-instructions
     * GET /api/v1/preparation-instructions
     */
    public function preparationInstructions(Request $request): JsonResponse
    {
        $actingClinicId = null;
        if ($user = $request->user()) {
            if ($user instanceof Patient) {
                $user = $this->resolveActingPatient($request, $user);
            }
            $actingClinicId = $this->resolveActingClinicId($request, $user);
        }

        $payload = $this->settingsService->getPreparationInstructions(
            $actingClinicId,
            $request->input('clinic_id') ?? $request->header('X-Clinic-ID'),
            $request->input('branch_id')
        );

        if (!$payload) {
            return $this->moduleApiResponse((new AppointmentSettingsPayloadResource([
                'success' => false,
                'message' => __('العيادة غير موجودة أو لم يتم تحديدها.'),
            ]))->resolve($request), 404);
        }

        return $this->moduleApiResponse((new AppointmentSettingsPayloadResource($payload))->resolve($request));
    }
}
