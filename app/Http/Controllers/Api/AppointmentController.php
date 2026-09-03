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
 * Class AppointmentController
 *
 * Implements Thin Controller pattern: acts purely as an HTTP gateway,
 * delegating business logic, booking validations, clash prevention,
 * and database queries to AppointmentService.
 */
class AppointmentController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    /**
     * Create/book a new appointment.
     *
     * POST /api/v1/appointments
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $user = $request->user();
        $bookingData = $request->validated();

        if ($user instanceof Patient) {
            $actingPatient = $this->resolveActingPatient($request, $user);
            $bookingData['clinic_id'] = $actingPatient->clinic_id;
            $user = $actingPatient;
        }

        $result = $this->appointmentService->bookAppointment($bookingData, $user);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * List appointments with optional filters and pagination.
     *
     * GET /api/v1/appointments
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $filters = $request->only(['branch_id', 'clinic_staff_id', 'date']);
        $result = $this->appointmentService->listAppointments(
            $user,
            $filters,
            $request->integer('per_page', 15)
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Get patient's structured appointments (Upcoming, Past, Cancelled).
     *
     * GET /api/v1/patient/appointments
     */
    public function patientAppointments(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user instanceof Patient) {
            return response()->json([
                'success' => false,
                'message' => 'هذا الإجراء متاح للمرضى فقط.',
            ], 403);
        }

        $actingPatient = $this->resolveActingPatient($request, $user);
        $result = $this->appointmentService->getPatientAppointments($actingPatient);

        return response()->json([
            'success' => true,
            'data' => $result,
        ], 200);
    }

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
            $request->validated('reason')
        );

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * Reschedule an appointment.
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
