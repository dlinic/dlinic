<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Requests\Api\Booking\CancelAppointmentRequest;
use App\Http\Requests\Api\Booking\RescheduleAppointmentRequest;
use App\Http\Requests\Api\Booking\StoreAppointmentRequest;
use App\Models\Patient;
use App\Services\Booking\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller — all business logic lives in AppointmentService.
 */
class AppointmentController extends Controller
{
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
        $user        = $request->user();
        $bookingData = $request->validated();

        if ($user instanceof Patient) {
            $user                   = $this->resolveActingPatient($request, $user);
            $bookingData['clinic_id'] = $user->clinic_id;
        }

        $result = $this->appointmentService->bookAppointment($bookingData, $user);

        return response()->json($result, $result['status_code'] ?? 200);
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
            $request->integer('per_page', 15)
        );

        return response()->json($result, $result['status_code'] ?? 200);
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

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Get patient's own appointments grouped by Upcoming / Past / Cancelled.
     *
     * GET /api/v1/patient/appointments
     */
    public function patientAppointments(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user instanceof Patient) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح للمرضى فقط.'], 403);
        }

        $patient = $this->resolveActingPatient($request, $user);
        $result  = $this->appointmentService->getPatientAppointments($patient);

        return response()->json(['success' => true, 'data' => $result]);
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

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Reject an appointment (with optional reason).
     *
     * POST /api/v1/appointments/{id}/reject
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $result = $this->appointmentService->rejectAppointment(
            $id,
            $request->user(),
            $request->input('reason')
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Mark an appointment as completed after the visit.
     *
     * POST /api/v1/appointments/{id}/complete
     */
    public function complete(Request $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->completeAppointment($id, $request->user());

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Mark an appointment as no-show.
     *
     * POST /api/v1/appointments/{id}/no-show
     */
    public function noShow(Request $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->markNoShow($id, $request->user());

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Cancel all appointments in a branch for a specific day.
     * Send confirmed=false first to preview affected count.
     * Send confirmed=true to execute.
     *
     * POST /api/v1/appointments/cancel-day
     */
    public function cancelDay(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'date'      => ['required', 'date_format:Y-m-d'],
            'confirmed' => ['nullable', 'boolean'],
        ]);

        $result = $this->appointmentService->cancelDay(
            (int) $request->input('branch_id'),
            $request->input('date'),
            $request->user(),
            (bool) $request->input('confirmed', false)
        );

        return response()->json($result, $result['status_code'] ?? 200);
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

        return response()->json($result, $result['status_code'] ?? 200);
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

        return response()->json($result, $result['status_code'] ?? 200);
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

        return response()->json($result, $result['status_code'] ?? 200);
    }
}
