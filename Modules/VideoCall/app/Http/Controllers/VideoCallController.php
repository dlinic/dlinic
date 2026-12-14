<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\VideoCall\Http\Requests\CancelCallRequest;
use Modules\VideoCall\Http\Requests\GetAvailableVideoSlotsRequest;
use Modules\VideoCall\Http\Requests\RejectCallRequest;
use Modules\VideoCall\Http\Requests\RequestVideoCallRequest;
use Modules\VideoCall\Http\Requests\RescheduleCallRequest;
use Modules\VideoCall\Http\Requests\RespondRescheduleRequest;
use Modules\VideoCall\Http\Requests\SaveSchedulesRequest;
use Modules\VideoCall\Http\Requests\SignalRequest;
use Modules\VideoCall\Http\Requests\StaffBookVideoCallRequest;
use Modules\VideoCall\Http\Requests\UpdateSettingsRequest;
use Modules\VideoCall\Http\Resources\ClinicVideoSettingResource;
use Modules\VideoCall\Http\Resources\VideoCallResource;
use Modules\VideoCall\Http\Resources\VideoCallScheduleResource;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Services\ClinicVideoSettingsService;
use Modules\VideoCall\Services\VideoCallAuthorizationService;
use Modules\VideoCall\Services\VideoCallBookingService;
use Modules\VideoCall\Services\VideoCallScheduleService;
use Modules\VideoCall\Services\WebRtcSignalingService;

