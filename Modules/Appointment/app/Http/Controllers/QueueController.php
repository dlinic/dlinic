<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected QueueService $queueService
    ) {}

    // =========================================================================
    // Patient Endpoints
    // =========================================================================

    /**
     * Get real-time queue status for patient's appointment.
     *
     * GET /api/v1/patient/queue-tracker
     * GET /api/v1/patient/queue
     */
    public function patientQueue(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        if (!$user instanceof Patient) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المسار متاح للمرضى المسجلين فقط.',
            ], 403);
        }

        $appointmentId = $request->filled('appointment_id') ? (int)$request->input('appointment_id') : null;
        $bookingCode = $request->input('booking_code') ?? $request->input('code');
        $clinicId = $this->resolveClinicId($request) ?? $user->clinic_id;

        $result = $this->queueService->getPatientQueueStatus($user, $appointmentId, $bookingCode, $clinicId ? (int)$clinicId : null);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    // =========================================================================
    // Staff Endpoints (Doctor / Receptionist / Nurse)
    // =========================================================================

    /**
     * Get staff today's queue list and metrics summary.
     *
     * GET /api/v1/staff/queue
     */
    public function staffQueue(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $filters = $request->only([
            'date',
            'branch_id',
            'clinic_staff_id',
            'search',
            'status',
        ]);

        if ($clinicId = $this->resolveClinicId($request)) {
            $filters['clinic_id'] = $clinicId;
        }

        $result = $this->queueService->getStaffQueue($staff, $filters);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Confirm patient check-in at clinic reception.
     *
     * POST /api/v1/staff/queue/{id}/check-in
     */
    public function checkIn(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $result = $this->queueService->checkInPatient($staff, $id);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Advance to the next patient in the queue.
     *
     * POST /api/v1/staff/queue/next
     */
    public function callNext(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $branchId = $request->filled('branch_id') ? (int)$request->input('branch_id') : null;
        $clinicStaffId = $request->filled('clinic_staff_id') ? (int)$request->input('clinic_staff_id') : null;

        $result = $this->queueService->callNextPatient($staff, $branchId, $clinicStaffId);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Put a patient on hold (absent/late when turn arrived).
     *
     * POST /api/v1/staff/queue/{id}/hold
     */
    public function hold(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $reason = $request->input('reason');
        $result = $this->queueService->holdPatient($staff, $id, $reason);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Recall a previously held patient when arrived.
     *
     * POST /api/v1/staff/queue/{id}/recall
     */
    public function recall(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $result = $this->queueService->recallPatient($staff, $id);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Call a specific patient directly (Emergency or Manual bypass).
     *
     * POST /api/v1/staff/queue/{id}/call
     */
    public function callSpecific(Request $request, int $id): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $result = $this->queueService->callSpecificPatient($staff, $id);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Register a walk-in patient directly into today's queue.
     *
     * POST /api/v1/staff/queue/walk-in
     */
    public function registerWalkIn(Request $request): JsonResponse
    {
        $staff = $this->resolveStaffUser($request);
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'هذا الإجراء متاح لطاقم العيادة فقط.'], 403);
        }

        $validated = $request->validate([
            'patient_name'    => 'required|string|max:100',
            'patient_phone'   => 'required|string|max:20',
            'branch_id'       => 'nullable|integer',
            'clinic_staff_id' => 'nullable|integer',
            'service_id'      => 'nullable|integer',
            'notes'           => 'nullable|string|max:500',
        ]);

        $result = $this->queueService->registerWalkIn($staff, $validated);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    protected function resolveStaffUser(Request $request): ?ClinicStaff
    {
        $user = $request->user();
        if ($user instanceof ClinicStaff) {
            return $user;
        }

        return null;
    }

    protected function resolveClinicId(Request $request): ?int
    {
        $id = $request->header('X-Clinic-ID') ?? $request->header('X-Clinic-Id');
        return $id ? (int)$id : null;
    }
}
