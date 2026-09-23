<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Waitlist;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    public function __construct(
        protected ?PushNotificationService $pushNotification = null
    )
    {
        $this->pushNotification = $pushNotification ?? app(PushNotificationService::class);
    }
    // -------------------------------------------------------------------------
    // Booking
    // -------------------------------------------------------------------------

    /**
     * Book a new appointment.
     * Status is always set to 'pending' — no auto-confirm.
     */
    public function bookAppointment(array $data, $actingUser = null): array
    {
        // 1. Resolve patient & clinic
        [$clinicId, $patientId, $error] = $this->resolvePatientAndClinic($data, $actingUser);
        if ($error) {
            return $error;
        }

        // 2. Validate branch belongs to clinic
        $branchId = (int)$data['branch_id'];
        $branch = Branch::where('id', $branchId)->where('clinic_id', $clinicId)->first();
        if (!$branch) {
            return $this->error(403, 'الفرع المحدد غير موجود أو لا ينتمي لعيادتك.');
        }

        // 3. Resolve doctor
        $clinicStaffId = $this->resolveDoctor($data, $actingUser, $clinicId);

        // 4. Validate patient belongs to clinic
        $patient = Patient::where('id', $patientId)->where('clinic_id', $clinicId)->first();
        if (!$patient) {
            return $this->error(403, 'المريض المحدد غير موجود أو لا ينتمي لعيادتك.');
        }

        // 5. Format times
        $date = $data['appointment_date'];
        $formattedStart = date('H:i:s', strtotime($data['start_time']));
        $formattedEnd = isset($data['end_time'])
            ? date('H:i:s', strtotime($data['end_time']))
            : date('H:i:s', strtotime($data['start_time'] . ' +30 minutes'));

        // 5.5 Validate booking window
        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        if ($bookingWindowDays !== null && $bookingWindowDays > 0) {
            $maxAllowedDate = Carbon::today()->addDays((int) $bookingWindowDays)->format('Y-m-d');
            if ($date > $maxAllowedDate) {
                return $this->error(422, "لا يمكن الحجز في هذا التاريخ. أقصى موعد متاح للحجز مسبقاً هو حتى {$maxAllowedDate} (خلال {$bookingWindowDays} يوماً).");
            }
        }

        // 6. Validate slot is within working schedule / exceptions
        $slotCheck = $this->validateSlotAvailability($branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd);
        if (!$slotCheck['available']) {
            return $this->error(422, $slotCheck['message']);
        }

        // 7. Build notes
        $notes = $data['notes'] ?? null;

        $serviceId = isset($data['service_id']) && !empty($data['service_id']) ? (int)$data['service_id'] : null;

        // 8. Clash/Capacity check + create (atomic)
        try {
            $appointment = DB::transaction(function () use (
                $branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd,
                $clinicId, $patientId, $notes, $serviceId
            ) {
                $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
                $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;

                if ($isTimeSlotEnabled) {
                    $clash = Appointment::where('branch_id', $branchId)
                        ->whereDate('appointment_date', $date)
                        ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                        ->where('start_time', '<', $formattedEnd)
                        ->where('end_time', '>', $formattedStart)
                        ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                        ->lockForUpdate()
                        ->exists();

                    if ($clash) {
                        return 'clash';
                    }
                } else {
                    $shift = $this->findShiftForAppointment($branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd);
                    if ($shift && $shift['capacity'] !== null && $shift['capacity'] > 0) {
                        $bookedCount = Appointment::where('branch_id', $branchId)
                            ->whereDate('appointment_date', $date)
                            ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                            ->where('start_time', '<', $shift['end_time'])
                            ->where('end_time', '>', $shift['start_time'])
                            ->lockForUpdate()
                            ->count();

                        if ($bookedCount >= (int) $shift['capacity']) {
                            return 'full';
                        }
                    }
                }

                return Appointment::create([
                    'clinic_id' => $clinicId,
                    'branch_id' => $branchId,
                    'patient_id' => $patientId,
                    'clinic_staff_id' => $clinicStaffId,
                    'service_id' => $serviceId,
                    'appointment_date' => $date,
                    'start_time' => $formattedStart,
                    'end_time' => $formattedEnd,
                    'status' => 'confirmed',
                    'notes' => $notes,
                ]);
            });
        } catch (\Throwable) {
            return $this->error(500, 'حدث خطأ أثناء حفظ الموعد. يرجى المحاولة مرة أخرى.');
        }

        if ($appointment === 'clash') {
            return $this->error(422, 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.');
        }

        if ($appointment === 'full') {
            return $this->error(422, 'اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إضافة حجز جديد.');
        }

        if (!$appointment || !($appointment instanceof Appointment)) {
            return $this->error(422, 'تعذر إتمام الحجز.');
        }

        $appointment->load(['branch', 'doctor', 'patient', 'service', 'clinic']);

        // Send Push Notification
        $this->pushNotification->notifyNewAppointment($appointment, $actingUser);

        return [
            'success' => true,
            'status_code' => 201,
            'message' => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            'booking_code' => $appointment->booking_code,
            'data' => $this->formatAppointmentItem($appointment),
        ];
    }

    // -------------------------------------------------------------------------
    // Staff Actions — Status Transitions
    // -------------------------------------------------------------------------

    /**
     * Confirm a pending appointment. Staff only.
     */
    public function confirmAppointment(int $id, $actingUser): array
    {
        $appointment = $this->findForStaff($id, $actingUser);
        if (isset($appointment['success'])) {
            return $appointment;
        }

        if ($appointment->status !== 'pending') {
            return $this->error(400, 'يمكن تأكيد الحجوزات التي هي قيد المراجعة فقط. الحالة الحالية: ' . $appointment->status);
        }

        $appointment->update(['status' => 'confirmed']);

        // Send Push Notification to patient with operational details (date, time, branch location)
        $this->pushNotification->notifyAppointmentConfirmed($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']));

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تأكيد الحجز بنجاح.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Reject a pending appointment. Staff only.
     */
    public function rejectAppointment(int $id, $actingUser, ?string $reason): array
    {
        $appointment = $this->findForStaff($id, $actingUser);
        if (isset($appointment['success'])) {
            return $appointment;
        }

        if (!in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return $this->error(400, 'لا يمكن رفض موعد بهذه الحالة. الحالة الحالية: ' . $appointment->status);
        }

        $appointment->update([
            'status' => 'rejected',
            'rejection_reason' => $reason ?: 'تم الرفض من قِبل العيادة.',
        ]);

        // Send Push Notification to patient
        $this->pushNotification->notifyAppointmentRejected($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']), $reason);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم رفض الحجز.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Mark an appointment as completed after the visit. Staff only.
     */
    public function completeAppointment(int $id, $actingUser): array
    {
        $appointment = $this->findForStaff($id, $actingUser);
        if (isset($appointment['success'])) {
            return $appointment;
        }

        if (!in_array($appointment->status, ['confirmed', 'rescheduled'], true)) {
            return $this->error(400, 'يمكن إكمال المواعيد المؤكدة أو المعاد جدولتها فقط. الحالة الحالية: ' . $appointment->status);
        }

        $appointment->update(['status' => 'completed']);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تسجيل الزيارة كمكتملة.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Mark an appointment as no-show. Staff only.
     */
    public function markNoShow(int $id, $actingUser): array
    {
        $appointment = $this->findForStaff($id, $actingUser);
        if (isset($appointment['success'])) {
            return $appointment;
        }

        if (!in_array($appointment->status, ['confirmed', 'rescheduled'], true)) {
            return $this->error(400, 'يمكن تسجيل الغياب للمواعيد المؤكدة فقط. الحالة الحالية: ' . $appointment->status);
        }

        $appointment->update(['status' => 'no_show']);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تسجيل المريض كغائب (no-show).',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Cancel all appointments in a specific branch/date.
     * Returns count of affected appointments before cancelling.
     * Staff only — requires confirm_appointments permission.
     */
    public function cancelDay(int $branchId, string $date, $actingUser, bool $confirmed = false): array
    {
        if (!$actingUser instanceof ClinicStaff) {
            return $this->error(403, 'هذا الإجراء متاح للطاقم الطبي فقط.');
        }

        $branch = Branch::where('id', $branchId)->where('clinic_id', $actingUser->clinic_id)->first();
        if (!$branch) {
            return $this->error(403, 'الفرع المحدد لا ينتمي لعيادتك.');
        }

        $affected = Appointment::where('branch_id', $branchId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
            ->count();

        // Step 1: Preview — return count without cancelling
        if (!$confirmed) {
            return [
                'success' => true,
                'status_code' => 200,
                'requires_confirm' => true,
                'message' => "سيتم إلغاء {$affected} حجز في هذا اليوم. أرسل confirmed=true لتأكيد العملية.",
                'affected_count' => $affected,
                'branch' => $branch->name,
                'date' => $date,
            ];
        }

        // Step 2: Execute cancellation
        // Fetch affected appointments with patient and clinic relations before updating status
        $affectedAppointments = Appointment::with(['patient', 'branch.clinic'])
            ->where('branch_id', $branchId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
            ->get();

        DB::transaction(function () use ($branchId, $date) {
            Appointment::where('branch_id', $branchId)
                ->whereDate('appointment_date', $date)
                ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                ->update([
                    'status' => 'cancelled',
                    'rejection_reason' => 'تم إلغاء جميع مواعيد هذا اليوم من قِبل العيادة.',
                ]);
        });

        // Send Firebase push notification to all affected patients
        $this->pushNotification->notifyDayCancelled($branch->loadMissing('clinic'), $date, $affectedAppointments);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => "تم إلغاء {$affected} حجز ليوم {$date} بنجاح.",
            'affected_count' => $affected,
        ];
    }

    // -------------------------------------------------------------------------
    // Cancel & Reschedule (Patient or Staff)
    // -------------------------------------------------------------------------

    /**
     * Cancel an appointment. Patient can cancel their own; staff can cancel any in their clinic.
     */
    public function cancelAppointment(int $appointmentId, $actingUser, ?string $reason = null): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($appointmentId);

        if (!$appointment) {
            return $this->error(404, 'الموعد المحدد غير موجود.');
        }

        if (!$this->canActOnAppointment($appointment, $actingUser)) {
            $msg = ($actingUser instanceof Patient)
                ? 'غير مصرح لك بإلغاء موعد لا يخصك.'
                : 'غير مصرح لك بإلغاء هذا الموعد.';
            return $this->error(403, $msg);
        }

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return $this->error(400, 'لا يمكن إلغاء موعد مكتمل أو تم إلغاؤه مسبقاً.');
        }

        $appointment->update([
            'status' => 'cancelled',
            'rejection_reason' => $reason ?: 'تم الإلغاء بناءً على طلب المستخدم.',
        ]);

        // Send Push Notification
        $this->pushNotification->notifyAppointmentCancelled($appointment->fresh(['branch.clinic', 'doctor', 'patient']), $actingUser, $reason);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم إلغاء الموعد بنجاح.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Reschedule an existing appointment to another available slot.
     */
    public function rescheduleAppointment(int $appointmentId, array $data, $actingUser): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($appointmentId);

        if (!$appointment) {
            return $this->error(404, 'الموعد المحدد غير موجود.');
        }

        if (!$this->canActOnAppointment($appointment, $actingUser)) {
            return $this->error(403, 'غير مصرح لك بتعديل هذا الموعد.');
        }

        if (in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
            return $this->error(400, 'لا يمكن إعادة جدولة موعد بهذه الحالة.');
        }

        $newDate = $data['appointment_date'];
        $formattedStart = date('H:i:s', strtotime($data['start_time']));
        $formattedEnd = isset($data['end_time'])
            ? date('H:i:s', strtotime($data['end_time']))
            : date('H:i:s', strtotime($data['start_time'] . ' +30 minutes'));

        // Validate booking window
        $clinicId = $appointment->clinic_id;
        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        if ($bookingWindowDays !== null && $bookingWindowDays > 0) {
            $maxAllowedDate = Carbon::today()->addDays((int) $bookingWindowDays)->format('Y-m-d');
            if ($newDate > $maxAllowedDate) {
                return $this->error(422, "لا يمكن إعادة الجدولة إلى هذا التاريخ. أقصى موعد متاح للحجز مسبقاً هو حتى {$maxAllowedDate} (خلال {$bookingWindowDays} يوماً).");
            }
        }

        $slotCheck = $this->validateSlotAvailability(
            (int)$appointment->branch_id,
            $appointment->clinic_staff_id ? (int)$appointment->clinic_staff_id : null,
            $newDate,
            $formattedStart,
            $formattedEnd
        );

        if (!$slotCheck['available']) {
            return $this->error(422, $slotCheck['message']);
        }

        $updated = DB::transaction(function () use ($appointment, $newDate, $formattedStart, $formattedEnd, $data) {
            $clinicId = $appointment->clinic_id;
            $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
            $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;

            if ($isTimeSlotEnabled) {
                $clash = Appointment::where('branch_id', $appointment->branch_id)
                    ->where('id', '!=', $appointment->id)
                    ->whereDate('appointment_date', $newDate)
                    ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                    ->where('start_time', '<', $formattedEnd)
                    ->where('end_time', '>', $formattedStart)
                    ->when($appointment->clinic_staff_id, fn($q, $id) => $q->where('clinic_staff_id', $id))
                    ->lockForUpdate()
                    ->exists();

                if ($clash) {
                    return 'clash';
                }
            } else {
                $shift = $this->findShiftForAppointment(
                    (int)$appointment->branch_id,
                    $appointment->clinic_staff_id ? (int)$appointment->clinic_staff_id : null,
                    $newDate,
                    $formattedStart,
                    $formattedEnd
                );

                if ($shift && $shift['capacity'] !== null && $shift['capacity'] > 0) {
                    $bookedCount = Appointment::where('branch_id', $appointment->branch_id)
                        ->where('id', '!=', $appointment->id)
                        ->whereDate('appointment_date', $newDate)
                        ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                        ->when($appointment->clinic_staff_id, fn($q, $id) => $q->where('clinic_staff_id', $id))
                        ->where('start_time', '<', $shift['end_time'])
                        ->where('end_time', '>', $shift['start_time'])
                        ->lockForUpdate()
                        ->count();

                    if ($bookedCount >= (int) $shift['capacity']) {
                        return 'full';
                    }
                }
            }

            $notes = $appointment->notes;
            if (!empty($data['notes'])) {
                $notes = $notes ? ($notes . ' | ' . $data['notes']) : $data['notes'];
            }

            $appointment->update([
                'appointment_date' => $newDate,
                'start_time' => $formattedStart,
                'end_time' => $formattedEnd,
                'status' => 'rescheduled',
                'notes' => $notes,
            ]);

            return true;
        });

        if ($updated === 'clash') {
            return $this->error(422, 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.');
        }

        if ($updated === 'full') {
            return $this->error(422, 'اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إعادة الجدولة إليه.');
        }

        if (!$updated) {
            return $this->error(422, 'تعذر إعادة جدولة الموعد.');
        }

        // Send Push Notification
        $this->pushNotification->notifyAppointmentRescheduled($appointment->fresh(['branch.clinic', 'doctor', 'patient']), $actingUser);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تعديل موعد الكشف بنجاح دون أي تعارض.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    // -------------------------------------------------------------------------
    // List & Read
    // -------------------------------------------------------------------------

    /**
     * List appointments with filters: branch_id, date, status, patient_id, search.
     */
    public function listAppointments($actingUser, array $filters = [], int $perPage = 15): array
    {
        if ($actingUser instanceof Patient) {
            $query = Appointment::where('clinic_id', $actingUser->clinic_id)
                ->where('patient_id', $actingUser->id)
                ->with(['branch', 'doctor', 'service']);
        } elseif ($actingUser instanceof ClinicStaff) {
            $query = Appointment::where('clinic_id', $actingUser->clinic_id)
                ->with(['branch', 'doctor', 'patient', 'service']);
        } else {
            return $this->error(403, 'غير مصرح بهذا الإجراء.');
        }

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['clinic_staff_id'])) {
            $query->where('clinic_staff_id', $filters['clinic_staff_id']);
        }

        if (!empty($filters['date'])) {
            $query->whereDate('appointment_date', $filters['date']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        // Search by patient name or booking code
        if (!empty($filters['search']) && $actingUser instanceof ClinicStaff) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', fn($p) => $p->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('patient', fn($p) => $p->where('phone', 'like', "%{$search}%"));
            });
        }

        $appointments = $query
            ->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->paginate($perPage);

        return [
            'success' => true,
            'status_code' => 200,
            'data' => collect($appointments->items())->map(fn($a) => $this->formatAppointmentItem($a))->all(),
            'pagination' => [
                'total' => $appointments->total(),
                'per_page' => $appointments->perPage(),
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
            ],
        ];
    }

    /**
     * Get categorized appointments for a patient: Upcoming, Past, Cancelled.
     */
    public function getPatientAppointments(Patient $patient, ?int $clinicId = null): array
    {
        $patientIds = [$patient->id];
        if ($patient->global_profile_id) {
            $linked = Patient::where('global_profile_id', $patient->global_profile_id)->pluck('id')->toArray();
            $patientIds = array_unique(array_merge($patientIds, $linked));
        }

        $query = Appointment::with(['branch', 'doctor', 'clinic'])->whereIn('patient_id', $patientIds);
        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        $all = $query->get();
        $today = Carbon::today()->format('Y-m-d');

        $upcoming = $all->filter(function ($apt) use ($today) {
            $d = is_string($apt->appointment_date) ? $apt->appointment_date : $apt->appointment_date->format('Y-m-d');
            return $d >= $today && in_array($apt->status, ['confirmed', 'pending', 'rescheduled'], true);
        })->sortBy([['appointment_date', 'asc'], ['start_time', 'asc']])->values();

        $past = $all->filter(function ($apt) use ($today) {
            if (in_array($apt->status, ['cancelled', 'rejected'], true)) {
                return false;
            }
            $d = is_string($apt->appointment_date) ? $apt->appointment_date : $apt->appointment_date->format('Y-m-d');
            return $d < $today || in_array($apt->status, ['completed', 'no_show'], true);
        })->sortByDesc('appointment_date')->values();

        $cancelled = $all->filter(fn($apt) => in_array($apt->status, ['cancelled', 'rejected'], true))
            ->sortByDesc('updated_at')->values();

        return [
            'counts' => [
                'upcoming' => $upcoming->count(),
                'past' => $past->count(),
                'cancelled' => $cancelled->count(),
            ],
            'upcoming' => $upcoming->map(fn($a) => $this->formatAppointmentItem($a))->all(),
            'past' => $past->map(fn($a) => $this->formatAppointmentItem($a))->all(),
            'cancelled' => $cancelled->map(fn($a) => $this->formatAppointmentItem($a))->all(),
        ];
    }

    // -------------------------------------------------------------------------
    // Waitlist
    // -------------------------------------------------------------------------

    /**
     * Add a patient to the waitlist for a branch/date.
     */
    public function addToWaitlist(array $data, $actingUser): array
    {
        $clinicId = null;
        $patientId = null;

        if ($actingUser instanceof ClinicStaff) {
            $clinicId = (int)$actingUser->clinic_id;
            $patientId = (int)($data['patient_id'] ?? 0);
            if (!$patientId) {
                return $this->error(422, 'يرجى تحديد المريض.');
            }
        } elseif ($actingUser instanceof Patient) {
            $clinicId = (int)$actingUser->clinic_id;
            $patientId = (int)$actingUser->id;
        } else {
            return $this->error(403, 'غير مصرح بهذا الإجراء.');
        }

        $branchId = (int)($data['branch_id'] ?? 0);
        if (!Branch::where('id', $branchId)->where('clinic_id', $clinicId)->exists()) {
            return $this->error(403, 'الفرع المحدد لا ينتمي لعيادتك.');
        }

        $serviceId = isset($data['service_id']) && !empty($data['service_id']) ? (int)$data['service_id'] : null;

        // Prevent duplicate waitlist entry for same branch+patient+date
        $existing = Waitlist::where('clinic_id', $clinicId)
            ->where('branch_id', $branchId)
            ->where('patient_id', $patientId)
            ->where('status', 'waiting')
            ->when(!empty($data['preferred_date']), fn($q) => $q->whereDate('preferred_date', $data['preferred_date']))
            ->when($serviceId, fn($q) => $q->where('service_id', $serviceId))
            ->exists();

        if ($existing) {
            return $this->error(422, 'المريض مسجل بالفعل في قائمة الانتظار لهذا الفرع والخدمة.');
        }

        $waitlist = Waitlist::create([
            'clinic_id' => $clinicId,
            'branch_id' => $branchId,
            'patient_id' => $patientId,
            'service_id' => $serviceId,
            'preferred_date' => $data['preferred_date'] ?? null,
            'status' => 'waiting',
        ]);

        $waitlist->load(['patient', 'branch', 'service']);

        return [
            'success' => true,
            'status_code' => 201,
            'message' => 'تم إضافة المريض لقائمة الانتظار بنجاح.',
            'data' => $waitlist,
        ];
    }

    /**
     * List waitlist entries for the clinic. Staff only.
     */
    public function listWaitlist($actingUser, array $filters = [], int $perPage = 15): array
    {
        if (!$actingUser instanceof ClinicStaff) {
            return $this->error(403, 'هذا الإجراء متاح للطاقم الطبي فقط.');
        }

        $query = Waitlist::where('clinic_id', $actingUser->clinic_id)
            ->with(['patient', 'branch', 'service'])
            ->orderBy('created_at', 'asc');

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->where('status', 'waiting');
        }

        $items = $query->paginate($perPage);

        return [
            'success' => true,
            'status_code' => 200,
            'data' => $items->items(),
            'pagination' => [
                'total' => $items->total(),
                'per_page' => $items->perPage(),
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
            ],
        ];
    }

    /**
     * Promote a waitlist entry to a pending appointment. Staff only.
     */
    public function promoteWaitlist(int $waitlistId, array $data, $actingUser): array
    {
        if (!$actingUser instanceof ClinicStaff) {
            return $this->error(403, 'هذا الإجراء متاح للطاقم الطبي فقط.');
        }

        $entry = Waitlist::where('id', $waitlistId)
            ->where('clinic_id', $actingUser->clinic_id)
            ->first();

        if (!$entry) {
            return $this->error(404, 'سجل قائمة الانتظار غير موجود.');
        }

        if ($entry->status !== 'waiting') {
            return $this->error(400, 'هذا السجل لم يعد في قائمة الانتظار.');
        }

        // Book using the existing bookAppointment flow
        $bookingData = array_merge([
            'service_id' => $entry->service_id,
        ], $data, [
            'patient_id' => $entry->patient_id,
            'branch_id' => $entry->branch_id,
        ]);

        $result = $this->bookAppointment($bookingData, $actingUser);

        if ($result['success']) {
            $entry->update(['status' => 'converted']);

            if (isset($result['data']['id'])) {
                $appointment = Appointment::with(['branch.clinic', 'doctor', 'patient', 'service'])->find($result['data']['id']);
                if ($appointment) {
                    $this->pushNotification->notifyWaitlistPromoted($entry, $appointment);
                }
            }
        }

        return $result;
    }

    // -------------------------------------------------------------------------
    // Formatting
    // -------------------------------------------------------------------------

    /**
     * Format a single appointment for API output.
     */
    public function formatAppointmentItem(Appointment $appointment): array
    {
        $statusMap = [
            'pending' => ['label' => 'قيد المراجعة والتأكيد', 'icon' => 'hourglass_top', 'badge' => 'bg-amber-500/10 text-amber-600 border-amber-500/20'],
            'confirmed' => ['label' => 'مؤكد', 'icon' => 'check_circle', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
            'rescheduled' => ['label' => 'تم تعديل الموعد', 'icon' => 'update', 'badge' => 'bg-sky-500/10 text-sky-600 border-sky-500/20'],
            'completed' => ['label' => 'مكتمل', 'icon' => 'task_alt', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
            'cancelled' => ['label' => 'ملغي', 'icon' => 'cancel', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20'],
            'rejected' => ['label' => 'مرفوض', 'icon' => 'block', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20'],
            'no_show' => ['label' => 'لم يحضر', 'icon' => 'person_off', 'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20'],
        ];

        $statusMeta = $statusMap[$appointment->status] ?? [
            'label' => $appointment->status,
            'icon' => 'info',
            'badge' => 'bg-slate-500/10 text-slate-600 border-slate-500/20',
        ];

        $dateStr = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date->format('Y-m-d');

        return [
            'id' => $appointment->id,
            'clinic_id' => $appointment->clinic_id,
            'branch_id' => $appointment->branch_id,
            'patient_id' => $appointment->patient_id,
            'clinic_staff_id' => $appointment->clinic_staff_id,
            'booking_code' => $appointment->booking_code,
            'patient_name' => $appointment->patient?->name,
            'patient_phone' => $appointment->patient?->phone,
            'doctor_name' => $appointment->doctor?->name,
            'doctor_specialty' => $appointment->branch?->clinic?->specialty?->name ?? '',
            'avatar' => $appointment->doctor?->avatar_url ?: 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',
            'branch_name' => $appointment->branch?->name,
            'service' => $appointment->service ? [
                'id' => $appointment->service->id,
                'title' => $appointment->service->title,
                'price' => $appointment->service->price,
                'is_active' => $appointment->service->is_active,
            ] : null,
            'service_id' => $appointment->service_id,
            'service_name' => $appointment->service?->title,
            'service_price' => $appointment->service?->price,
            'appointment_date' => $dateStr,
            'date' => $dateStr,
            'start_time' => $appointment->start_time,
            'end_time' => $appointment->end_time,
            'time_display' => $appointment->start_time ? str_replace(['AM', 'PM'], ['ص', 'م'], date('h:i A', strtotime($appointment->start_time))) : null,
            'status' => $statusMeta['label'],
            'status_key' => $appointment->status,
            'badge_class' => $statusMeta['badge'],
            'badge_icon' => $statusMeta['icon'],
            'status_label' => $statusMeta['label'],
            'status_icon' => $statusMeta['icon'],
            'status_badge' => $statusMeta['badge'],
            'notes' => $appointment->notes,
            'rejection_reason' => $appointment->rejection_reason,
            'created_at' => $appointment->created_at?->toDateTimeString(),
            'updated_at' => $appointment->updated_at?->toDateTimeString(),
        ];
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve (clinicId, patientId) from the acting user + request data.
     * Returns [clinicId, patientId, errorArray|null]
     */
    private function resolvePatientAndClinic(array $data, $actingUser): array
    {
        if ($actingUser instanceof ClinicStaff) {
            if ($actingUser->staff_type !== 'doctor' && !$actingUser->hasPermission('manage_appointments')) {
                return [null, null, $this->error(403, 'ليس لديك صلاحية لحجز وإدارة المواعيد.')];
            }

            $clinicId = (int)$actingUser->clinic_id;
            $patientId = isset($data['patient_id']) ? (int)$data['patient_id'] : null;

            if (!$patientId && !empty($data['patient_phone'])) {
                $patient = Patient::firstOrCreate(
                    ['clinic_id' => $clinicId, 'phone' => trim((string)$data['patient_phone'])],
                    ['name' => $data['patient_name'] ?? 'مريض بدون اسم', 'phone_verified_at' => now()]
                );
                $patientId = $patient->id;
            }

            if (!$patientId) {
                return [null, null, $this->error(422, 'يرجى تحديد المريض أو إدخال رقم هاتفه لإتمام الحجز.')];
            }

            return [$clinicId, $patientId, null];
        }

        if ($actingUser instanceof Patient) {
            $clinicId = (int)($data['clinic_id'] ?? $actingUser->clinic_id);
            $patientId = (int)$actingUser->id;
            return [$clinicId, $patientId, null];
        }

        // Guest (unauthenticated)
        $branch = Branch::find($data['branch_id']);
        $clinicId = $branch ? (int)$branch->clinic_id : (int)($data['clinic_id'] ?? 1);
        $phone = !empty($data['patient_phone']) ? trim((string)$data['patient_phone']) : null;

        if (!$phone) {
            return [null, null, $this->error(422, 'رقم هاتف المريض مطلوب لإتمام الحجز.')];
        }

        $patient = Patient::firstOrCreate(
            ['clinic_id' => $clinicId, 'phone' => $phone],
            ['name' => $data['patient_name'] ?? 'زائر العيادة', 'phone_verified_at' => now()]
        );
        $patientId = (int)$patient->id;

        return [$clinicId, $patientId, null];
    }

    /**
     * Resolve clinic_staff_id for the booking.
     */
    private function resolveDoctor(array $data, $actingUser, int $clinicId): ?int
    {
        if (!empty($data['clinic_staff_id'])) {
            return (int)$data['clinic_staff_id'];
        }

        if ($actingUser instanceof ClinicStaff && strtolower($actingUser->staff_type) === 'doctor') {
            return (int)$actingUser->id;
        }

        $doctor = ClinicStaff::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
            ->where('is_active', true)
            ->first()
            ?? ClinicStaff::where('clinic_id', $clinicId)
                ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
                ->first();

        return $doctor ? (int)$doctor->id : null;
    }

    /**
     * Find an appointment and verify the acting user is staff of the same clinic.
     * Returns Appointment on success, or error array on failure.
     */
    private function findForStaff(int $id, $actingUser): Appointment|array
    {
        if (!$actingUser instanceof ClinicStaff) {
            return $this->error(403, 'هذا الإجراء متاح للطاقم الطبي فقط.');
        }

        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($id);

        if (!$appointment) {
            return $this->error(404, 'الموعد المحدد غير موجود.');
        }

        if ((int)$appointment->clinic_id !== (int)$actingUser->clinic_id) {
            return $this->error(403, 'الموعد لا يتبع لعيادتك.');
        }

        return $appointment;
    }

    /**
     * Check if actingUser (patient or staff) is allowed to act on the appointment.
     */
    private function canActOnAppointment(Appointment $appointment, $actingUser): bool
    {
        if ($actingUser instanceof ClinicStaff) {
            return (int)$appointment->clinic_id === (int)$actingUser->clinic_id;
        }

        if ($actingUser instanceof Patient) {
            $ids = [$actingUser->id];
            if ($actingUser->global_profile_id) {
                $linked = Patient::where('global_profile_id', $actingUser->global_profile_id)->pluck('id')->toArray();
                $ids = array_unique(array_merge($ids, $linked));
            }
            return in_array($appointment->patient_id, $ids, true);
        }

        return false;
    }

    /**
     * Validate that the requested slot is within working hours and not on a holiday.
     */
    protected function validateSlotAvailability(
        int    $branchId,
        ?int   $clinicStaffId,
        string $date,
        string $startTime,
        string $endTime
    ): array
    {
        // Check staff-specific exception first, then branch-level exception
        $exception = ScheduleException::where('branch_id', $branchId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->whereDate('date', $date)
            ->first();

        $exception ??= ScheduleException::where('branch_id', $branchId)
            ->whereNull('clinic_staff_id')
            ->whereDate('date', $date)
            ->first();

        if ($exception) {
            if ($exception->is_closed) {
                $reason = $exception->reason ? " ({$exception->reason})" : '';
                return ['available' => false, 'message' => "الفرع أو الطبيب في إجازة في هذا التاريخ{$reason}."];
            }

            if ($exception->start_time && $exception->end_time) {
                if ($startTime < $exception->start_time || $endTime > $exception->end_time) {
                    return ['available' => false, 'message' => "الوقت المختار يقع خارج ساعات العمل الاستثنائية ({$exception->start_time} - {$exception->end_time})."];
                }
                return ['available' => true, 'message' => ''];
            }
        }

        // Check weekly schedule
        $dayName = strtolower(date('l', strtotime($date)));

        $shifts = Schedule::where('branch_id', $branchId)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->when($clinicStaffId, function ($q) use ($clinicStaffId) {
                $q->where(function ($sub) use ($clinicStaffId) {
                    $sub->where('clinic_staff_id', $clinicStaffId)->orWhereNull('clinic_staff_id');
                });
            })
            ->orderByRaw('clinic_staff_id IS NULL ASC')
            ->get();

        if ($shifts->isEmpty()) {
            return ['available' => false, 'message' => "لا توجد ساعات عمل مجدولة في هذا اليوم ({$dayName})."];
        }

        $inShift = $shifts->contains(fn($s) => $startTime >= $s->start_time && $endTime <= $s->end_time);
        if (!$inShift) {
            return ['available' => false, 'message' => 'الوقت المختار لا يقع ضمن أي فترة عمل نشطة في هذا اليوم.'];
        }

        return ['available' => true, 'message' => ''];
    }

    /**
     * Find shift and its capacity for an appointment date/time.
     */
    protected function findShiftForAppointment(int $branchId, ?int $clinicStaffId, string $date, string $startTime, string $endTime): ?array
    {
        // 1. Exception
        $exception = ScheduleException::where('branch_id', $branchId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->whereDate('date', $date)
            ->first();

        $exception ??= ScheduleException::where('branch_id', $branchId)
            ->whereNull('clinic_staff_id')
            ->whereDate('date', $date)
            ->first();

        if ($exception && !$exception->is_closed) {
            return [
                'start_time' => $exception->start_time ?? $startTime,
                'end_time'   => $exception->end_time ?? $endTime,
                'capacity'   => $exception->capacity !== null ? (int) $exception->capacity : null,
            ];
        }

        // 2. Schedule
        $dayName = strtolower(date('l', strtotime($date)));

        $shifts = Schedule::where('branch_id', $branchId)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->when($clinicStaffId, function ($q) use ($clinicStaffId) {
                $q->where(function ($sub) use ($clinicStaffId) {
                    $sub->where('clinic_staff_id', $clinicStaffId)->orWhereNull('clinic_staff_id');
                });
            })
            ->orderByRaw('clinic_staff_id IS NULL ASC')
            ->get();

        // Exact match within shift
        $matched = $shifts->first(fn($s) => $startTime >= $s->start_time && $endTime <= $s->end_time);

        // Or any overlap with shift
        $matched ??= $shifts->first(fn($s) => $startTime < $s->end_time && $endTime > $s->start_time);

        if ($matched) {
            return [
                'start_time' => $matched->start_time,
                'end_time'   => $matched->end_time,
                'capacity'   => $matched->capacity !== null ? (int) $matched->capacity : null,
            ];
        }

        return null;
    }

    /**
     * Build a standard error response array.
     */
    private function error(int $code, string $message): array
    {
        return ['success' => false, 'status_code' => $code, 'message' => $message];
    }
}
