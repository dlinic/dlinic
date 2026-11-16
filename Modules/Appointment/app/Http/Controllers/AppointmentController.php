<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use Modules\Appointment\Http\Requests\CancelAppointmentRequest;
use Modules\Appointment\Http\Requests\RescheduleAppointmentRequest;
use Modules\Appointment\Http\Requests\StoreAppointmentRequest;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Appointment\Http\Requests\CancelDayAppointmentRequest;
use Modules\Appointment\Http\Requests\RejectAppointmentRequest;
use Modules\Appointment\Http\Resources\AppointmentPayloadResource;

/**
 * Thin controller — all business logic lives in AppointmentService.
 */
class AppointmentController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    // -------------------------------------------------------------------------
    // Booking
    // -------------------------------------------------------------------------

    /**
     * Book a new appointment (always starts as pending).
     *
     * POST /api/v1/appointments
     * POST /api/v1/staff/appointments
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $user = $request->user();
        $bookingData = $request->validated();
        $bookingData['idempotency_key'] = $bookingData['idempotency_key']
            ?? $request->header('Idempotency-Key');

        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
            $bookingData['clinic_id'] = $user->clinic_id;
        }

        $result = $this->appointmentService->bookAppointment($bookingData, $user);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    // -------------------------------------------------------------------------
    // Listing
    // -------------------------------------------------------------------------

    /**
     * List appointments with optional filters.
     * Filters: branch_id, date, status, patient_id, search, clinic_staff_id
     *
     * GET /api/v1/appointments
     * GET /api/v1/staff/appointments
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $filters = $request->only([
            'branch_id',
            'clinic_staff_id',
            'date',
            'status',
            'patient_id',
            'search',
        ]);

        $result = $this->appointmentService->listAppointments(
            $user,
            $filters,
            max(1, min(100, $request->integer('per_page', 15)))
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Get comprehensive appointment & consultation details.
     *
     * GET /api/v1/appointments/{id}
     * GET /api/v1/staff/appointments/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $result = $this->appointmentService->getAppointmentDetails($id, $user);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Get patient's own appointments grouped by Upcoming / Past / Cancelled.
     *
     * GET /api/v1/patient/appointments
     */
    public function patientAppointments(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof Patient) {
            return $this->respond($request, ['success' => false, 'message' => 'هذا الإجراء متاح للمرضى فقط.'], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $clinicId = $this->resolveActingClinicId($request, $patient);
        $result = $this->appointmentService->getPatientAppointments($patient, $clinicId);

        return $this->respond($request, ['success' => true, 'data' => $result]);
    }

    // -------------------------------------------------------------------------
    // Staff Status Actions
    // -------------------------------------------------------------------------

    /**
     * Confirm a pending appointment.
     *
     * POST /api/v1/appointments/{id}/confirm
     */
    public function confirm(Request $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->confirmAppointment($id, $request->user());

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Reject an appointment (with optional reason).
     *
     * POST /api/v1/appointments/{id}/reject
     */
    public function reject(RejectAppointmentRequest $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->rejectAppointment(
            $id,
            $request->user(),
            $request->validated('reason')
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Mark an appointment as completed after the visit.
     *
     * POST /api/v1/appointments/{id}/complete
     */
    public function complete(Request $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->completeAppointment($id, $request->user());

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Mark an appointment as no-show.
     *
     * POST /api/v1/appointments/{id}/no-show
     */
    public function noShow(Request $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->markNoShow($id, $request->user());

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Cancel all appointments in a branch for a specific day.
     * Send confirmed=false first to preview affected count.
     * Send confirmed=true to execute.
     *
     * POST /api/v1/appointments/cancel-day
     */
    public function cancelDay(CancelDayAppointmentRequest $request): JsonResponse
    {
        $result = $this->appointmentService->cancelDay(
            (int) $request->validated('branch_id'),
            $request->validated('date'),
            $request->user(),
            (bool) $request->validated('confirmed', false)
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    // -------------------------------------------------------------------------
    // Cancel & Reschedule (Patient or Staff)
    // -------------------------------------------------------------------------

    /**
     * Cancel an appointment.
     *
     * POST /api/v1/appointments/{id}/cancel
     */
    public function cancel(CancelAppointmentRequest $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->cancelAppointment(
            $id,
            $request->user(),
            $request->validated()
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Patient confirms attendance ahead of time to reduce no-show risk.
     *
     * POST /api/v1/appointments/{id}/confirm-attendance
     */
    public function confirmAttendance(Request $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->confirmPatientAttendance(
            $id,
            $request->user()
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Reschedule an appointment to a new slot.
     *
     * POST /api/v1/appointments/{id}/reschedule
     */
    public function reschedule(RescheduleAppointmentRequest $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->rescheduleAppointment(
            $id,
            $request->validated(),
            $request->user()
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Initiate or re-fetch online payment for an approved appointment.
     *
     * POST /api/v1/appointments/{id}/pay
     */
    public function pay(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $channel = (string) $request->input('channel', 'card');
        if (! in_array($channel, ['card', 'wallet', 'moyasar_mada', 'moyasar_applepay', 'moyasar_creditcard', 'moyasar_stcpay', 'moyasar_sadad'], true)) {
            return $this->respond($request, [
                'success' => false,
                'status_code' => 422,
                'message' => 'وسيلة الدفع المحددة غير مدعومة.',
            ], 422);
        }
        $result = $this->appointmentService->initiatePatientPayment($id, $user, $channel);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Refund an appointment payment (gateway for card/online or cash).
     *
     * POST /api/v1/appointments/{id}/refund
     */
    public function refund(Request $request, int $id): JsonResponse
    {
        $refundType = $request->input('refund_type', 'gateway');
        $reason = $request->input('reason');
        $result = $this->appointmentService->refundAppointment($id, $request->user(), $refundType, $reason);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Read-only idempotent check for appointment payment result (Scenario 3 & 17).
     *
     * GET /api/v1/appointments/{id}/payment-status
     */
    public function paymentStatus(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $appointment = \Modules\Appointment\Models\Appointment::withoutGlobalScopes()->with(['service', 'patient', 'clinic'])->find($id);
        if (! $appointment) {
            return $this->respond($request, ['message' => 'الموعد غير موجود'], 404);
        }

        $allowed = match (true) {
            $user instanceof \Modules\Clinic\Models\ClinicStaff => (int) $appointment->clinic_id === (int) $user->clinic_id,
            $user instanceof Patient => $this->appointmentService->canViewAppointment($appointment, $user),
            default => false,
        };

        if (! $allowed) {
            return $this->respond($request, ['message' => 'غير مصرح لك بعرض حالة دفع هذا الموعد.'], 403);
        }

        $payment = \Modules\Payment\Models\Payment::withoutGlobalScopes()
            ->where('clinic_id', $appointment->clinic_id)
            ->where('appointment_id', $id)
            ->latest()
            ->first();

        return $this->respond($request, [
            'success' => true,
            'appointment_id' => $appointment->id,
            'booking_code' => $appointment->booking_code,
            'appointment_status' => $appointment->status,
            'payment_status' => $appointment->payment_status,
            'is_paid' => in_array($appointment->payment_status, ['paid', 'partial_paid'], true),
            'paid_amount' => (float) ($appointment->paid_amount ?? 0.0),
            'remaining_amount' => (float) ($appointment->remaining_amount ?? 0.0),
            'payment_deadline_at' => $appointment->payment_deadline_at?->toIso8601String(),
            'payment' => $payment ? [
                'id' => $payment->id,
                'status' => $payment->status,
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency,
                'gateway_name' => $payment->gateway_name,
                'transaction_id' => $payment->transaction_id,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ] : null,
        ], 200);
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new AppointmentPayloadResource($payload))->resolve($request), $status);
    }
}
