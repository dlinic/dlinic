<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ScheduleController extends Controller
{
    use ResolvesActingClinicContext;

    /**
     * Check if the authenticated user has schedule management permission.
     */
    protected function checkSchedulePermission(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء. يرجى تسجيل الدخول.'
            ], 401);
        }

        // Managing schedules/exceptions is a staff-only action. A Patient
        // has neither staff_type nor hasPermission(), so without this check
        // a patient token hitting this endpoint would crash with a fatal
        // error instead of a clean 403.
        if (!($user instanceof ClinicStaff)) {
            return response()->json([
                'success' => false,
                'message' => 'إدارة الجداول والاستثناءات متاحة فقط لطاقم العيادة.'
            ], 403);
        }

        if ($user->staff_type === 'doctor') {
            return null; // Doctor always has access
        }

        if ($user->hasPermission('manage_branch_schedule')) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'ليس لديك صلاحية لإدارة جداول الفروع والاستثناءات.'
        ], 403);
    }

    /**
     * Validate that the branch belongs to the user's clinic.
     */
    protected function checkBranchClinic(int $branchId, int $clinicId): bool
    {
        return Branch::where('id', $branchId)->where('clinic_id', $clinicId)->exists();
    }

    /**
     * Save weekly schedule for a branch/doctor (with multiple shifts support).
     * 
     * POST /api/v1/schedules
     */
    public function storeSchedule(Request $request): JsonResponse
    {
        if ($errorResponse = $this->checkSchedulePermission($request)) {
            return $errorResponse;
        }

        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
            'schedules' => 'required|array',
            'schedules.*.day_of_week' => 'required|integer|min:0|max:6',
            'schedules.*.shifts' => 'required|array|min:1',
            'schedules.*.shifts.*.start_time' => 'required|date_format:H:i',
            'schedules.*.shifts.*.end_time' => 'required|date_format:H:i|after:schedules.*.shifts.*.start_time',
            'schedules.*.shifts.*.slot_duration' => 'required|integer|min:1',
            'schedules.*.shifts.*.is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الطلب غير صالحة.',
                'errors' => $validator->errors()
            ], 422);
        }

        $branchId = (int)$request->branch_id;
        $clinicStaffId = $request->clinic_staff_id ? (int)$request->clinic_staff_id : null;

        // Check if branch belongs to this clinic
        if (!$this->checkBranchClinic($branchId, $user->clinic_id)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.'
            ], 403);
        }

        // Check if doctor belongs to this clinic (if provided)
        if ($clinicStaffId) {
            $staffExists = ClinicStaff::where('id', $clinicStaffId)
                ->where('clinic_id', $user->clinic_id)
                ->exists();
            if (!$staffExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطبيب المحدد لا ينتمي لهذه العيادة.'
                ], 403);
            }
        }

        // Validate shift overlaps per day
        foreach ($request->schedules as $dayData) {
            $shifts = $dayData['shifts'];
            // Sort shifts by start_time
            usort($shifts, function ($a, $b) {
                return strcmp($a['start_time'], $b['start_time']);
            });

            for ($i = 0; $i < count($shifts) - 1; $i++) {
                $currentEnd = $shifts[$i]['end_time'];
                $nextStart = $shifts[$i+1]['start_time'];
                if (strcmp($nextStart, $currentEnd) < 0) {
                    return response()->json([
                        'success' => false,
                        'message' => "توجد فترات عمل متداخلة في اليوم رقم {$dayData['day_of_week']}. يرجى التحقق من أوقات الورديات."
                    ], 422);
                }
            }
        }

        // Database transaction to update schedules
        DB::transaction(function () use ($branchId, $clinicStaffId, $request) {
            // Delete existing schedules for this branch and staff combo
            Schedule::where('branch_id', $branchId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->delete();

            foreach ($request->schedules as $dayData) {
                $dayOfWeek = (int)$dayData['day_of_week'];
                foreach ($dayData['shifts'] as $shift) {
                    Schedule::create([
                        'branch_id' => $branchId,
                        'clinic_staff_id' => $clinicStaffId,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => date('H:i:s', strtotime($shift['start_time'])),
                        'end_time' => date('H:i:s', strtotime($shift['end_time'])),
                        'slot_duration' => $shift['slot_duration'],
                        'is_active' => isset($shift['is_active']) ? (bool)$shift['is_active'] : true,
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ جدول الدوام الأسبوعي للفرع بنجاح.'
        ]);
    }

    /**
     * Get weekly schedule for a branch/doctor.
     * 
     * GET /api/v1/schedules
     */
    public function getSchedule(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $branchId = (int)$request->branch_id;
        $clinicStaffId = $request->clinic_staff_id ? (int)$request->clinic_staff_id : null;

        $actingClinicId = $this->resolveActingClinicId($request, $user);

        if (!$this->checkBranchClinic($branchId, $actingClinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.'
            ], 403);
        }

        $schedules = Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ]);
    }

    /**
     * Store or update a schedule exception (holiday/working hours override).
     * 
     * POST /api/v1/schedules/exceptions
     */
    public function storeException(Request $request): JsonResponse
    {
        if ($errorResponse = $this->checkSchedulePermission($request)) {
            return $errorResponse;
        }

        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
            'date' => 'required|date_format:Y-m-d',
            'is_closed' => 'required|boolean',
            'start_time' => 'required_if:is_closed,false|nullable|date_format:H:i',
            'end_time' => 'required_if:is_closed,false|nullable|date_format:H:i|after:start_time',
            'reason' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الطلب غير صالحة.',
                'errors' => $validator->errors()
            ], 422);
        }

        $branchId = (int)$request->branch_id;
        $clinicStaffId = $request->clinic_staff_id ? (int)$request->clinic_staff_id : null;
        $date = $request->date;

        if (!$this->checkBranchClinic($branchId, $user->clinic_id)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.'
            ], 403);
        }

        if ($clinicStaffId) {
            $staffExists = ClinicStaff::where('id', $clinicStaffId)
                ->where('clinic_id', $user->clinic_id)
                ->exists();
            if (!$staffExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'الطبيب المحدد لا ينتمي لهذه العيادة.'
                ], 403);
            }
        }

        $exception = ScheduleException::updateOrCreate(
            [
                'branch_id' => $branchId,
                'clinic_staff_id' => $clinicStaffId,
                'date' => $date,
            ],
            [
                'is_closed' => (bool)$request->is_closed,
                'start_time' => ($request->is_closed || !$request->start_time) ? null : date('H:i:s', strtotime($request->start_time)),
                'end_time' => ($request->is_closed || !$request->end_time) ? null : date('H:i:s', strtotime($request->end_time)),
                'reason' => $request->reason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ الاستثناء بنجاح.',
            'data' => $exception
        ]);
    }

    /**
     * List schedule exceptions.
     * 
     * GET /api/v1/schedules/exceptions
     */
    public function listExceptions(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $branchId = (int)$request->branch_id;
        $clinicStaffId = $request->clinic_staff_id ? (int)$request->clinic_staff_id : null;

        if (!$this->checkBranchClinic($branchId, $this->resolveActingClinicId($request, $user))) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.'
            ], 403);
        }

        $exceptions = ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $exceptions
        ]);
    }

    /**
     * Generate available slots for a specific date, branch, and doctor.
     * 
     * GET /api/v1/schedules/slots
     */
    public function generateSlots(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'required|integer|exists:clinic_staff,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $branchId = (int)$request->branch_id;
        $clinicStaffId = (int)$request->clinic_staff_id;
        $date = $request->date;

        if (!$this->checkBranchClinic($branchId, $this->resolveActingClinicId($request, $user))) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.'
            ], 403);
        }

        $dayOfWeek = (int)date('w', strtotime($date)); // 0 = Sunday ... 6 = Saturday

        // 1. Check for specific doctor exception override on this date
        $exception = ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->whereDate('date', $date)
            ->first();

        // 2. Fallback to branch-level exception override (if any)
        if (!$exception) {
            $exception = ScheduleException::where('branch_id', $branchId)
                ->whereNull('clinic_staff_id')
                ->whereDate('date', $date)
                ->first();
        }

        $workingShifts = [];
        $defaultDuration = 30; // Default fallback duration in minutes

        if ($exception) {
            if ($exception->is_closed) {
                // Completely closed on this day
                return response()->json([
                    'success' => true,
                    'message' => 'الفرع أو الطبيب في إجازة أو مغلق في هذا اليوم.',
                    'data' => [
                        'morning' => [],
                        'evening' => []
                    ]
                ]);
            }

            // Exception is an override of working hours
            // Find base weekly schedule to inherit the slot duration, or fallback
            $baseSchedule = Schedule::where('branch_id', $branchId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->where('day_of_week', $dayOfWeek)
                ->first();

            if (!$baseSchedule) {
                $baseSchedule = Schedule::where('branch_id', $branchId)
                    ->whereNull('clinic_staff_id')
                    ->where('day_of_week', $dayOfWeek)
                    ->first();
            }

            $duration = $baseSchedule ? $baseSchedule->slot_duration : $defaultDuration;

            $workingShifts[] = (object)[
                'start_time' => $exception->start_time,
                'end_time' => $exception->end_time,
                'slot_duration' => $duration
            ];
        } else {
            // No exceptions. Fetch weekly schedule.
            // Check doctor-specific schedule
            $workingShifts = Schedule::where('branch_id', $branchId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_active', true)
                ->get();

            // Fallback to branch general schedule
            if ($workingShifts->isEmpty()) {
                $workingShifts = Schedule::where('branch_id', $branchId)
                    ->whereNull('clinic_staff_id')
                    ->where('day_of_week', $dayOfWeek)
                    ->where('is_active', true)
                    ->get();
            }
        }

        if (count($workingShifts) === 0) {
            return response()->json([
                'success' => true,
                'message' => 'لا توجد ساعات عمل مجدولة في هذا اليوم.',
                'data' => [
                    'morning' => [],
                    'evening' => []
                ]
            ]);
        }

        $morningSlots = [];
        $eveningSlots = [];

        // Fetch existing confirmed or pending appointments for overlap checks
        $existingAppointments = Appointment::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', ['confirmed', 'pending'])
            ->get(['start_time', 'end_time']);

        foreach ($workingShifts as $shift) {
            $startTimeStr = $shift->start_time;
            $endTimeStr = $shift->end_time;
            $duration = (int)$shift->slot_duration;

            $currentStart = Carbon::parse($date . ' ' . $startTimeStr);
            $shiftEnd = Carbon::parse($date . ' ' . $endTimeStr);

            while ($currentStart->copy()->addMinutes($duration)->lte($shiftEnd)) {
                $slotStartStr = $currentStart->format('H:i:s');
                $nextStart = $currentStart->copy()->addMinutes($duration);
                $slotEndStr = $nextStart->format('H:i:s');

                // Check overlap with existing appointments
                // Condition: startA < endB AND endA > startB
                $isBooked = $existingAppointments->contains(function ($app) use ($slotStartStr, $slotEndStr) {
                    return strcmp($app->start_time, $slotEndStr) < 0 
                        && strcmp($app->end_time, $slotStartStr) > 0;
                });

                $timeLabel = $this->formatTimeToArabic($slotStartStr);

                $slotData = [
                    'time' => $timeLabel,
                    'start_time' => $slotStartStr,
                    'end_time' => $slotEndStr,
                    'is_available' => !$isBooked,
                    'status' => $isBooked ? 'booked' : 'available'
                ];

                // Dividing line: 13:00:00 (1:00 PM)
                if (strcmp($slotStartStr, '13:00:00') < 0) {
                    $morningSlots[] = $slotData;
                } else {
                    $eveningSlots[] = $slotData;
                }

                $currentStart = $nextStart;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'morning' => $morningSlots,
                'evening' => $eveningSlots
            ]
        ]);
    }

    /**
     * Helper to format time to Arabic with AM/PM indicators.
     */
    protected function formatTimeToArabic(string $timeString): string
    {
        $time = Carbon::parse($timeString);
        $hour = $time->format('g:i');
        $suffix = $time->format('A') === 'AM' ? 'ص' : 'م';
        return $hour . ' ' . $suffix;
    }
}