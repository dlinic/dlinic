<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Resources\Api\ScheduleResource;
use App\Models\ClinicStaff;
use App\Services\Schedule\ScheduleManagementService;
use App\Services\Schedule\SlotGenerationService;
use Modules\Appointment\Http\Requests\GenerateSlotsRequest;
use Modules\Appointment\Http\Requests\GetScheduleRequest;
use Modules\Appointment\Http\Requests\StoreScheduleExceptionRequest;
use Modules\Appointment\Http\Requests\StoreScheduleRequest;
use Modules\Appointment\Http\Resources\ScheduleExceptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    public function storeSchedule(StoreScheduleRequest $request): JsonResponse
    {
        $user = $request->user();

        $branchId      = (int) $request->validated('branch_id');
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $user->clinic_id, 
            $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null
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

        $result = $this->scheduleService->storeSchedule($branchId, $clinicStaffId, $request->validated('schedules'));

        return response()->json($result, $result['status_code'] ?? 200);
    }

    /**
     * جلب الجدول الأسبوعي لفرع/طبيب.
     *
     * GET /api/v1/schedules
     */
    public function getSchedule(GetScheduleRequest $request): JsonResponse
    {
        $user          = $request->user();
        $branchId      = (int) $request->validated('branch_id');
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $clinicId, 
            $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null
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
            'data'    => ScheduleResource::collection($schedules),
        ]);
    }

    /**
     * إضافة أو تعديل استثناء (إجازة / تعديل يوم معيّن).
     *
     * POST /api/v1/schedules/exceptions
     */
    public function storeException(StoreScheduleExceptionRequest $request): JsonResponse
    {
        $user = $request->user();

        $branchId      = (int) $request->validated('branch_id');
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $user->clinic_id, 
            $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null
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

        $exception = $this->scheduleService->storeException($branchId, $clinicStaffId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ الاستثناء بنجاح.',
            'data'    => new ScheduleExceptionResource($exception),
        ]);
    }

    /**
     * جلب قائمة الاستثناءات لفرع/طبيب.
     *
     * GET /api/v1/schedules/exceptions
     */
    public function listExceptions(GetScheduleRequest $request): JsonResponse
    {
        $user          = $request->user();
        $branchId      = (int) $request->validated('branch_id');
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $user, 
            (int) $clinicId, 
            $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null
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
            'data'    => ScheduleExceptionResource::collection($exceptions),
        ]);
    }

    /**
     * توليد الـ Slots المتاحة ليوم معيّن لفرع وطبيب.
     *
     * GET /api/v1/schedules/slots
     */
    public function generateSlots(GenerateSlotsRequest $request): JsonResponse
    {
        $branchId      = (int) $request->validated('branch_id');
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $request->user(), 
            (int) $clinicId, 
            $request->validated('clinic_staff_id') ? (int) $request->validated('clinic_staff_id') : null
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

        $result = $this->slotService->generateSlots($branchId, $clinicStaffId, $request->validated('date'));

        return response()->json($result);
    }
}
