<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicAppTelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Http\Requests\GetClinicAppConfigRequest;
use Modules\Clinic\Http\Requests\ReportClinicAppTelemetryRequest;
use Modules\Clinic\Http\Requests\ReportClinicAppCrashRequest;
use Modules\Clinic\Http\Resources\ClinicAppConfigPayloadResource;
use Modules\Clinic\Http\Resources\ClinicAppTelemetryResource;
use Modules\Clinic\Http\Resources\ClinicAppCrashResource;

class ClinicAppConfigController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected ClinicFeatureService $clinicFeatureService,
        protected ClinicAppTelemetryService $telemetryService,
    ) {}

    /**
     * Get Clinic App Config & Active Features Flags for Client Mobile App / Web App.
     * Cached for high-speed response with automatic invalidation upon updates.
     *
     * GET /api/v1/clinic-app/config?clinic_id={id} OR ?slug={slug}
     */
    public function getConfig(GetClinicAppConfigRequest $request): JsonResponse
    {
        $payload = $this->clinicFeatureService->getClinicAppConfigPayload(
            $request->getClinicId(),
            $request->getSlug()
        );

        if (! $payload) {
            return $this->moduleApiResponse((new ClinicAppConfigPayloadResource([
                'success' => false,
                'message' => __('العيادة غير موجودة أو غير نشطة.'),
            ]))->resolve($request), 404);
        }

        return $this->moduleApiResponse((new ClinicAppConfigPayloadResource($payload))->resolve($request));
    }

    /**
     * Report mobile app identity (app_version and build_id) and heartbeat telemetry.
     * Links running client installations with the clinic app build records.
     *
     * POST /api/v1/clinic-app/telemetry
     */
    public function reportTelemetry(ReportClinicAppTelemetryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data += [
            'header_clinic_id' => $request->header('X-Clinic-ID'),
            'session_clinic_id' => session('active_clinic_id'),
            'cookie_clinic_id' => $request->cookie('active_clinic_id'),
        ];

        return $this->moduleApiResponse((new ClinicAppTelemetryResource($this->telemetryService->reportTelemetry($data)))->resolve($request));
    }

    /**
     * Report mobile app crash logs and exceptions (Crash Telemetry).
     * Accepts real-time crash reports from patient and doctor mobile apps,
     * logs stack traces, captures device and reporter identity, and updates telemetry.
     *
     * POST /api/v1/telemetry/crash OR POST /api/v1/clinic-app/crash-report
     */
    public function reportCrash(ReportClinicAppCrashRequest $request): JsonResponse
    {
        $authUser = auth('sanctum')->user()
            ?? auth('patient')->user()
            ?? auth('web')->user()
            ?? $request->user();
        $data = $request->validated();
        $data += [
            'header_clinic_id' => $request->header('X-Clinic-ID'),
            'session_clinic_id' => session('active_clinic_id'),
            'cookie_clinic_id' => $request->cookie('active_clinic_id'),
        ];

        return $this->moduleApiResponse((new ClinicAppCrashResource($this->telemetryService->reportCrash($data, $authUser)))->resolve($request));
    }
}
