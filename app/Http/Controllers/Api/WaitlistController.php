<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\Patient;
use App\Services\Booking\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages waitlist: add a patient, list entries, and promote to a booking.
 */
class WaitlistController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    /**
     * List waitlist entries for the clinic. Staff only.
     * Filters: branch_id, service_id, status (default: waiting)
     *
     * GET /api/v1/waitlist
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['branch_id', 'service_id', 'status']);

        $result = $this->appointmentService->listWaitlist(
            $request->user(),
            $filters,
            $request->integer('per_page', 15)
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Add a patient to the waitlist.
     * Staff: must provide patient_id.
     * Patient: added automatically from their own account.
     *
     * POST /api/v1/waitlist
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $request->validate([
            'branch_id'      => ['required', 'integer', 'exists:branches,id'],
            'service_id'     => ['nullable', 'integer', 'exists:services,id'],
            'patient_id'     => ['nullable', 'integer', 'exists:patients,id'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $result = $this->appointmentService->addToWaitlist($request->all(), $user);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Promote a waitlist entry to a pending appointment. Staff only.
     * Requires: appointment_date, start_time (and optionally end_time, service_id).
     *
     * POST /api/v1/waitlist/{id}/promote
     */
    public function promote(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['nullable', 'date_format:H:i', 'after:start_time'],
            'service_id'       => ['nullable', 'integer', 'exists:services,id'],
        ]);

        $result = $this->appointmentService->promoteWaitlist(
            $id,
            $request->only(['appointment_date', 'start_time', 'end_time', 'service_id']),
            $request->user()
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }
}
