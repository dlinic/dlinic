<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Appointment\Http\Resources\ScheduleResource;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Appointment\Services\ScheduleManagementService;
use Modules\Appointment\Services\SlotGenerationService;
use Carbon\Carbon;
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
     * حذف استثناء جدول المواعيد.
     *
     * DELETE /api/v1/schedules/exceptions/{id}
     */
    public function destroyException(Request $request, int $id): JsonResponse
    {
        $clinicId = $this->resolveClinicId($request);
        $exception = ScheduleException::where('id', $id)
            ->when($clinicId, function ($q) use ($clinicId) {
                $q->where(function ($sub) use ($clinicId) {
                    $sub->where('clinic_id', $clinicId)
                        ->orWhereHas('branch', fn ($b) => $b->where('clinic_id', $clinicId));
                });
            })
            ->first();

        if (!$exception) {
            return response()->json([
                'success' => false,
                'message' => 'الاستثناء غير موجود أو لا تملك صلاحية حذفه.',
            ], 404);
        }

        $exception->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الاستثناء بنجاح.',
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

        $consultationType = (string) ($request->validated('consultation_type') ?? $request->input('consultation_type', 'in_clinic'));
        $result = $this->slotService->generateSlots($branchId, $clinicStaffId, $request->validated('date'), (int) $clinicId, $consultationType);

        $status = (isset($result['success']) && !$result['success']) ? 422 : 200;

        return response()->json($result, $status);
    }

    /**
     * جلب أيام التقويم المتاحة للحجز للمريض بناءً على مواعيد الطبيب ونافذة الحجز المسبق.
     *
     * GET /api/v1/schedules/calendar-days
     */
    public function getCalendarDays(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id'         => ['nullable', 'integer', 'exists:branches,id'],
            'clinic_staff_id'   => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'days_count'        => ['nullable', 'integer', 'min:1', 'max:90'],
            'consultation_type' => ['nullable', 'string', 'in:in_clinic,video_call,online,video'],
        ]);

        $clinicId      = $this->resolveClinicId($request);
        $rawBranchId   = $request->input('branch_id') ?: $request->input('branch');
        $branchId      = (int) ($rawBranchId ?: \Modules\Clinic\Models\Branch::where('clinic_id', $clinicId)->where('status', 'active')->value('id') ?: \Modules\Clinic\Models\Branch::where('clinic_id', $clinicId)->value('id'));
        $clinicStaffId = $this->scheduleService->resolveDoctorStaffId(
            $request->user(), 
            (int) $clinicId, 
            $request->input('clinic_staff_id') ? (int) $request->input('clinic_staff_id') : null
        );

        if (!$clinicId || !$branchId || !$this->scheduleService->checkBranchClinic($branchId, (int) $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد غير متاح أو لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;

        $totalDays = $request->input('days_count') ? (int) $request->input('days_count') : ($bookingWindowDays ?? 30);

        $consultationType = (string) $request->input('consultation_type', 'in_clinic');
        $isVideo = in_array($consultationType, ['video_call', 'video', 'online'], true);

        if ($isVideo && \Illuminate\Support\Facades\Schema::hasTable('video_calls_schedules')) {
            $videoQuery = \Illuminate\Support\Facades\DB::table('video_calls_schedules')
                ->where('clinic_id', $clinicId)
                ->where('is_active', true);

            if ($clinicStaffId) {
                $hasDocSched = (clone $videoQuery)->where('clinic_staff_id', $clinicStaffId)->exists();
                if ($hasDocSched) {
                    $videoQuery->where('clinic_staff_id', $clinicStaffId);
                }
            }

            $activeDays = $videoQuery
                ->pluck('day_of_week')
                ->map(fn($d) => strtolower(trim((string)$d)))
                ->unique()
                ->values()
                ->toArray();
            $schedules = collect();
        } else {
            // Fetch active schedules for doctor
            $schedules = Schedule::where('branch_id', $branchId)
                ->where('is_active', true)
                ->when($clinicStaffId, function ($q) use ($clinicStaffId) {
                    $q->where(function ($sub) use ($clinicStaffId) {
                        $sub->where('clinic_staff_id', $clinicStaffId)->orWhereNull('clinic_staff_id');
                    });
                })
                ->get();

            $activeDays = $schedules->pluck('day_of_week')->map(fn($d) => strtolower(trim((string)$d)))->unique()->toArray();
        }

        $today = Carbon::today();
        $arabicDays = [
            'Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين',
            'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'
        ];
        $arabicMonths = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
        ];

        // Exceptions in range
        $startDate = $today->toDateString();
        $endDate = (clone $today)->addDays($totalDays)->toDateString();
        $exceptions = ScheduleException::where('branch_id', $branchId)
            ->when($clinicStaffId, fn($q) => $q->where(fn($sub) => $sub->where('clinic_staff_id', $clinicStaffId)->orWhereNull('clinic_staff_id')))
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->keyBy(fn($e) => is_string($e->date) ? $e->date : $e->date->format('Y-m-d'));

        $days = [];
        for ($i = 0; $i < $totalDays; $i++) {
            $curr = (clone $today)->addDays($i);
            $dateStr = $curr->format('Y-m-d');
            $dayEnglish = $curr->format('l');
            $dayArabic = $arabicDays[$dayEnglish] ?? $dayEnglish;
            $monthArabic = $arabicMonths[(int) $curr->format('n')] ?? $curr->format('M');

            $isWithinWindow = ($bookingWindowDays === null) || ($i <= $bookingWindowDays);

            $exception = $exceptions->get($dateStr);
            $isClosed = $exception ? (bool)$exception->is_closed : false;
            $isRegularWorkDay = in_array(strtolower($dayEnglish), $activeDays, true);

            $isWorkingDay = $exception ? (!$isClosed) : $isRegularWorkDay;
            $isAvailable = $isWithinWindow && $isWorkingDay;

            $statusText = '';
            if (!$isWithinWindow) {
                $statusText = 'خارج نافذة الحجز المسبق';
            } elseif ($isClosed) {
                $statusText = $exception->reason ?? 'إجازة استثنائية';
            } elseif (!$isRegularWorkDay) {
                $statusText = 'عطلة أسبوعية';
            } else {
                $statusText = 'متاح للحجز';
            }

            $dayShifts = $schedules->filter(fn($s) => strtolower($s->day_of_week) === strtolower($dayEnglish));

            $days[] = [
                'date'             => $dateStr,
                'day_name'         => $dayArabic,
                'day_number'       => $curr->format('d'),
                'month_name'       => $monthArabic,
                'label'            => ($i === 0) ? 'اليوم' : (($i === 1) ? 'غداً' : $dayArabic),
                'is_today'         => ($i === 0),
                'is_tomorrow'      => ($i === 1),
                'is_working_day'   => $isWorkingDay,
                'is_within_window' => $isWithinWindow,
                'is_available'     => $isAvailable,
                'status_text'      => $statusText,
                'shifts_count'     => $isWorkingDay ? max(1, $dayShifts->count()) : 0,
            ];
        }

        return response()->json([
            'success'             => true,
            'booking_mode'        => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
            'is_time_slot_enabled'=> $isTimeSlotEnabled,
            'booking_window_days' => $bookingWindowDays,
            'data'                => [
                'booking_mode'        => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
                'is_time_slot_enabled'=> $isTimeSlotEnabled,
                'booking_window_days' => $bookingWindowDays,
                'days'                => $days,
            ],
        ]);
    }
}
