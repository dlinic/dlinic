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
     * الوقت الفاصل بين فترة الصباح والمساء.
     * أي slot يبدأ من هذا الوقت أو بعده يُعتبر مسائياً.
     */
    private const EVENING_CUTOFF = '13:00:00';

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * تحقق من أن الفرع ينتمي للعيادة المطلوبة.
     */
    protected function checkBranchClinic(int $branchId, int $clinicId): bool
    {
        return Branch::where('id', $branchId)
            ->where('clinic_id', $clinicId)
            ->exists();
    }

    /**
     * استخراج clinic_id من المستخدم الحالي (Staff أو Patient).
     * يُستخدم في عمليات القراءة المفتوحة لكل المصادَق عليهم.
     */
    protected function resolveClinicId(Request $request): ?int
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        // Staff → clinic_id مباشرة
        if ($user instanceof ClinicStaff) {
            return (int) $user->clinic_id;
        }

        // Patient أو غيره → نستخدم الـ ResolvesActingClinicContext
        return $this->resolveActingClinicId($request, $user);
    }

    /**
     * تحديد معرف الطبيب المعالج للعيادة.
     * بما أن النظام مخصص لعيادات فردية (طبيب واحد Solo Clinic):
     * 1. إذا تم إرساله صراحة، يتم اعتماده بعد التحقق.
     * 2. إذا كان المستخدم المسجل دخوله دكتور، يُعتمد حسابه مباشرة.
     * 3. إذا كان سكرتيرة / تمريض أو مريض، يتم جلب طبيب العيادة الوحيد تلقائياً.
     */
    protected function resolveDoctorStaffId(Request $request, int $clinicId, ?int $explicitStaffId = null): ?int
    {
        if ($explicitStaffId) {
            return $explicitStaffId;
        }

        $user = $request->user();
        if ($user instanceof ClinicStaff && strtolower($user->staff_type) === 'doctor') {
            return (int) $user->id;
        }

        // جلب طبيب العيادة تلقائياً
        $doctor = ClinicStaff::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
            ->orderByDesc('is_active')
            ->first();

        return $doctor ? (int) $doctor->id : null;
    }

    // -------------------------------------------------------------------------
    // Schedules
    // -------------------------------------------------------------------------

    /**
     * حفظ الجدول الأسبوعي لفرع/طبيب (يدعم شيفتات متعددة).
     *
     * POST /api/v1/schedules
     *
     * ملاحظة: تعمل الـ route تحت middleware `staff.permission:manage_branch_schedule`
     * لذا لا حاجة لفحص الصلاحية يدوياً هنا.
     */
    public function storeSchedule(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id'                              => 'required|integer|exists:branches,id',
            'clinic_staff_id'                        => 'nullable|integer|exists:clinic_staff,id',
            'schedules'                              => 'required|array',
            'schedules.*.day_of_week'                => [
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
            'schedules.*.shifts'                     => 'required|array|min:1',
            'schedules.*.shifts.*.start_time'        => 'required|date_format:H:i',
            'schedules.*.shifts.*.end_time'          => 'required|date_format:H:i|after:schedules.*.shifts.*.start_time',
            'schedules.*.shifts.*.slot_duration'     => 'required|integer|min:1',
            'schedules.*.shifts.*.is_active'         => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الطلب غير صالحة.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId      = (int) $request->branch_id;
        $clinicStaffId = $this->resolveDoctorStaffId(
            $request, 
            (int) $user->clinic_id, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$this->checkBranchClinic($branchId, $user->clinic_id)) {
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

        // توحيد تمثيل الأيام داخل الطلب إلى اسم اليوم النصي بالإنجليزية (sunday, monday, ...)
        $normalizedSchedules = [];
        foreach ($request->schedules as $dayData) {
            $dayName = $this->parseDayToName($dayData['day_of_week']);
            $dayData['day_of_week'] = $dayName;
            $normalizedSchedules[] = $dayData;
        }

        // تحقق من عدم تداخل الشيفتات في نفس اليوم
        foreach ($normalizedSchedules as $dayData) {
            if ($error = $this->detectShiftOverlap($dayData)) {
                return $error;
            }
        }

        // الأيام الموجودة في الطلب الجديد كـ أسماء نصية
        $incomingDays = collect($normalizedSchedules)->pluck('day_of_week')->unique()->all();

        // الأيام الحالية في الجدول القديم
        $existingDays = Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->pluck('day_of_week')
            ->unique()
            ->all();

        // الأيام التي ستُحذف من الجدول
        $removedDays = array_diff($existingDays, $incomingDays);

        // رفض الطلب لو في حجوزات مستقبلية على الأيام المحذوفة
        if (!empty($removedDays)) {
            $removedDayNumbers = array_map(fn($d) => $this->dayNameToNumber0to6($d), $removedDays);

            $conflictCount = Appointment::where('branch_id', $branchId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->where('appointment_date', '>=', now()->toDateString())
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->whereRaw('DAYOFWEEK(appointment_date) - 1 IN (' . implode(',', $removedDayNumbers) . ')')
                ->count();

            if ($conflictCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "لا يمكن إزالة أيام من الجدول، يوجد {$conflictCount} موعد مستقبلي على الأيام المحذوفة. يرجى إلغاء تلك المواعيد أولاً.",
                ], 422);
            }
        }

        DB::transaction(function () use ($branchId, $clinicStaffId, $normalizedSchedules) {
            Schedule::where('branch_id', $branchId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->delete();

            foreach ($normalizedSchedules as $dayData) {
                $dayOfWeek = (string) $dayData['day_of_week'];
                foreach ($dayData['shifts'] as $shift) {
                    Schedule::create([
                        'branch_id'      => $branchId,
                        'clinic_staff_id' => $clinicStaffId,
                        'day_of_week'    => $dayOfWeek,
                        'start_time'     => date('H:i:s', strtotime($shift['start_time'])),
                        'end_time'       => date('H:i:s', strtotime($shift['end_time'])),
                        'slot_duration'  => $shift['slot_duration'],
                        'is_active'      => isset($shift['is_active']) ? (bool) $shift['is_active'] : true,
                    ]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ جدول الدوام الأسبوعي للفرع بنجاح.',
        ]);
    }

    /**
     * جلب الجدول الأسبوعي لفرع/طبيب.
     *
     * GET /api/v1/schedules
     */
    public function getSchedule(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id'      => 'required|integer|exists:branches,id',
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
        $clinicStaffId = $this->resolveDoctorStaffId(
            $request, 
            (int) $clinicId, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$clinicId || !$this->checkBranchClinic($branchId, $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $schedules = Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $schedules,
        ]);
    }

    // -------------------------------------------------------------------------
    // Exceptions
    // -------------------------------------------------------------------------

    /**
     * إضافة أو تعديل استثناء (إجازة / تعديل يوم معيّن).
     *
     * POST /api/v1/schedules/exceptions
     *
     * ملاحظة: تعمل الـ route تحت middleware `staff.permission:manage_branch_schedule`.
     */
    public function storeException(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'branch_id'      => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
            'date'           => 'required|date_format:Y-m-d|after_or_equal:today',
            'is_closed'      => 'required|boolean',
            'start_time'     => 'required_if:is_closed,false|nullable|date_format:H:i',
            'end_time'       => 'required_if:is_closed,false|nullable|date_format:H:i|after:start_time',
            'reason'         => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الطلب غير صالحة.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId      = (int) $request->branch_id;
        $clinicStaffId = $this->resolveDoctorStaffId(
            $request, 
            (int) $user->clinic_id, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$this->checkBranchClinic($branchId, $user->clinic_id)) {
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

        $exception = ScheduleException::updateOrCreate(
            [
                'branch_id'      => $branchId,
                'clinic_staff_id' => $clinicStaffId,
                'date'           => $request->date,
            ],
            [
                'is_closed'  => (bool) $request->is_closed,
                'start_time' => ($request->is_closed || !$request->start_time) ? null : date('H:i:s', strtotime($request->start_time)),
                'end_time'   => ($request->is_closed || !$request->end_time) ? null : date('H:i:s', strtotime($request->end_time)),
                'reason'     => $request->reason,
            ]
        );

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
            'branch_id'      => 'required|integer|exists:branches,id',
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
        $clinicStaffId = $this->resolveDoctorStaffId(
            $request, 
            (int) $clinicId, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$clinicId || !$this->checkBranchClinic($branchId, $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $exceptions = ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $exceptions,
        ]);
    }

    // -------------------------------------------------------------------------
    // Slots
    // -------------------------------------------------------------------------

    /**
     * توليد الـ Slots المتاحة ليوم معيّن لفرع وطبيب.
     *
     * GET /api/v1/schedules/slots
     */
    public function generateSlots(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id'       => 'required|integer|exists:branches,id',
            'clinic_staff_id' => 'nullable|integer|exists:clinic_staff,id',
            'date'            => 'required|date_format:Y-m-d|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $branchId      = (int) $request->branch_id;
        $clinicId      = $this->resolveClinicId($request);
        $clinicStaffId = $this->resolveDoctorStaffId(
            $request, 
            (int) $clinicId, 
            $request->clinic_staff_id ? (int) $request->clinic_staff_id : null
        );

        if (!$clinicStaffId) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على طبيب مسجل لهذه العيادة لتوليد المواعيد.',
            ], 422);
        }

        if (!$clinicId || !$this->checkBranchClinic($branchId, $clinicId)) {
            return response()->json([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي لهذه العيادة.',
            ], 403);
        }

        $date          = $request->date;
        $workingShifts = $this->resolveWorkingShifts($branchId, $clinicStaffId, $date);

        if ($workingShifts === null) {
            // يوم إجازة أو إغلاق كامل
            return response()->json([
                'success' => true,
                'message' => 'الفرع أو الطبيب في إجازة أو مغلق في هذا اليوم.',
                'data'    => ['morning' => [], 'evening' => []],
            ]);
        }

        if (empty($workingShifts)) {
            return response()->json([
                'success' => true,
                'message' => 'لا توجد ساعات عمل مجدولة في هذا اليوم.',
                'data'    => ['morning' => [], 'evening' => []],
            ]);
        }

        [$morningSlots, $eveningSlots] = $this->buildSlots($workingShifts, $branchId, $clinicStaffId, $date);

        return response()->json([
            'success' => true,
            'data'    => [
                'morning' => $morningSlots,
                'evening' => $eveningSlots,
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    /**
     * يحدد الشيفتات الفعلية لليوم المطلوب مع مراعاة الاستثناءات.
     *
     * يُرجع:
     * - null  → يوم مغلق (إجازة كاملة)
     * - []    → لا يوجد جدول أصلاً لهذا اليوم
     * - array → قائمة الشيفتات النشطة
     */
    private function resolveWorkingShifts(int $branchId, int $clinicStaffId, string $date): ?array
    {
        $dayName = strtolower(date('l', strtotime($date))); // 'sunday', 'monday', ...

        // 1. استثناء خاص بالطبيب في هذا التاريخ
        $exception = ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->whereDate('date', $date)
            ->first();

        // 2. استثناء على مستوى الفرع كاملاً (بدون طبيب محدد)
        $exception ??= ScheduleException::where('branch_id', $branchId)
            ->whereNull('clinic_staff_id')
            ->whereDate('date', $date)
            ->first();

        if ($exception) {
            // إغلاق كامل
            if ($exception->is_closed) {
                return null;
            }

            // الاستثناء يحدد أوقات بديلة — نجلب slot_duration من الشيفت الأقرب لبداية الاستثناء
            $duration = $this->findClosestSlotDuration($branchId, $clinicStaffId, $dayName, $exception->start_time);

            return [(object) [
                'start_time'    => $exception->start_time,
                'end_time'      => $exception->end_time,
                'slot_duration' => $duration,
            ]];
        }

        // 3. لا استثناء — جدول الطبيب الأسبوعي
        $shifts = Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->get()
            ->toArray();

        // 4. Fallback لجدول الفرع العام
        if (empty($shifts)) {
            $shifts = Schedule::where('branch_id', $branchId)
                ->whereNull('clinic_staff_id')
                ->where('day_of_week', $dayName)
                ->where('is_active', true)
                ->get()
                ->toArray();
        }

        return $shifts;
    }

    /**
     * يجلب slot_duration من الشيفت الأقرب لوقت بداية الاستثناء.
     * الأقربية = أصغر فرق زمني مطلق بين start_time الشيفت و$targetTime.
     */
    private function findClosestSlotDuration(int $branchId, int $clinicStaffId, string $dayName, ?string $targetTime): int
    {
        $defaultDuration = 30;

        $schedules = Schedule::where('branch_id', $branchId)
            ->where('day_of_week', $dayName)
            ->where(function ($q) use ($clinicStaffId) {
                $q->where('clinic_staff_id', $clinicStaffId)
                  ->orWhereNull('clinic_staff_id');
            })
            ->orderByRaw('clinic_staff_id IS NULL ASC') // الطبيب يُفضَّل على الفرع العام
            ->get();

        if ($schedules->isEmpty()) {
            return $defaultDuration;
        }

        if (!$targetTime) {
            return (int) $schedules->first()->slot_duration;
        }

        $targetMinutes = $this->timeToMinutes($targetTime);

        return (int) $schedules->sortBy(function ($s) use ($targetMinutes) {
            return abs($this->timeToMinutes($s->start_time) - $targetMinutes);
        })->first()->slot_duration;
    }

    /**
     * يحوّل وقت HH:MM أو HH:MM:SS لعدد دقائق منذ منتصف الليل.
     */
    private function timeToMinutes(string $time): int
    {
        [$h, $m] = explode(':', $time);
        return ((int) $h) * 60 + ((int) $m);
    }

    /**
     * يبني قائمة الـ Slots مقسّمة لصباح ومساء.
     * فحص التعارض يتم في DB لكل Slot (بدل جلب الكل في RAM).
     *
     * @return array{0: array, 1: array}  [morningSlots, eveningSlots]
     */
    private function buildSlots(array $shifts, int $branchId, int $clinicStaffId, string $date): array
    {
        $morningSlots = [];
        $eveningSlots = [];

        foreach ($shifts as $shift) {
            $shift        = (object) $shift;
            $currentStart = Carbon::parse("{$date} {$shift->start_time}");
            $shiftEnd     = Carbon::parse("{$date} {$shift->end_time}");
            $duration     = (int) $shift->slot_duration;

            while ($currentStart->copy()->addMinutes($duration)->lte($shiftEnd)) {
                $slotStart = $currentStart->format('H:i:s');
                $slotEnd   = $currentStart->copy()->addMinutes($duration)->format('H:i:s');

                $isBooked = Appointment::where('branch_id', $branchId)
                    ->where('clinic_staff_id', $clinicStaffId)
                    ->whereDate('appointment_date', $date)
                    ->whereIn('status', ['confirmed', 'pending'])
                    ->where('start_time', '<', $slotEnd)
                    ->where('end_time', '>', $slotStart)
                    ->exists();

                $slotData = [
                    'time'        => $this->formatTimeToArabic($slotStart),
                    'start_time'  => $slotStart,
                    'end_time'    => $slotEnd,
                    'is_available' => !$isBooked,
                    'status'      => $isBooked ? 'booked' : 'available',
                ];

                if ($slotStart < self::EVENING_CUTOFF) {
                    $morningSlots[] = $slotData;
                } else {
                    $eveningSlots[] = $slotData;
                }

                $currentStart->addMinutes($duration);
            }
        }

        return [$morningSlots, $eveningSlots];
    }

    /**
     * يتحقق من عدم تداخل الشيفتات في يوم واحد.
     * يُرجع JsonResponse بالخطأ، أو null لو لا يوجد تداخل.
     */
    private function detectShiftOverlap(array $dayData): ?JsonResponse
    {
        $shifts = $dayData['shifts'];
        usort($shifts, fn($a, $b) => strcmp($a['start_time'], $b['start_time']));

        for ($i = 0; $i < count($shifts) - 1; $i++) {
            if ($shifts[$i + 1]['start_time'] < $shifts[$i]['end_time']) {
                $day = $dayData['day_of_week'];
                return response()->json([
                    'success' => false,
                    'message' => "توجد فترات عمل متداخلة في يوم {$day}. يرجى التحقق من أوقات الورديات.",
                ], 422);
            }
        }

        return null;
    }

    /**
     * تحويل إدخال اليوم (سواء كان اسماً أو رقماً 1-7 أو 0-6) إلى اسم اليوم النصي بالإنجليزية.
     * مثال: 0 أو 1 -> 'sunday', 'monday' -> 'monday'
     */
    protected function parseDayToName(string|int $day): string
    {
        $numToName = [
            0 => 'sunday',
            1 => 'monday',
            2 => 'tuesday',
            3 => 'wednesday',
            4 => 'thursday',
            5 => 'friday',
            6 => 'saturday',
        ];

        if (is_numeric($day)) {
            $num = (int)$day;
            // لو باعت 1-7: 1 = Sunday ... 7 = Saturday
            if ($num >= 1 && $num <= 7) {
                return $numToName[$num - 1] ?? 'sunday';
            }
            // لو باعت 0-6: 0 = Sunday ... 6 = Saturday
            return $numToName[$num] ?? 'sunday';
        }

        $cleaned = strtolower(trim((string)$day));
        $validDays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

        return in_array($cleaned, $validDays, true) ? $cleaned : 'sunday';
    }

    /**
     * تحويل اسم اليوم النصي إلى رقم 0-6 لحسابات DAYOFWEEK في MySQL.
     * 0 = Sunday ... 6 = Saturday
     */
    protected function dayNameToNumber0to6(string $dayName): int
    {
        $map = [
            'sunday'    => 0,
            'monday'    => 1,
            'tuesday'   => 2,
            'wednesday' => 3,
            'thursday'  => 4,
            'friday'    => 5,
            'saturday'  => 6,
        ];

        return $map[strtolower(trim($dayName))] ?? 0;
    }

    /**
     * يحوّل وقت HH:MM:SS لتنسيق عربي مع ص/م.
     */
    protected function formatTimeToArabic(string $timeString): string
    {
        $time   = Carbon::parse($timeString);
        $hour   = $time->format('g:i');
        $suffix = $time->format('A') === 'AM' ? 'ص' : 'م';
        return "{$hour} {$suffix}";
    }
}