<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Http\Requests\UpdateClinicVideoSettingRequest;
use Modules\VideoCall\Services\ClinicVideoSettingsService;
use Modules\VideoCall\Http\Resources\ClinicVideoSettingsPayloadResource;

class ClinicVideoSettingController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(protected ClinicVideoSettingsService $settingsService) {}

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
     * 1. جلب إعدادات استشارات الفيديو للعيادة.
     *
     * GET /api/v1/clinic/video-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     */
    public function show(Request $request): JsonResponse
    {
        $clinic = $this->settingsService->findClinic(
            $this->resolveClinicId($request),
            $request->user()?->clinic_id,
            session('active_clinic_id')
        );

        if (!$clinic) {
            return $this->moduleApiResponse((new ClinicVideoSettingsPayloadResource([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو تعذر تحديدها.'),
            ]))->resolve($request), 404);
        }

        return $this->moduleApiResponse((new ClinicVideoSettingsPayloadResource($this->settingsService->show($clinic->id)))->resolve($request));
    }

    /**
     * 2. تعديل وتحديث إعدادات استشارات الفيديو للعيادة.
     *
     * PUT/POST /api/v1/clinic/video-settings
     * Headers:
     *   X-Clinic-ID: {clinic_id}
     *   Accept: application/json
     *   Content-Type: application/json
     */
    public function update(UpdateClinicVideoSettingRequest $request): JsonResponse
    {
        $clinic = $this->settingsService->findClinic(
            $this->resolveClinicId($request),
            $request->user()?->clinic_id,
            session('active_clinic_id')
        );

        if (!$clinic) {
            return $this->moduleApiResponse((new ClinicVideoSettingsPayloadResource([
                'success' => false,
                'message' => __('العيادة المطلوبة غير موجودة أو تعذر تحديدها.'),
            ]))->resolve($request), 404);
        }
        return $this->moduleApiResponse((new ClinicVideoSettingsPayloadResource($this->settingsService->update($clinic->id, $request->validated())))->resolve($request));
    }
}
