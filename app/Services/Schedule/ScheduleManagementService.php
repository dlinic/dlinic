<?php

declare(strict_types=1);

namespace App\Services\Schedule;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleManagementService
{
    /**
     * تحقق من أن الفرع ينتمي للعيادة المطلوبة.
     */
    public function checkBranchClinic(int $branchId, int $clinicId): bool
    {
        return Branch::where('id', $branchId)
            ->where('clinic_id', $clinicId)
            ->exists();
    }

    /**
     * تحديد معرف الطبيب المعالج للعيادة.
     */
    public function resolveDoctorStaffId($user, int $clinicId, ?int $explicitStaffId = null): ?int
    {
        if ($explicitStaffId) {
            return $explicitStaffId;
        }

        if ($user instanceof ClinicStaff && strtolower($user->staff_type) === 'doctor') {
            return (int) $user->id;
        }

        $doctor = ClinicStaff::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
            ->orderByDesc('is_active')
            ->first();

        return $doctor ? (int) $doctor->id : null;
    }

    /**
     * حفظ الجدول الأسبوعي لفرع/طبيب.
     */
    public function storeSchedule(int $branchId, ?int $clinicStaffId, array $schedules): array
    {
        $normalizedSchedules = [];
        foreach ($schedules as $dayData) {
            $dayName = $this->parseDayToName($dayData['day_of_week']);
            $dayData['day_of_week'] = $dayName;
            $normalizedSchedules[] = $dayData;
        }

        foreach ($normalizedSchedules as $dayData) {
            $overlapError = $this->detectShiftOverlap($dayData);
            if ($overlapError) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => $overlapError,
                ];
            }
        }

        $incomingDays = collect($normalizedSchedules)->pluck('day_of_week')->unique()->all();

        $existingDays = Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->pluck('day_of_week')
            ->unique()
            ->all();

        $removedDays = array_diff($existingDays, $incomingDays);

        if (!empty($removedDays)) {
            $removedDayNumbers = array_map(fn($d) => $this->dayNameToNumber0to6($d), $removedDays);

            $conflictCount = Appointment::where('branch_id', $branchId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->where('appointment_date', '>=', now()->toDateString())
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->whereRaw('DAYOFWEEK(appointment_date) - 1 IN (' . implode(',', $removedDayNumbers) . ')')
                ->count();

            if ($conflictCount > 0) {
                return [
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => "لا يمكن إزالة أيام من الجدول، يوجد {$conflictCount} موعد مستقبلي على الأيام المحذوفة. يرجى إلغاء تلك المواعيد أولاً.",
                ];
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
                        'branch_id'       => $branchId,
                        'clinic_staff_id' => $clinicStaffId,
                        'day_of_week'     => $dayOfWeek,
                        'start_time'      => date('H:i:s', strtotime($shift['start_time'])),
                        'end_time'        => date('H:i:s', strtotime($shift['end_time'])),
                        'slot_duration'   => $shift['slot_duration'] ?? 30,
                        'capacity'        => isset($shift['capacity']) && $shift['capacity'] !== null ? (int) $shift['capacity'] : null,
                        'is_active'       => isset($shift['is_active']) ? (bool) $shift['is_active'] : true,
                    ]);
                }
            }
        });

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم حفظ جدول الدوام الأسبوعي للفرع بنجاح.',
        ];
    }

    /**
     * جلب الجدول الأسبوعي.
     */
    public function getSchedule(int $branchId, ?int $clinicStaffId): Collection
    {
        return Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * إضافة أو تعديل استثناء.
     */
    public function storeException(int $branchId, ?int $clinicStaffId, array $data): ScheduleException
    {
        return ScheduleException::updateOrCreate(
            [
                'branch_id'       => $branchId,
                'clinic_staff_id' => $clinicStaffId,
                'date'            => $data['date'],
            ],
            [
                'is_closed'  => (bool) $data['is_closed'],
                'start_time' => ($data['is_closed'] || empty($data['start_time'])) ? null : date('H:i:s', strtotime($data['start_time'])),
                'end_time'   => ($data['is_closed'] || empty($data['end_time'])) ? null : date('H:i:s', strtotime($data['end_time'])),
                'capacity'   => ($data['is_closed'] || !isset($data['capacity'])) ? null : (int) $data['capacity'],
                'reason'     => $data['reason'] ?? null,
            ]
        );
    }

    /**
     * جلب قائمة الاستثناءات لفرع وطبيب.
     */
    public function listExceptions(int $branchId, ?int $clinicStaffId): Collection
    {
        return ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->orderBy('date')
            ->get();
    }

    /**
     * فحص تداخل الشيفتات في يوم واحد.
     */
    public function detectShiftOverlap(array $dayData): ?string
    {
        $shifts = $dayData['shifts'];
        usort($shifts, fn($a, $b) => strcmp($a['start_time'], $b['start_time']));

        for ($i = 0; $i < count($shifts) - 1; $i++) {
            if ($shifts[$i + 1]['start_time'] < $shifts[$i]['end_time']) {
                $day = $dayData['day_of_week'];
                return "توجد فترات عمل متداخلة في يوم {$day}. يرجى التحقق من أوقات الورديات.";
            }
        }

        return null;
    }

    /**
     * تحويل إدخال اليوم إلى اسم اليوم النصي بالإنجليزية.
     */
    public function parseDayToName(string|int $day): string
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
            if ($num >= 1 && $num <= 7) {
                return $numToName[$num - 1] ?? 'sunday';
            }
            return $numToName[$num] ?? 'sunday';
        }

        $cleaned = strtolower(trim((string)$day));
        $validDays = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

        return in_array($cleaned, $validDays, true) ? $cleaned : 'sunday';
    }

    /**
     * تحويل اسم اليوم النصي إلى رقم 0-6.
     */
    public function dayNameToNumber0to6(string $dayName): int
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
}
