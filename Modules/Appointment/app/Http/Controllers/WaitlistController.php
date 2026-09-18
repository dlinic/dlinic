<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\Patient;
use App\Models\Waitlist;
use App\Services\Booking\AppointmentService;
use Modules\Appointment\Http\Requests\PromoteWaitlistRequest;
use Modules\Appointment\Http\Requests\StoreWaitlistRequest;
use Modules\Appointment\Http\Resources\WaitlistResource;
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

        if (isset($result['data']) && is_iterable($result['data'])) {
            $result['data'] = WaitlistResource::collection(collect($result['data']));
        }

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Add a patient to the waitlist.
     * Staff: must provide patient_id.
     * Patient: added automatically from their own account.
     *
     * POST /api/v1/waitlist
     */
    public function store(StoreWaitlistRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $result = $this->appointmentService->addToWaitlist($request->validated(), $user);

        if (isset($result['data']) && $result['data'] instanceof Waitlist) {
            $result['data'] = new WaitlistResource($result['data']);
        }

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Promote a waitlist entry to a pending appointment. Staff only.
     * Requires: appointment_date, start_time (and optionally end_time, service_id).
     *
     * POST /api/v1/waitlist/{id}/promote
     */
    public function promote(PromoteWaitlistRequest $request, int $id): JsonResponse
    {
        $result = $this->appointmentService->promoteWaitlist(
            $id,
            $request->validated(),
            $request->user()
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }
}
