<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    /**
     * Book and record an appointment with clash prevention.
     *
     * @param array<string, mixed> $data
     * @param mixed $actingUser
     * @return array<string, mixed>
     */
    public function bookAppointment(array $data, $actingUser = null): array
    {
        // 1. Resolve Patient and Clinic context
        $clinicId = null;
        $patientId = null;

        if ($actingUser instanceof ClinicStaff) {
            // Staff booking check
            if ($actingUser->staff_type !== 'doctor' && !$actingUser->hasPermission('manage_appointments')) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'ليس لديك صلاحية لحجز وإدارة المواعيد.',
                ];
            }

            $clinicId = (int) $actingUser->clinic_id;
            $patientId = isset($data['patient_id']) ? (int) $data['patient_id'] : null;

            if (!$patientId && !empty($data['patient_phone'])) {
                $patient = Patient::firstOrCreate(
                    ['clinic_id' => $clinicId, 'phone' => trim((string) $data['patient_phone'])],
                    ['name' => $data['patient_name'] ?? 'مريض بدون اسم', 'phone_verified_at' => now()]
                );
                $patientId = $patient->id;
            }

            if (!$patientId) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'يرجى تحديد المريض أو إدخال رقم هاتفه لإتمام الحجز.',
                ];
            }
        } elseif ($actingUser instanceof Patient) {
            $clinicId = (int) ($data['clinic_id'] ?? $actingUser->clinic_id);
            $patientId = (int) $actingUser->id;
        } else {
            // Guest booking
            $branch = Branch::find($data['branch_id']);
            $clinicId = $branch ? (int) $branch->clinic_id : (int) ($data['clinic_id'] ?? 1);

            $phone = !empty($data['patient_phone']) ? trim((string) $data['patient_phone']) : null;
            if (!$phone) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'رقم هاتف المريض مطلوب لإتمام الحجز.',
                ];
            }

            $patient = Patient::firstOrCreate(
                ['clinic_id' => $clinicId, 'phone' => $phone],
                ['name' => $data['patient_name'] ?? 'زائر العيادة', 'phone_verified_at' => now()]
            );
            $patientId = (int) $patient->id;
        }

        // 2. Validate Branch
        $branchId = (int) $data['branch_id'];
        $branch = Branch::where('id', $branchId)->where('clinic_id', $clinicId)->first();
        if (!$branch) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => 'الفرع المحدد غير موجود أو لا ينتمي لعيادتك.',
            ];
        }

        // 3. Resolve Doctor (ClinicStaff)
        $clinicStaffId = isset($data['clinic_staff_id']) ? (int) $data['clinic_staff_id'] : null;
        if ($clinicStaffId) {
            $doctor = ClinicStaff::where('id', $clinicStaffId)
                ->where('clinic_id', $clinicId)
                ->first();

            if (!$doctor) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'الطبيب المعالج المحدد غير موجود أو لا ينتمي لعيادتك.',
                ];
            }
        } elseif ($actingUser instanceof ClinicStaff && $actingUser->staff_type === 'doctor') {
            // لو اللي بيحجز هو الطبيب بنفسه، نعتمد حسابه مباشرة
            $clinicStaffId = (int) $actingUser->id;
        } else {
            // Auto-assign active doctor for this branch/clinic (بحث مرن يتجاهل حالة الحروف ويدعم الفروع)
            $doctor = ClinicStaff::where('clinic_id', $clinicId)
                ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
                ->where('is_active', true)
                ->first();

            // لو لم يجد طبيب نشط، يأخذ أي حساب طبيب مسجل في العيادة
            if (!$doctor) {
                $doctor = ClinicStaff::where('clinic_id', $clinicId)
                    ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
                    ->first();
            }

            $clinicStaffId = $doctor ? (int) $doctor->id : null;
        }

        // 4. Validate Patient
        $patient = Patient::where('id', $patientId)->where('clinic_id', $clinicId)->first();
        if (!$patient) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => 'المريض المحدد غير موجود أو لا ينتمي لعيادتك.',
            ];
        }

        // 5. Format Times
        $date = $data['appointment_date'];
        $startTime = $data['start_time'];
        $endTime = $data['end_time'] ?? null;

        $formattedStart = date('H:i:s', strtotime($startTime));
        $formattedEnd = $endTime
            ? date('H:i:s', strtotime($endTime))
            : date('H:i:s', strtotime($startTime . ' +30 minutes'));

        // 6. Validate Against Exceptions (Holidays) & Working Schedules
        $availabilityCheck = $this->validateSlotAvailability(
            $branchId,
            $clinicStaffId,
            $date,
            $formattedStart,
            $formattedEnd
        );

        if (!$availabilityCheck['available']) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => $availabilityCheck['message'],
            ];
        }

        // 7. Clash / Overlap Check & Atomic Creation within DB Transaction
        $notes = $data['notes'] ?? null;
        if (!empty($data['service_id'])) {
            $serviceNote = "الخدمة المطلوبة: " . $data['service_id'];
            $notes = $notes ? ($notes . ' | ' . $serviceNote) : $serviceNote;
        }

        try {
            $appointment = DB::transaction(function () use (
                $branchId, $date, $clinicStaffId, $formattedStart, $formattedEnd,
                $clinicId, $patientId, $notes
            ) {
                $overlapQuery = Appointment::where('branch_id', $branchId)
                    ->whereDate('appointment_date', $date)
                    ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                    ->where(function ($query) use ($formattedStart, $formattedEnd) {
                        $query->where('start_time', '<', $formattedEnd)
                            ->where('end_time', '>', $formattedStart);
                    })
                    ->lockForUpdate();

                if ($clinicStaffId) {
                    $overlapQuery->where('clinic_staff_id', $clinicStaffId);
                }

                if ($overlapQuery->exists()) {
                    return null;
                }

                return Appointment::create([
                    'clinic_id' => $clinicId,
                    'branch_id' => $branchId,
                    'patient_id' => $patientId,
                    'clinic_staff_id' => $clinicStaffId,
                    'appointment_date' => $date,
                    'start_time' => $formattedStart,
                    'end_time' => $formattedEnd,
                    'status' => 'confirmed',
                    'notes' => $notes,
                ]);
            });

            if (!$appointment) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.',
                ];
            }
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status_code' => 500,
                'message' => 'حدث خطأ أثناء حفظ الموعد. يرجى المحاولة مرة أخرى.',
            ];
        }

        $appointment->load(['branch', 'doctor', 'patient']);

        return [
            'success' => true,
            'status_code' => 201,
            'message' => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            'booking_code' => $appointment->booking_code,
            'data' => $appointment,
        ];
    }

    /**
     * List appointments for staff or patient with filters and pagination.
     *
     * @param mixed $actingUser
     * @param array<string, mixed> $filters
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function listAppointments($actingUser, array $filters = [], int $perPage = 15): array
    {
        if ($actingUser instanceof Patient) {
            $query = Appointment::where('clinic_id', $actingUser->clinic_id)
                ->where('patient_id', $actingUser->id)
                ->with(['branch', 'doctor']);
        } elseif ($actingUser instanceof ClinicStaff) {
            $query = Appointment::where('clinic_id', $actingUser->clinic_id)
                ->with(['branch', 'doctor', 'patient']);
        } else {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => 'غير مصرح بهذا الإجراء.',
            ];
        }

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['clinic_staff_id'])) {
            $query->where('clinic_staff_id', $filters['clinic_staff_id']);
        }

        if (!empty($filters['date'])) {
            $query->where('appointment_date', $filters['date']);
        }

        $appointments = $query->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->paginate($perPage);

        return [
            'success' => true,
            'status_code' => 200,
            'data' => $appointments->items(),
            'pagination' => [
                'total' => $appointments->total(),
                'per_page' => $appointments->perPage(),
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
            ],
        ];
    }

    /**
     * Get categorized appointments for a patient (Upcoming, Past, Cancelled).
     *
     * @param Patient $patient
     * @param int|null $clinicId
     * @return array<string, mixed>
     */
    public function getPatientAppointments(Patient $patient, ?int $clinicId = null): array
    {
        // Gather all linked patient IDs if workspace patient
        $patientIds = [$patient->id];
        if ($patient->global_profile_id) {
            $linkedIds = Patient::where('global_profile_id', $patient->global_profile_id)
                ->pluck('id')
                ->toArray();
            if (!empty($linkedIds)) {
                $patientIds = array_unique(array_merge($patientIds, $linkedIds));
            }
        }

        $query = Appointment::with(['branch', 'doctor', 'clinic'])
            ->whereIn('patient_id', $patientIds);

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        $all = $query->get();
        $today = Carbon::today()->format('Y-m-d');

        $upcoming = $all->filter(function ($apt) use ($today) {
            $aptDate = is_string($apt->appointment_date)
                ? $apt->appointment_date
                : $apt->appointment_date->format('Y-m-d');

            return $aptDate >= $today && in_array($apt->status, ['confirmed', 'pending', 'rescheduled', 'checked_in'], true);
        })->sortBy([
            ['appointment_date', 'asc'],
            ['start_time', 'asc'],
        ])->values();

        $past = $all->filter(function ($apt) use ($today) {
            if (in_array($apt->status, ['cancelled', 'rejected'], true)) {
                return false;
            }

            $aptDate = is_string($apt->appointment_date)
                ? $apt->appointment_date
                : $apt->appointment_date->format('Y-m-d');

            return $aptDate < $today || in_array($apt->status, ['completed', 'no_show'], true);
        })->sortByDesc('appointment_date')->values();

        $cancelled = $all->filter(function ($apt) {
            return in_array($apt->status, ['cancelled', 'rejected'], true);
        })->sortByDesc('updated_at')->values();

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

    /**
     * Cancel an existing appointment.
     *
     * @param int $appointmentId
     * @param mixed $actingUser
     * @param string|null $reason
     * @return array<string, mixed>
     */
    public function cancelAppointment(int $appointmentId, $actingUser, ?string $reason = null): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($appointmentId);

        if (!$appointment) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'الموعد المحدد غير موجود.',
            ];
        }

        // Ownership check
        if ($actingUser instanceof Patient) {
            $allowedPatientIds = [$actingUser->id];
            if ($actingUser->global_profile_id) {
                $linked = Patient::where('global_profile_id', $actingUser->global_profile_id)->pluck('id')->toArray();
                $allowedPatientIds = array_unique(array_merge($allowedPatientIds, $linked));
            }

            if (!in_array($appointment->patient_id, $allowedPatientIds, true)) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'غير مصرح لك بإلغاء موعد لا يخصك.',
                ];
            }
        } elseif ($actingUser instanceof ClinicStaff) {
            if ($appointment->clinic_id !== $actingUser->clinic_id) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'الموعد لا يتبع لعيادتك.',
                ];
            }
        }

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'لا يمكن إلغاء موعد مكتمل أو تم إلغاؤه مسبقاً.',
            ];
        }

        $appointment->update([
            'status' => 'cancelled',
            'rejection_reason' => $reason ?: 'تم الإلغاء بناءً على طلب المستخدم.',
        ]);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم إلغاء الموعد بنجاح.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Reschedule an existing appointment with clash prevention.
     *
     * @param int $appointmentId
     * @param array<string, mixed> $data
     * @param mixed $actingUser
     * @return array<string, mixed>
     */
    public function rescheduleAppointment(int $appointmentId, array $data, $actingUser): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($appointmentId);

        if (!$appointment) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'الموعد المحدد غير موجود.',
            ];
        }

        // Ownership check
        if ($actingUser instanceof Patient) {
            $allowedPatientIds = [$actingUser->id];
            if ($actingUser->global_profile_id) {
                $linked = Patient::where('global_profile_id', $actingUser->global_profile_id)->pluck('id')->toArray();
                $allowedPatientIds = array_unique(array_merge($allowedPatientIds, $linked));
            }

            if (!in_array($appointment->patient_id, $allowedPatientIds, true)) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'غير مصرح لك بتعديل موعد لا يخصك.',
                ];
            }
        } elseif ($actingUser instanceof ClinicStaff) {
            if ($appointment->clinic_id !== $actingUser->clinic_id) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'الموعد لا يتبع لعيادتك.',
                ];
            }
        }

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'لا يمكن تعديل موعد مكتمل أو ملغي.',
            ];
        }

        $newDate = $data['appointment_date'];
        $startTime = $data['start_time'];
        $endTime = $data['end_time'] ?? null;

        $formattedStart = date('H:i:s', strtotime($startTime));
        $formattedEnd = $endTime
            ? date('H:i:s', strtotime($endTime))
            : date('H:i:s', strtotime($startTime . ' +30 minutes'));

        // Validate Against Exceptions (Holidays) & Working Schedules
        $availabilityCheck = $this->validateSlotAvailability(
            (int) $appointment->branch_id,
            $appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null,
            $newDate,
            $formattedStart,
            $formattedEnd
        );

        if (!$availabilityCheck['available']) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => $availabilityCheck['message'],
            ];
        }

        // Clash check + update داخل transaction مع lockForUpdate
        // لمنع حالة Race Condition لو وصلوا طلبان في نفس اللحظة على نفس الـ Slot
        $updated = DB::transaction(function () use ($appointment, $newDate, $formattedStart, $formattedEnd, $data) {
            $hasOverlap = Appointment::where('branch_id', $appointment->branch_id)
                ->where('id', '!=', $appointment->id)
                ->whereDate('appointment_date', $newDate)
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->where('start_time', '<', $formattedEnd)
                ->where('end_time', '>', $formattedStart)
                ->when($appointment->clinic_staff_id, fn($q, $staffId) => $q->where('clinic_staff_id', $staffId))
                ->lockForUpdate()
                ->exists();

            if ($hasOverlap) {
                return false;
            }

            $notes = $appointment->notes;
            if (!empty($data['notes'])) {
                $notes = $notes ? ($notes . ' | ' . $data['notes']) : $data['notes'];
            }

            $appointment->update([
                'appointment_date' => $newDate,
                'start_time'       => $formattedStart,
                'end_time'         => $formattedEnd,
                'status'           => 'rescheduled',
                'notes'            => $notes,
            ]);

            return true;
        });

        if (!$updated) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.',
            ];
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تعديل موعد الكشف بنجاح دون أي تعارض.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Format a single appointment record for API output.
     *
     * @param Appointment $appointment
     * @return array<string, mixed>
     */
    public function formatAppointmentItem(Appointment $appointment): array
    {
        $statusMap = [
            'pending' => ['label' => 'قيد المراجعة والتأكيد', 'icon' => 'hourglass_top', 'badge' => 'bg-amber-500/10 text-amber-600 border-amber-500/20'],
            'confirmed' => ['label' => 'مؤكد', 'icon' => 'check_circle', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
            'checked_in' => ['label' => 'حاضر بالعيادة', 'icon' => 'how_to_reg', 'badge' => 'bg-blue-500/10 text-blue-600 border-blue-500/20'],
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

        $timeStr = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '';

        return [
            'id'                     => $appointment->id,
            'appointment_id'         => $appointment->id,
            'booking_code'           => $appointment->booking_code,
            'doctor_name'            => $appointment->doctor?->name,
            'doctor_specialty'       => $appointment->doctor?->specialty?->name,
            'avatar'                 => $appointment->doctor?->avatar
                                            ? asset('storage/' . $appointment->doctor->avatar)
                                            : null,
            'date'                   => $dateStr,
            'time'                   => $timeStr,
            'start_time'             => $appointment->start_time,
            'end_time'               => $appointment->end_time,
            'branch'                 => $appointment->branch
                                            ? ($appointment->branch->name . ($appointment->branch->address ? ' (' . $appointment->branch->address . ')' : ''))
                                            : null,
            'branch_name'            => $appointment->branch?->name,
            'notes'                  => $appointment->notes,
            'status'                 => $statusMeta['label'],
            'status_key'             => $appointment->status,
            'rejection_reason'       => $appointment->rejection_reason,
            'can_instant_reschedule' => true,
            'diagnosis'              => $appointment->status === 'completed' ? $appointment->notes : null,
            'prescription_id'        => $appointment->status === 'completed' ? 'RX-2026-' . $appointment->id : null,
            'badge_icon'             => $statusMeta['icon'],
            'badge_class'            => $statusMeta['badge'],
        ];
    }

    /**
     * التحقق من إتاحة الوقت المطلوب للحجز بالنسبة لـ:
     * 1. جدول الاستثناءات والإجازات (schedule_exceptions).
     * 2. جدول العمل الأسبوعي وساعات الورديات (schedules).
     *
     * @return array{available: bool, message: string}
     */
    protected function validateSlotAvailability(
        int $branchId,
        ?int $clinicStaffId,
        string $date,
        string $startTime,
        string $endTime
    ): array {
        // 1. التحقق من الاستثناءات المخصصة للطبيب في هذا التاريخ
        $exception = ScheduleException::where('branch_id', $branchId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->whereDate('date', $date)
            ->first();

        // لو مفيش استثناء للطبيب، نتحقق من وجود استثناء على مستوى الفرع العام
        if (!$exception) {
            $exception = ScheduleException::where('branch_id', $branchId)
                ->whereNull('clinic_staff_id')
                ->whereDate('date', $date)
                ->first();
        }

        if ($exception) {
            // يوم إجازة كاملة
            if ($exception->is_closed) {
                $reason = $exception->reason ? " ({$exception->reason})" : '';
                return [
                    'available' => false,
                    'message' => "لا يمكن إتمام الحجز، الفرع أو الطبيب في إجازة في هذا التاريخ{$reason}.",
                ];
            }

            // استثناء بتعديل ساعات العمل لهذا اليوم فقط
            if ($exception->start_time && $exception->end_time) {
                if ($startTime < $exception->start_time || $endTime > $exception->end_time) {
                    return [
                        'available' => false,
                        'message' => "الوقت المختار يقع خارج ساعات العمل الاستثنائية لهذا اليوم (ساعات العمل من {$exception->start_time} إلى {$exception->end_time}).",
                    ];
                }
                return ['available' => true, 'message' => ''];
            }
        }

        // 2. التحقق من جدول العمل الأسبوعي العادي
        $dayName = strtolower(date('l', strtotime($date))); // 'sunday', 'monday', ...

        $workingShifts = Schedule::where('branch_id', $branchId)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->when($clinicStaffId, function ($q) use ($clinicStaffId) {
                $q->where(function ($sub) use ($clinicStaffId) {
                    $sub->where('clinic_staff_id', $clinicStaffId)
                        ->orWhereNull('clinic_staff_id');
                });
            })
            ->orderByRaw('clinic_staff_id IS NULL ASC') // نفضل جدول الطبيب أولاً
            ->get();

        if ($workingShifts->isEmpty()) {
            return [
                'available' => false,
                'message' => "لا توجد ساعات عمل مجدولة للفرع أو الطبيب في هذا اليوم ({$dayName}).",
            ];
        }

        // التأكد من أن وقت الحجز المطلوب يقع بالكامل داخل إحدى الورديات المتاحة
        $isInShift = $workingShifts->contains(function ($shift) use ($startTime, $endTime) {
            return $startTime >= $shift->start_time && $endTime <= $shift->end_time;
        });

        if (!$isInShift) {
            return [
                'available' => false,
                'message' => 'الوقت المختار لا يقع ضمن أي فترة عمل نشطة في هذا اليوم.',
            ];
        }

        return ['available' => true, 'message' => ''];
    }
}
