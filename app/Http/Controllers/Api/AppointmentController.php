<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppointmentController extends Controller
{
    use ResolvesActingClinicContext;

    /**
     * Create/book a new appointment.
     * Prevents double-booking for the same branch and doctor.
     *
     * POST /api/v1/appointments
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        // Booking is a staff-only action. A Patient (or any other guard)
        // has no staff_type/hasPermission() at all, so without this check
        // the next line below would throw a fatal error instead of a clean
        // 403 for any non-staff caller.
        if (!($user instanceof ClinicStaff)) {
            return response()->json([
                'success' => false,
                'message' => 'حجز وإدارة المواعيد متاحة فقط لطاقم العيادة.'
            ], 403);
        }

        // Check permission (doctor or staff with manage_appointments permission)
        if ($user->staff_type !== 'doctor' && !$user->hasPermission('manage_appointments')) {
            return response()->json([
                'success' => false,
                'message' => 'ليس لديك صلاحية لحجز وإدارة المواعيد.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'required|integer|exists:clinic_staff,id',
            'patient_id' => 'required|integer|exists:patients,id',
            'appointment_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الحجز غير صالحة.',
                'errors' => $validator->errors()
            ], 422);
        }

        $branchId = (int)$request->branch_id;
        $clinicStaffId = (int)$request->clinic_staff_id;
        $patientId = (int)$request->patient_id;
        $date = $request->appointment_date;
        $startTime = $request->start_time;
        $endTime = $request->end_time;

        // Check if branch belongs to this clinic
        $branch = Branch::where('id', $branchId)->where('clinic_id', $user->clinic_id)->first();
        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد غير موجود أو لا ينتمي لعيادتك.'
            ], 403);
        }

        // Check if doctor belongs to this clinic
        $doctor = ClinicStaff::where('id', $clinicStaffId)->where('clinic_id', $user->clinic_id)->first();
        if (!$doctor) {
            return response()->json([
                'success' => false,
                'message' => 'الطبيب المعالج المحدد غير موجود أو لا ينتمي لعيادتك.'
            ], 403);
        }

        // Check if patient belongs to this clinic
        $patient = Patient::where('id', $patientId)->where('clinic_id', $user->clinic_id)->first();
        if (!$patient) {
            return response()->json([
                'success' => false,
                'message' => 'المريض المحدد غير موجود أو لا ينتمي لعيادتك.'
            ], 403);
        }

        // Format times to H:i:s
        $formattedStart = date('H:i:s', strtotime($startTime));
        $formattedEnd = date('H:i:s', strtotime($endTime));

        // Prevent double booking of confirmed or pending appointments
        // Overlap Condition: start_time < input_end_time AND end_time > input_start_time
        $hasOverlap = Appointment::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where(function ($query) use ($formattedStart, $formattedEnd) {
                $query->where('start_time', '<', $formattedEnd)
                      ->where('end_time', '>', $formattedStart);
            })
            ->exists();

        if ($hasOverlap) {
            return response()->json([
                'success' => false,
                'message' => 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.'
            ], 422);
        }

        // Create the appointment
        $appointment = Appointment::create([
            'clinic_id' => $user->clinic_id,
            'branch_id' => $branchId,
            'patient_id' => $patientId,
            'clinic_staff_id' => $clinicStaffId,
            'appointment_date' => $date,
            'start_time' => $formattedStart,
            'end_time' => $formattedEnd,
            'status' => 'confirmed',
            'notes' => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            'data' => $appointment
        ], 201);
    }

    /**
     * List appointments for the current clinic.
     *
     * GET /api/v1/appointments
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Patient) {
            // A patient may only ever see THEIR OWN appointments — never
            // the clinic's full list, which would leak every other
            // patient's name, doctor and appointment time. We also resolve
            // the correct joined-clinic context in case this is a Workspace
            // patient who has switched clinics client-side (see
            // ResolvesActingClinicContext for why $user->clinic_id alone
            // isn't enough here).
            $actingPatient = $this->resolveActingPatient($request, $user);

            $query = Appointment::where('clinic_id', $actingPatient->clinic_id)
                ->where('patient_id', $actingPatient->id)
                ->with(['branch', 'doctor']);
        } elseif ($user instanceof ClinicStaff) {
            $query = Appointment::where('clinic_id', $user->clinic_id)
                ->with(['branch', 'doctor', 'patient']);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء.'
            ], 403);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('clinic_staff_id')) {
            $query->where('clinic_staff_id', $request->clinic_staff_id);
        }

        if ($request->filled('date')) {
            $query->where('appointment_date', $request->date);
        }

        $appointments = $query->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $appointments->items(),
            'pagination' => [
                'total' => $appointments->total(),
                'per_page' => $appointments->perPage(),
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage()
            ]
        ]);
    }
}
