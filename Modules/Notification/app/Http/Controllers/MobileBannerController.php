<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Notification\Http\Resources\MobileBannerResource;
use Modules\Notification\Services\MobileBannerService;

class MobileBannerController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(protected MobileBannerService $banners) {}

    public function index(Request $request): JsonResponse
    {
        $clinicId = $request->query('clinic_id');
        $banners = $this->banners->activeForClinic($clinicId ? (int) $clinicId : null);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => MobileBannerResource::collection($banners),
        ]);
    }
}
