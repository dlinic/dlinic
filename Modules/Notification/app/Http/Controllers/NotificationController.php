<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\RegisterDeviceTokenRequest;
use App\Http\Requests\Api\Auth\RemoveDeviceTokenRequest;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Modules\Notification\Http\Requests\BroadcastNotificationRequest;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Services\PushNotificationService;

class NotificationController extends Controller
{
    public function __construct(
        protected PushNotificationService $pushService
    ) {}

    /**
     * Register device FCM token for authenticated user (Patient or ClinicStaff).
     *
     * POST /api/v1/notifications/device-token
     */
    public function registerDeviceToken(RegisterDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسجل الدخول.',
            ], 401);
        }

        $this->pushService->registerDeviceToken(
            $user,
            (string) $request->validated('device_token'),
            (string) ($request->validated('platform') ?: 'android')
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
        ], 200);
    }

    /**
     * Remove device FCM token.
     *
     * DELETE /api/v1/notifications/device-token
     */
    public function removeDeviceToken(RemoveDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسجل الدخول.',
            ], 401);
        }

        $this->pushService->removeDeviceToken(
            $user,
            (string) $request->validated('device_token')
        );

        return response()->json([
            'success' => true,
            'message' => 'تم حذف توكن الجهاز بنجاح.',
        ], 200);
    }

    /**
     * Broadcast notification to clinic patients (for authorized staff).
     *
     * POST /api/v1/notifications/broadcast
     */
    public function broadcast(BroadcastNotificationRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'غير مصرح.'], 401);
        }

        $clinicId = $user->clinic_id;
        if (! $clinicId || ! Clinic::whereKey($clinicId)->where('status', 'active')->exists()) {
            return response()->json(['success' => false, 'message' => 'معرف العيادة غير محدد.'], 422);
        }

        // Get patient tokens for this clinic
        $tokens = DeviceToken::where('tokenable_type', \App\Models\Patient::class)
            ->whereHasMorph('tokenable', [\App\Models\Patient::class], function ($query) use ($clinicId) {
                $query->where('clinic_id', $clinicId);
            })
            ->pluck('token')
            ->toArray();

        $sent = $this->pushService->send(
            $tokens,
            (string) $request->input('title'),
            (string) $request->input('body'),
            ['type' => 'clinic_broadcast', 'clinic_id' => (string) $clinicId]
        );

        return response()->json([
            'success' => $sent,
            'recipients' => count($tokens),
            'message' => $sent ? 'تم إرسال الإشعار الجماعي بنجاح.' : 'تعذر إرسال الإشعار.',
        ], $sent ? 200 : 500);
    }
}
