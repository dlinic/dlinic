<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\ClinicStaff;
use App\Services\Schedule\ScheduleManagementService;
use App\Services\Schedule\SlotGenerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ScheduleController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected ScheduleManagementService $scheduleService,
        protected SlotGenerationService $slotService
    ) {}

    /**
     * استخراج clinic_id من المستخدم الحالي (Staff أو Patient).
     */
    protected function resolveClinicId(Request $request): ?int
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        if ($user instanceof ClinicStaff) {
            return (int) $user->clinic_id;
        }

        return $this->resolveActingClinicId($request, $user);
    }

    /**
     * حفظ الجدول الأسبوعي لفرع/طبيب (يدعم شيفتات متعددة).
     *
     * POST /api/v1/schedules
     */
    public function storeSchedule(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id'                          => 'required|integer|exists:branches,id',
            'clinic_staff_id'                    => 'nullable|integer|exists:clinic_staff,id',
            'schedules'                          => 'required|array',
            'schedules.*.day_of_week'            => [
                'required',
                function ($attribute, $value, $fail) {
                    if (is_numeric($value)) {
                        $val = (int)$value;
                        if ($val < 0 || $val > 7) {
                            $fail('رقم اليوم غير صالح (اختر من 1 إلى 7 أو 0 إلى 6).');
                        }
                    } elseif (is_string($value)) {
                        $normalized = strtolower(trim($value));
                        $validDays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
                        if (!in_array($normalized, $validDays, true)) {
                            $fail('اسم اليوم غير صالح (مثال: sunday, monday, tuesday, wednesday, thursday, friday, saturday).');
                        }
                    } else {
                        $fail('حقل اليوم غير صالح.');
                    }
                }
            ],
            'schedules.*.shifts'                 => 'required|array|min:1',
            'schedules.*.shifts.*.start_time'    => 'required|date_format:H:i',
            'schedules.*.shifts.*.end_time'      => 'required|date_format:H:i|after:schedules.*.shifts.*.start_time',
            'schedules.*.shifts.*.slot_duration' => 'required|integer|min:1',
            'schedules.*.shifts.*.is_active'     => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الطلب غير صالحة.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId      = (int) $request->branch_id;
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $user->clinic_id, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$this->scheduleService->checkBranchClinic($branchId, (int) $user->clinic_id)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        if ($clinicStaffId && !ClinicStaff::where('id', $clinicStaffId)->where('clinic_id', $user->clinic_id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'الطبيب المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $result = $this->scheduleService->storeSchedule($branchId, $clinicStaffId, $request->schedules);

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * جلب الجدول الأسبوعي لفرع/طبيب.
     *
     * GET /api/v1/schedules
     */
    public function getSchedule(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id'       => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user          = $request->user();
        $branchId      = (int) $request->branch_id;
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $clinicId, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$clinicId || !$this->scheduleService->checkBranchClinic($branchId, (int) $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $schedules = $this->scheduleService->getSchedule($branchId, $clinicStaffId);

        return response()->json([
            'success' => true,
            'data'    => $schedules,
        ]);
    }

    /**
     * إضافة أو تعديل استثناء (إجازة / تعديل يوم معيّن).
     *
     * POST /api/v1/schedules/exceptions
     */
    public function storeException(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id'       => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
            'date'            => 'required|date_format:Y-m-d|after_or_equal:today',
            'is_closed'       => 'required|boolean',
            'start_time'      => 'required_if:is_closed,false|nullable|date_format:H:i',
            'end_time'        => 'required_if:is_closed,false|nullable|date_format:H:i|after:start_time',
            'reason'          => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الطلب غير صالحة.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId      = (int) $request->branch_id;
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $user->clinic_id, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$this->scheduleService->checkBranchClinic($branchId, (int) $user->clinic_id)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        if ($clinicStaffId && !ClinicStaff::where('id', $clinicStaffId)->where('clinic_id', $user->clinic_id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'الطبيب المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $exception = $this->scheduleService->storeException($branchId, $clinicStaffId, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ الاستثناء بنجاح.',
            'data'    => $exception,
        ]);
    }

    /**
     * جلب قائمة الاستثناءات لفرع/طبيب.
     *
     * GET /api/v1/schedules/exceptions
     */
    public function listExceptions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id'       => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user          = $request->user();
        $branchId      = (int) $request->branch_id;
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $clinicId, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$clinicId || !$this->scheduleService->checkBranchClinic($branchId, (int) $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $exceptions = $this->scheduleService->listExceptions($branchId, $clinicStaffId);

        return response()->json([
            'success' => true,
            'data'    => $exceptions,
        ]);
    }

    /**
     * توليد الـ Slots المتاحة ليوم معيّن لفرع وطبيب.
     *
     * GET /api/v1/schedules/slots
     */
    public function generateSlots(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id'         => 'required|integer|exists:branches,id',
            'clinic_staff_id'   => 'nullable|integer|exists:clinic_staff,id',
            'date'              => 'required|date_format:Y-m-d|after_or_equal:today',
            'consultation_type' => 'nullable|string|in:in_clinic,video_call,online,video',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId      = (int) $request->branch_id;
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $request->user(), 
            (int) $clinicId, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$clinicStaffId) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على طبيب مسجل لهذه العيادة لتوليد المواعيد.',
            ], 422);
        }

        if (!$clinicId || !$this->scheduleService->checkBranchClinic($branchId, (int) $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $consultationType = (string) $request->input('consultation_type', 'in_clinic');
        $result = $this->slotService->generateSlots($branchId, $clinicStaffId, $request->date, (int) $clinicId, $consultationType);

        return response()->json($result);
    }
}