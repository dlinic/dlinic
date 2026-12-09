<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Http\Requests\ClinicBroadcastRequest;
use Modules\Notification\Http\Requests\RegisterDeviceTokenRequest;
use Modules\Notification\Http\Requests\RemoveDeviceTokenRequest;
use Modules\Notification\Http\Resources\NotificationApiPayloadResource;
use Modules\Notification\Services\MobileNotificationApiService;

class MobileNotificationApiController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(protected MobileNotificationApiService $notifications) {}

    public function registerDeviceToken(RegisterDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) return $this->respond($request, ['success' => false, 'message' => __('المستخدم غير مسجل الدخول.')], 401);

        $data = $request->validated();
        $this->notifications->registerDeviceToken($user, $data['device_token'], $data['platform'] ?? 'android');

        return $this->respond($request, ['success' => true, 'message' => __('تم تسجيل توكن الجهاز للإشعارات بنجاح.')]);
    }

    public function removeDeviceToken(RemoveDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) return $this->respond($request, ['success' => false, 'message' => __('المستخدم غير مسجل الدخول.')], 401);

        $this->notifications->removeDeviceToken($user, $request->validated('device_token'));
        return $this->respond($request, ['success' => true, 'message' => __('تم حذف توكن الجهاز بنجاح.')]);
    }

    public function broadcastOverview(Request $request): JsonResponse
    {
        if (! $request->user() instanceof ClinicStaff) {
            return $this->respond($request, ['success' => false, 'message' => __('هذا الإجراء متاح لطاقم العيادة فقط.')], 403);
        }
        $clinicId = $this->clinicId($request);
        if (! $clinicId) return $this->respond($request, ['success' => false, 'message' => __('تعذر تحديد العيادة الحالية.')], 422);

        return $this->respond($request, $this->notifications->broadcastOverview($clinicId));
    }

    public function broadcast(ClinicBroadcastRequest $request): JsonResponse
    {
        $staff = $request->user();
        if (! $staff instanceof ClinicStaff) {
            return $this->respond($request, ['success' => false, 'message' => __('هذا الإجراء متاح لطاقم العيادة فقط.')], 403);
        }
        $clinicId = $this->clinicId($request);
        if (! $clinicId) return $this->respond($request, ['success' => false, 'message' => __('تعذر تحديد العيادة الحالية.')], 422);

        $count = $this->notifications->broadcast($clinicId, $request->validated());
        return $this->respond($request, ['success' => true, 'message' => __('تم إرسال الإشعار الجماعي بنجاح.'), 'recipients_count' => $count]);
    }

    private function clinicId(Request $request): ?int
    {
        $requested = $request->header('X-Clinic-ID') ?? $request->query('clinic_id');
        if ($requested && is_numeric($requested) && (int) $requested > 0) {
            return (int) $requested;
        }
        $user = $request->user();

        return $user instanceof ClinicStaff && $user->clinic_id ? (int) $user->clinic_id : null;
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new NotificationApiPayloadResource($payload))->resolve($request), $status);
    }
}
