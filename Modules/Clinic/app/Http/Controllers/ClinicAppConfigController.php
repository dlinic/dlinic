<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Cache;

use Modules\Clinic\Http\Resources\ClinicAppConfigResource;

class ClinicAppConfigController extends Controller
{
    protected ClinicFeatureService $clinicFeatureService;

    public function __construct(ClinicFeatureService $clinicFeatureService)
    {
        $this->clinicFeatureService = $clinicFeatureService;
    }

    /**
     * Get Clinic App Config & Active Features Flags for Client Mobile App / Web App.
     * Cached for high-speed response with automatic invalidation upon updates.
     *
     * GET /api/v1/clinic-app/config?clinic_id={id} OR ?slug={slug}
     */
    public function getConfig(Request $request)
    {
        $clinic = null;
        if ($request->has('clinic_id')) {
            $clinic = Clinic::where('id', $request->clinic_id)->where('status', 'active')->first();
        } else if ($request->has('slug')) {
            $clinic = Clinic::where('slug', $request->slug)->where('status', 'active')->first();
        } else {
            $clinic = Clinic::where('status', 'active')->first();
        }

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $cacheKey = "api_clinic_app_config_{$clinic->id}";

        $payload = Cache::remember($cacheKey, 600, function () use ($clinic) {
            $activeFeatures = $this->clinicFeatureService->getActiveFeaturesForAppConfig($clinic);
            return (new ClinicAppConfigResource([
                'clinic'   => $clinic,
                'features' => $activeFeatures,
            ]))->resolve();
        });

        return response()->json([
            'success' => true,
            ...$payload,
        ]);
    }
}
