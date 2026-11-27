<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Services\Auth\UnifiedAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileDeviceTokenController extends Controller
{
    use SerializesMobileApiPayload;

    public function __construct(
        protected UnifiedAuthService $authService
    ) {}

    /**
     * Store or update device FCM token for the currently authenticated mobile user (Patient or Staff).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => ['required', 'string', 'max:500'],
            'platform'     => ['nullable', 'string', 'in:android,ios,web'],
        ]);

        $user = auth('patient')->user()
            ?? auth('staff')->user()
            ?? auth('sanctum')->user()
            ?? auth('web')->user()
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request)
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolveStaff($request)
            ?? $request->user();

        if (! $user) {
            return $this->mobileApiResponse([
                'success' => false,
                'message' => __('mobile.backend.common.user_not_logged_in'),
            ], 401);
        }

        $platform = $validated['platform'] ?? 'android';

        $this->authService->storeDeviceToken($user, $validated['device_token'], $platform);

        return $this->mobileApiResponse([
            'success' => true,
            'message' => __('mobile.backend.auth_session.device_token_saved'),
        ]);
    }

    /**
     * Remove device token on logout.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => ['required', 'string', 'max:500'],
        ]);

        $user = auth('patient')->user()
            ?? auth('staff')->user()
            ?? auth('sanctum')->user()
            ?? auth('web')->user()
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request)
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolveStaff($request)
            ?? $request->user();

        if (! $user) {
            return $this->mobileApiResponse([
                'success' => false,
                'message' => __('mobile.backend.common.user_not_logged_in'),
            ], 401);
        }

        $res = $this->authService->removeDeviceToken($user, $validated['device_token']);

        return $this->mobileApiResponse($res, $res['status_code'] ?? 200);
    }
}
