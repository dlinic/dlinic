<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Http\Requests\UpdateClinicAppointmentSettingRequest;
use Modules\Clinic\Services\ClinicAppointmentSettingsService;
use Modules\Clinic\Http\Resources\ClinicSettingsPayloadResource;

class ClinicAppointmentSettingController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(protected ClinicAppointmentSettingsService $settingsService) {}

    /**
     * استخراج كائن العيادة من الطلب الحالي عبر الهيدر أو الحساب أو الباراميتر.
     */
    protected function resolveClinicId(Request $request): mixed
    {
        return $request->header('X-Clinic-ID')
            ?? $request->query('clinic_id')
            ?? $request->input('clinic_id');
    }

    /**
     * 1. جلب إعدادات المواعيد للعيادة (كل الحقول ما عدا preparation_instructions).
     *
     * GET /api/v1/clinic/appointment-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     */
    public function show(Request $request): JsonResponse
    {
        $userClinicId = $request->user()?->clinic_id;
        $clinic = $this->settingsService->findClinic(
            $this->resolveClinicId($request),
            $userClinicId,
            session('active_clinic_id')
        );

        if (!$clinic) {
            return $this->moduleApiResponse((new ClinicSettingsPayloadResource([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو تعذر تحديدها.'),
            ]))->resolve($request), 404);
        }

        return $this->moduleApiResponse((new ClinicSettingsPayloadResource($this->settingsService->show($clinic->id)))->resolve($request));
    }

    /**
     * 2. تعديل وتحديث إعدادات المواعيد للعيادة.
     *
     * PUT/POST /api/v1/clinic/appointment-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     */
    public function update(UpdateClinicAppointmentSettingRequest $request): JsonResponse
    {
        $userClinicId = $request->user()?->clinic_id;
        $clinic = $this->settingsService->findClinic(
            $this->resolveClinicId($request),
            $userClinicId,
            session('active_clinic_id')
        );

        if (!$clinic) {
            return $this->moduleApiResponse((new ClinicSettingsPayloadResource([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو تعذر تحديدها.'),
            ]))->resolve($request), 404);
        }
        return $this->moduleApiResponse((new ClinicSettingsPayloadResource($this->settingsService->update($clinic->id, $request->validated())))->resolve($request));
    }
}
