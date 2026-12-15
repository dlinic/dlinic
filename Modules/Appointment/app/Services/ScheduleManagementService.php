<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            'message'     => __('تم حفظ جدول الدوام الأسبوعي للفرع بنجاح.'),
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
     * Store or update schedule exception and automatically handle affected appointments.
     */
    public function storeException(int $branchId, ?int $clinicStaffId, array $data): ScheduleException
    {
        $updateData = [
            'is_closed'  => (bool) $data['is_closed'],
            'start_time' => ($data['is_closed'] || empty($data['start_time'])) ? null : date('H:i:s', strtotime($data['start_time'])),
            'end_time'   => ($data['is_closed'] || empty($data['end_time'])) ? null : date('H:i:s', strtotime($data['end_time'])),
            'capacity'   => ($data['is_closed'] || !isset($data['capacity'])) ? null : (int) $data['capacity'],
            'reason'     => $data['reason'] ?? null,
        ];

        if (array_key_exists('reason_en', $data)) {
            $updateData['reason_en'] = \App\Support\LocalizationSanitizer::nullableString(
                is_scalar($data['reason_en']) ? (string) $data['reason_en'] : null
            );
        }

        $exception = ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->where('date', \App\Support\DayValue::of($data['date']))
            ->first();

        if ($exception) {
            $exception->update($updateData);
        } else {
            $exception = ScheduleException::create(array_merge([
                'branch_id'       => $branchId,
                'clinic_staff_id' => $clinicStaffId,
                'date'            => $data['date'],
            ], $updateData));
        }

        $this->handleExistingAppointmentsForException($exception, $branchId, $clinicStaffId, $data);

        return $exception;
    }

    /**
     * Cancel affected appointments when an emergency exception or closure is added,
     * and notify affected patients with a direct link to reschedule.
     */
    public function handleExistingAppointmentsForException(
        ScheduleException $exception,
        int $branchId,
        ?int $clinicStaffId,
        array $data
    ): int {
        $date = $data['date'];
        $isClosed = (bool) ($data['is_closed'] ?? false);
        $reason = $data['reason'] ?? 'ظرف طارئ بالعيادة';

        $query = Appointment::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('appointment_date', \App\Support\DayValue::of($date))
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->with(['patient', 'branch']);

        if (! $isClosed) {
            $startTime = ! empty($data['start_time']) ? date('H:i:s', strtotime($data['start_time'])) : null;
            $endTime = ! empty($data['end_time']) ? date('H:i:s', strtotime($data['end_time'])) : null;

            if ($startTime && $endTime) {
                $query->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $startTime)
                      ->orWhere('end_time', '>', $endTime);
                });
            } else {
                return 0;
            }
        }

        $appointments = $query->get();
        if ($appointments->isEmpty()) {
            return 0;
        }

        $notifiedCount = 0;
        $pushService = class_exists(\Modules\Notification\Services\PushNotificationService::class)
            ? app(\Modules\Notification\Services\PushNotificationService::class)
            : (class_exists(\Modules\Notification\Services\PushNotificationService::class) ? app(\Modules\Notification\Services\PushNotificationService::class) : null);

        $appointmentService = app(\Modules\Appointment\Services\AppointmentService::class);
        foreach ($appointments as $appointment) {
            $fromStatus = $appointment->status;
            // Paid online: refunded automatically, as when a whole day is cancelled.
            [$paymentStatus, $refundNote] = $appointmentService->refundForClinicCancellation($appointment, 'عطلة طارئة بالعيادة');
            $appointment->status = 'cancelled';
            $appointment->payment_status = $paymentStatus;
            $appointment->rejection_reason = "عطلة طارئة / تعديل مواعيد العمل: {$reason}".$refundNote;
            $appointment->save();

            if (\Illuminate\Support\Facades\Schema::hasTable('slot_reservations')) {
                DB::table('slot_reservations')->where('appointment_id', $appointment->id)->delete();
            }

            if (\App\Support\TableCheck::exists('appointment_histories')) {
                try {
                    \Modules\Appointment\Models\AppointmentHistory::withoutGlobalScopes()->create([
                        'clinic_id' => $appointment->clinic_id,
                        'appointment_id' => $appointment->id,
                        'from_status' => $fromStatus,
                        'to_status' => 'cancelled',
                        'reason' => "عطلة طارئة / تعديل مواعيد العمل: {$reason}",
                    ]);
                } catch (\Throwable) {}
            }

            $patient = $appointment->patient;
            if ($patient) {
                $clinicId = $appointment->clinic_id ?? $appointment->branch?->clinic_id ?? 1;
                $formattedDate = Carbon::parse($date)->format('Y/m/d');
                // Written in the patient's own language (saved and pushed the same way).
                $localeGuard = $pushService ? $pushService->speakToUser($patient) : null;
                $title = __('تنبيه: إلغاء موعدك بسبب عطلة طارئة');
                $message = __('نعتذر منك، تقرر إغلاق العيادة ليوم (:date) نظراً لـ (:reason). تم إلغاء موعدك تلقائياً ونرجو منك الضغط لإعادة الجدولة.', ['date' => $formattedDate, 'reason' => $reason]);
                $actionLabel = __('إعادة الجدولة');
                unset($localeGuard);
                // The booking is cancelled, so it cannot be moved: open a new booking at the same branch.
                $actionUrl = '/mobile/booking'.($appointment->branch_id ? '?branch_id='.(int) $appointment->branch_id : '');

                if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                    try {
                        \Modules\Notification\Models\MobilePatientNotification::create([
                            'clinic_id' => $clinicId,
                            'patient_id' => $patient->id,
                            'type' => 'emergency_closure_cancellation',
                            'title' => $title,
                            'message' => $message,
                            'icon' => 'event_busy',
                            'color' => 'rose',
                            'action_url' => $actionUrl,
                            'action_label' => $actionLabel,
                        ]);
                    } catch (\Throwable $e) {
                        Log::warning('Failed saving patient cancellation notification: ' . $e->getMessage());
                    }
                }

                if ($pushService) {
                    try {
                        $pushService->sendToUser(
                            $patient,
                            $title,
                            $message,
                            [
                                'type' => 'emergency_closure_cancellation',
                                'appointment_id' => (string) $appointment->id,
                                'date' => $date,
                            ]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Push notification cancellation dispatch error: ' . $e->getMessage());
                    }
                }

                $notifiedCount++;
            }
        }

        return $notifiedCount;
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

        // Carbon numbering (0 = Sunday … 6 = Saturday), and ISO 7 = Sunday. The old
        // 1-based reading turned every 1..6 a day early (1 = Monday became Sunday).
        if (is_numeric($day)) {
            return $numToName[((int) $day) % 7] ?? 'sunday';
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
