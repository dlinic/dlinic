<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Notification\Models\InAppBanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileBannerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clinicId = $request->query('clinic_id');
        $banners = InAppBanner::active()
            ->forClinic($clinicId ? (int) $clinicId : null)
            ->ordered()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $banners,
        ]);
    }
}