class VideoCallController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected VideoCallBookingService $bookingService,
        protected VideoCallScheduleService $scheduleService,
        protected ClinicVideoSettingsService $settingsService,
        protected WebRtcSignalingService $signalingService,
        protected VideoCallAuthorizationService $authorizationService
    ) {}

    /**
     * List video calls for the current user/clinic.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $query = VideoCall::with(['doctor', 'patient', 'clinic'])
            ->where('clinic_id', $clinicId);

        if ($user instanceof ClinicStaff) {
            if ($request->filled('clinic_staff_id')) {
                $query->where('clinic_staff_id', (int) $request->clinic_staff_id);
            } elseif ($user->staff_type === 'doctor') {
                $query->where('clinic_staff_id', $user->id);
            }
        } elseif ($user instanceof Patient) {
            $actingPatient = $this->resolveActingPatient($request, $user);
            $query->where('patient_id', $actingPatient->id);
        }

        if ($request->filled('call_status')) {
            $query->where('call_status', $request->call_status);
        }

        if ($request->filled('date')) {
            // A plain comparison keeps the date index usable (DATE() around the column does not).
            $date = (string) $request->date;
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $query->where('call_date', $date) : $query->whereDate('call_date', $date);
        }

        $calls = $query->orderBy('call_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->paginate(max(1, min(100, (int) $request->input('per_page', 15))));

        return $this->moduleApiResponse([
            'success' => true,
            'data' => VideoCallResource::collection($calls),
            'meta' => [
                'current_page' => $calls->currentPage(),
                'last_page' => $calls->lastPage(),
                'per_page' => $calls->perPage(),
                'total' => $calls->total(),
            ],
        ]);
    }

    /**
     * Show video call details.
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $clinicId = $this->resolveActingClinicId($request, $user);

        $query = VideoCall::with(['doctor', 'patient', 'clinic'])
            ->where('id', $id)
            ->where('clinic_id', $clinicId);

        if ($user instanceof Patient) {
            $actingPatient = $this->resolveActingPatient($request, $user);
            $query->where('patient_id', $actingPatient->id);
        }

        $videoCall = $query->first();

        // Staff see a call's patient phone, room and payment only with the call or booking permission.
        $staffMaySee = ! ($user instanceof ClinicStaff)
            || $user->staff_type === 'doctor'
            || $user->hasPermission('join_video_calls')
            || $user->hasPermission('manage_appointments');

        if (! $videoCall || ! $staffMaySee) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __('تفاصيل مكالمة الفيديو غير موجودة.'),
            ], 404);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data' => new VideoCallResource($videoCall),
        ]);
    }

    /**
     * Get clinic video settings.
     */
    public function getSettings(Request $request): JsonResponse
    {
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $settings = $this->settingsService->getSettings($clinicId);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => new ClinicVideoSettingResource($settings),
        ]);
    }

    /**
     * Update clinic video settings (staff only).
     */
    public function updateSettings(UpdateSettingsRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof ClinicStaff)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بتعديل إعدادات العيادة.')], 403);
        }

        $settings = $this->settingsService->updateSettings((int) $user->clinic_id, $request->validated());

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم تحديث إعدادات مكالمات الفيديو بنجاح.'),
            'data' => new ClinicVideoSettingResource($settings),
        ]);
    }

    /**
     * Get schedules for clinic / doctor.
     */
    public function getSchedules(Request $request): JsonResponse
    {
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $staffId = $request->query('clinic_staff_id') ? (int) $request->query('clinic_staff_id') : null;

        $schedules = $this->scheduleService->getSchedules($clinicId, $staffId);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => VideoCallScheduleResource::collection($schedules),
        ]);
    }

    /**
     * Save weekly schedules (staff only).
     */
    public function saveSchedules(SaveSchedulesRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof ClinicStaff)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بحفظ جدول المواعيد.')], 403);
        }

        $clinicId = (int) $user->clinic_id;
        $staffId = $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null;

        if (! $staffId && $user->staff_type === 'doctor') {
            $staffId = (int) $user->id;
        }

        if ($request->boolean('replace_week')) {
            $result = $this->scheduleService->replaceWeek($clinicId, $staffId, $request->validated('schedules') ?? []);

            return $this->moduleApiResponse([
                'success' => $result['success'],
                'message' => $result['message'],
                'data' => isset($result['data']) ? VideoCallScheduleResource::collection($result['data']) : null,
            ], $result['status_code'] ?? 200);
        }

        $saved = $this->scheduleService->saveWeeklySchedule($clinicId, $staffId, $request->validated('schedules'));

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم حفظ جدول مواعيد مكالمات الفيديو بنجاح.'),
            'data' => VideoCallScheduleResource::collection($saved),
        ]);
    }

    /**
     * Get available video slots for a specific date.
     */
    public function getAvailableSlots(GetAvailableVideoSlotsRequest $request): JsonResponse
    {
        $clinicId = $this->resolveActingClinicId($request, $request->user());
        $staffId = $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null;

        $slots = $this->scheduleService->getAvailableSlots($clinicId, $staffId, (string) $request->validated('date'));

        return $this->moduleApiResponse([
            'success' => true,
            'data' => $slots,
        ]);
    }

    /**
     * Patient requests a video call booking.
     */
    public function requestBooking(RequestVideoCallRequest $request): JsonResponse
    {
        $user = $request->user();
        $patient = null;

        if ($user instanceof Patient) {
            $patient = $this->resolveActingPatient($request, $user);
        } else {
            return $this->moduleApiResponse(['success' => false, 'message' => __('هذا الإجراء مخصص للمرضى.')], 403);
        }

        $result = $this->bookingService->requestBooking($patient, $request->validated());

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ], $result['status_code'] ?? 201);
    }

    /**
     * Doctor/Staff creates a video booking directly.
     */
    public function bookByStaff(StaffBookVideoCallRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof ClinicStaff)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بحجز موعد نيابة عن العيادة.')], 403);
        }

        $result = $this->bookingService->bookByStaff($user, $request->validated());

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ], $result['status_code'] ?? 201);
    }

    /**
     * Doctor/Staff approves a pending booking.
     */
    public function approve(int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof ClinicStaff)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بالموافقة على الطلبات.')], 403);
        }

        $result = $this->bookingService->approveBooking($id, $user);

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ]);
    }

    /**
     * Doctor/Staff rejects a booking with reason.
     */
    public function reject(int $id, RejectCallRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof ClinicStaff)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك برفض الطلبات.')], 403);
        }

        $result = $this->bookingService->rejectBooking($id, $user, (string) $request->validated('reason'));

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ]);
    }

    /**
     * Doctor/Staff reschedules an appointment.
     */
    public function reschedule(int $id, RescheduleCallRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof ClinicStaff)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('غير مصرح لك بتعديل المواعيد.')], 403);
        }

        $result = $this->bookingService->rescheduleByStaff(
            $id,
            $user,
            (string) $request->validated('new_date'),
            (string) $request->validated('new_start_time'),
            $request->validated('new_end_time')
        );

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ]);
    }

    /**
     * Patient responds to reschedule (accept/reject).
     */
    public function respondReschedule(int $id, RespondRescheduleRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user instanceof Patient)) {
            return $this->moduleApiResponse(['success' => false, 'message' => __('هذا الإجراء مخصص للمريض فقط.')], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $result = $this->bookingService->respondToReschedule($id, $patient, (string) $request->validated('action'));

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ]);
    }

    /**
     * Cancel a booking (by patient or staff).
     */
    public function cancel(int $id, CancelCallRequest $request): JsonResponse
    {
        $user = $request->user();
        $userType = ($user instanceof ClinicStaff) ? 'staff' : 'patient';

        $result = $this->bookingService->cancelBooking($id, $userType, (int) $user->id, (string) $request->validated('reason'));

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'data' => new VideoCallResource($result['data']),
        ]);
    }

    /**
     * Return an authorized, token-free WebRTC bootstrap payload for a room.
     */
    public function bootstrapByRoom(Request $request): JsonResponse
    {
        $roomId = trim((string) $request->query('room_id', ''));
        $videoCall = $roomId !== ''
            ? VideoCall::where('room_id', $roomId)->first()
            : null;
        $access = $videoCall ? $this->authorizedVideoCall($request, $videoCall) : null;

        if (! $access) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __(VideoCallAuthorizationService::GENERIC_DENIAL),
            ], 404);
        }

        /** @var VideoCall $call */
        $call = $access['call'];

        return $this->moduleApiResponse([
            'success' => true,
            'data' => [
                'call_id' => $call->id,
                'clinic_id' => $call->clinic_id,
                'room_id' => $call->room_id,
                'role' => $access['role'],
                'offer_creator' => $access['offer_creator'],
                'call_status' => $call->call_status,
                'ice_servers' => $this->signalingService->getIceServers(true, \App\Services\Admin\TurnUsageService::tagFor((int) $call->clinic_id, (int) $call->clinic_staff_id)),
                'signal_url' => url('/api/v1/video-calls/'.$call->id.'/signal'),
                'poll_url' => url('/api/v1/video-calls/'.$call->id.'/signals'),
                'start_url' => url('/api/v1/video-calls/'.$call->id.'/start'),
                'end_url' => url('/api/v1/video-calls/'.$call->id.'/end'),
            ],
        ]);
    }

    /**
     * Backward-compatible STUN-only configuration endpoint. TURN credentials are never public here.
     */
    public function getIceServers(Request $request): JsonResponse
    {
        return $this->moduleApiResponse([
            'success' => true,
            'ice_servers' => $this->signalingService->getIceServers(false),
        ]);
    }

    /**
     * Send WebRTC signal (offer/answer/ice-candidate).
     */
    public function signal(int $id, SignalRequest $request): JsonResponse
    {
        $access = $this->authorizedVideoCall($request, $id);
        if (! $access) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __(VideoCallAuthorizationService::GENERIC_DENIAL),
            ], 404);
        }

        $result = $this->signalingService->sendSignal(
            $access['call'],
            (string) $request->validated('type'),
            (array) $request->validated('payload'),
            $request->user()
        );

        return $this->moduleApiResponse($result);
    }

    /**
     * Poll persisted WebRTC signals so a call does not depend on a configured
     * WebSocket server. The same participant and join-window checks apply.
     */
    public function pollSignals(int $id, \Modules\VideoCall\Http\Requests\PollSignalsRequest $request): JsonResponse
    {
        $access = $this->authorizedVideoCall($request, $id, true);
        if (! $access) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __(VideoCallAuthorizationService::GENERIC_DENIAL),
            ], 404);
        }

        $validated = $request->validated();

        $signals = \Modules\VideoCall\Models\VideoCallSignal::query()
            ->where('clinic_id', $access['call']->clinic_id)
            ->where('video_call_id', $access['call']->id)
            ->where('id', '>', (int) ($validated['after_id'] ?? 0))
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'sender_type', 'type', 'payload', 'created_at']);

        return $this->moduleApiResponse([
            'success' => true,
            'data' => $signals->map(static fn ($signal): array => [
                'id' => (int) $signal->id,
                'sender_type' => $signal->sender_type,
                'type' => $signal->type,
                'payload' => $signal->payload,
                'created_at' => $signal->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /**
     * Start the call session.
     */
    public function startCall(int $id, Request $request): JsonResponse
    {
        $access = $this->authorizedVideoCall($request, $id);
        if (! $access) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __(VideoCallAuthorizationService::GENERIC_DENIAL),
            ], 404);
        }

        $updated = $this->signalingService->startCallSession($access['call']);

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم بدء جلسة المكالمة.'),
            'data' => new VideoCallResource($updated),
        ]);
    }

    /**
     * End the call session.
     */
    public function endCall(int $id, Request $request): JsonResponse
    {
        $access = $this->authorizedVideoCall($request, $id, true);
        if (! $access) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => __(VideoCallAuthorizationService::GENERIC_DENIAL),
            ], 404);
        }

        $updated = $this->signalingService->endCallSession($access['call'], $request->user());

        return $this->moduleApiResponse([
            'success' => true,
            'message' => __('تم إنهاء جلسة المكالمة بنجاح.'),
            'data' => new VideoCallResource($updated),
        ]);
    }

    private function authorizedVideoCall(Request $request, int|VideoCall $call, bool $allowTerminal = false): ?array
    {
        $user = $request->user();
        if (! $user) {
            return null;
        }

        $clinicId = $this->resolveActingClinicId($request, $user);
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        return $this->authorizationService->resolve($call, $user, $clinicId, $allowTerminal);
    }
}
