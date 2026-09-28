<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Http\JsonResponse;
use Modules\Clinic\Http\Requests\GetClinicAppConfigRequest;

class ClinicAppConfigController extends Controller
{
    public function __construct(
        protected ClinicFeatureService $clinicFeatureService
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
            return response()->json([
                'success' => false,
                'message' => 'العيادة غير موجودة أو غير نشطة.',
            ], 404);
        }

        return response()->json($payload);
    }
}
