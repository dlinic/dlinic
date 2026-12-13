<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\Service;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Services\PushNotificationService;
use Modules\Patient\Models\Patient;

class QueueService
{
    public function __construct(
        protected ?PushNotificationService $pushNotification = null
    ) {
        $this->pushNotification = $pushNotification ?? app(PushNotificationService::class);
    }

    // =========================================================================
    // 1. Patient Realtime Queue Tracker
    // =========================================================================

    /**
     * Get real-time queue status for a patient's appointment.
     */
    public function getPatientQueueStatus(
        Patient $patient,
        ?int $appointmentId = null,
        ?string $bookingCode = null,
        ?int $clinicId = null
    ): array {
        $targetClinicId = $clinicId ?? $patient->clinic_id;

        $patientIds = [$patient->id];
        if (! empty($patient->global_profile_id)) {
            $linkedIds = Patient::withoutGlobalScopes()
                ->where('global_profile_id', $patient->global_profile_id)
                ->pluck('id')
                ->all();
            if (! empty($linkedIds)) {
                $patientIds = array_values(array_unique(array_merge($patientIds, $linkedIds)));
            }
        }

        $query = Appointment::with(['branch', 'doctor', 'clinic', 'service'])->inClinic()
            ->where(function ($q) use ($patientIds) {
                $q->whereIn('patient_id', $patientIds);
            })
            ->when($targetClinicId, fn ($q) => $q->where('clinic_id', $targetClinicId));

        if ($appointmentId) {
            $appointment = $query->where('id', $appointmentId)->first();
        } elseif ($bookingCode) {
            // booking_code is computed (APT-<year>-<id>), not a column: match the id and the year.
            $appointment = preg_match('/^APT-(\d{4})-(\d+)$/i', trim((string) $bookingCode), $codeParts)
                ? $query->where('id', (int) $codeParts[2])->whereYear('appointment_date', (int) $codeParts[1])->first()
                : null;
        } else {
            // Find patient's latest active/upcoming appointment for today or upcoming days
            $appointment = $query->where('appointment_date', '>=', Carbon::today()->toDateString())
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->orderBy('appointment_date', 'asc')
                ->orderBy('id', 'asc')
                ->first();
        }

        if (! $appointment) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('لا يوجد موعد كشف نشط لهذا المريض.'),
            ];
        }

        $dateStr = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date->format('Y-m-d');

        $clinicId = (int) $appointment->clinic_id;
        $branchId = (int) $appointment->branch_id;
        $clinicStaffId = $appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null;

        // Ensure queue_number is populated
        $myTurn = $appointment->queue_number ? (int) $appointment->queue_number : null;
        if (! $myTurn) {
            $myTurn = Appointment::withoutGlobalScopes()->inClinic()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('appointment_date', $dateStr)
                ->where('id', '<=', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->count();

            if ($myTurn === 0) {
                $myTurn = 1;
            }
        }

        // Current serving patient
        $currentServing = Appointment::withoutGlobalScopes()->inClinic()
            ->with('patient')
            ->where('clinic_id', $clinicId)
            ->where('branch_id', $branchId)
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('appointment_date', $dateStr)
            ->where('queue_status', 'in_consultation')
            ->first();

        $currentTurn = $currentServing ? (int) $currentServing->queue_number : 0;

        // Count patients ahead
        $remainingPatients = 0;
        if ($appointment->queue_status === 'in_consultation') {
            $remainingPatients = 0;
            $queueMessage = __('دورك الآن — أنت داخل غرفة الكشف حالياً.');
        } elseif ($appointment->queue_status === 'completed') {
            $remainingPatients = 0;
            $queueMessage = __('اكتمل الكشف وتمت المغادرة.');
        } elseif ($appointment->queue_status === 'on_hold') {
            $remainingPatients = 0;
            $queueMessage = __('تم وضع موعدك في الانتظار المؤقت لحين تأكيد حضورك لدى الاستقبال.');
        } else {
            $remainingPatients = Appointment::withoutGlobalScopes()->inClinic()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('appointment_date', $dateStr)
                ->where('queue_number', '<', $myTurn)
                ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                ->whereIn('queue_status', ['waiting', 'checked_in', 'in_consultation', 'on_hold'])
                ->count();

            $queueMessage = $remainingPatients === 0
                ? __('أنت المريض التالي مباشرة، يرجى الاستعداد.')
                : __('متبقي أمامك :remaining_patients حالات حتى يحين دورك.', ['remaining_patients' => $remainingPatients]);
        }

        // Average consultation duration & estimated wait time
        $avgDurationMinutes = 15;
        $estimatedMinutes = $remainingPatients * $avgDurationMinutes;
        $estimatedWaitTime = $remainingPatients === 0
            ? __('أقل من 5 دقائق')
            : ($estimatedMinutes < 60 ? __(':estimated_minutes دقيقة', ['estimated_minutes' => $estimatedMinutes]) : sprintf(__('%d ساعة و %d دقيقة'), intdiv($estimatedMinutes, 60), $estimatedMinutes % 60));

        // Doctor status & shift times
        $doctorStatus = $currentServing
            ? __('الطبيب متواجد حالياً ويقوم بالكشف')
            : __('العيادة جاهزة وفي انتظار بدء الكشوفات');

        // Recent history (last 3 completed or active)
        $recentHistory = Appointment::withoutGlobalScopes()->inClinic()
            ->where('clinic_id', $clinicId)
            ->where('branch_id', $branchId)
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('appointment_date', $dateStr)
            ->whereIn('queue_status', ['in_consultation', 'completed'])
            ->orderByRaw("CASE WHEN queue_status = 'in_consultation' THEN 0 ELSE 1 END")
            ->orderBy('queue_number', 'desc')
            ->limit(3)
            ->get()
            ->map(function ($item) {
                return [
                    'turn' => (int) ($item->queue_number ?? 0),
                    'status' => $item->queue_status === 'in_consultation' ? __('داخل غرفة الكشف حالياً') : __('مكتمل وتمت المغادرة'),
                    'time' => $item->called_in_at ? Carbon::parse($item->called_in_at)->translatedFormat('h:i A') : null,
                ];
            })->values()->all();

        return [
            'success' => true,
            'status_code' => 200,
            'data' => [
                'appointment_id' => $appointment->id,
                'booking_code' => $appointment->booking_code,
                'patient_name' => $appointment->patient?->name,
                'doctor_name' => $appointment->doctor?->name ?? __('الطبيب المعالج'),
                'branch_name' => $appointment->branch?->name,
                'service_title' => $appointment->service?->title,
                'appointment_date' => $dateStr,
                'current_turn' => $currentTurn,
                'my_turn' => $myTurn,
                'remaining_patients' => $remainingPatients,
                'estimated_wait_time' => $estimatedWaitTime,
                'queue_status' => $appointment->queue_status ?? 'waiting',
                'is_checked_in' => $appointment->checked_in_at !== null || $appointment->queue_status === 'checked_in',
                'checked_in_at' => $appointment->checked_in_at?->toIso8601String(),
                'called_in_at' => $appointment->called_in_at?->toIso8601String(),
                'served_at' => $appointment->served_at?->toIso8601String(),
                'doctor_status' => $doctorStatus,
                'queue_message' => $queueMessage,
                'arrival_policy_notice' => __('يرجى التواجد بالعيادة قبل موعد دورك بـ 3 حالات على الأقل لضمان عدم تأجيل كشفك.'),
                'recent_history' => $recentHistory,
            ],
        ];
    }

    // =========================================================================
    // 2. Staff Queue Management Dashboard
    // =========================================================================

    /**
     * Get clinic queue list and summary for staff.
     */
    public function getStaffQueue(ClinicStaff $staff, array $filters = []): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments', 'check_in_patient', 'view_patients'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.'), 'summary' => [], 'data' => []];
        }
        if (isset($filters['clinic_id']) && (int) $filters['clinic_id'] !== (int) $staff->clinic_id) {
            return ['success' => false, 'status_code' => 403, 'message' => __('لا يمكن الوصول إلى طابور عيادة أخرى.'), 'summary' => [], 'data' => []];
        }

        $clinicId = (int) $staff->clinic_id;
        $date = $filters['date'] ?? Carbon::today()->toDateString();
        $branchId = isset($filters['branch_id']) ? (int) $filters['branch_id'] : null;
        $clinicStaffId = isset($filters['clinic_staff_id']) ? (int) $filters['clinic_staff_id'] : null;

        if (! $clinicStaffId && strtolower($staff->staff_type) === 'doctor') {
            $clinicStaffId = (int) $staff->id;
        }
        if (strtolower($staff->staff_type) === 'doctor') {
            $clinicStaffId = (int) $staff->id;
        }

        $search = $filters['search'] ?? null;
        $statusFilter = $filters['status'] ?? null;

        $baseQuery = Appointment::withoutGlobalScopes()->inClinic()
            ->with(['patient', 'doctor', 'service', 'branch'])
            ->where('clinic_id', $clinicId)
            ->where('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'rejected']);
        $this->scopeQueueAppointments($baseQuery, $staff);

        if ($branchId) {
            $baseQuery->where('branch_id', $branchId);
        }
        if ($clinicStaffId) {
            $baseQuery->where('clinic_staff_id', $clinicStaffId);
        }

        // Search by patient name, phone, queue number, or booking code
        if (! empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                // booking_code is computed (APT-<year>-<id>), not a column: search by its id part.
                $q->where('queue_number', $search)
                    ->when(preg_match('/^APT-\d{4}-0*(\d+)$/i', trim((string) $search), $codeParts) === 1, fn ($idQuery) => $idQuery->orWhere('id', (int) $codeParts[1]))
                    ->orWhereHas('patient', function ($pq) use ($search) {
                        $pq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                    });
            });
        }

        $allTodayAppointments = (clone $baseQuery)->get();

        // Calculate summary metrics
        $totalBooked = $allTodayAppointments->count();
        $checkedInCount = $allTodayAppointments->where('queue_status', 'checked_in')->count();
        $inConsultation = $allTodayAppointments->firstWhere('queue_status', 'in_consultation');
        $completedCount = $allTodayAppointments->where('queue_status', 'completed')->count();
        $onHoldCount = $allTodayAppointments->where('queue_status', 'on_hold')->count();
        $waitingCount = $allTodayAppointments->where('queue_status', 'waiting')->count();

        // Filter list if specific status is requested
        $listQuery = clone $baseQuery;
        if ($statusFilter && $statusFilter !== 'all') {
            $listQuery->where('queue_status', $statusFilter);
        }

        // Ordered queue list: in_consultation first, then checked_in, then waiting, on_hold, completed
        $queueItems = $listQuery->orderByRaw("
            CASE 
                WHEN queue_status = 'in_consultation' THEN 1
                WHEN queue_status = 'checked_in' THEN 2
                WHEN queue_status = 'waiting' THEN 3
                WHEN queue_status = 'on_hold' THEN 4
                ELSE 5
            END ASC
        ")
            ->orderBy('queue_number', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (Appointment $item) {
                $statusLabels = [
                    'waiting' => __('في الانتظار (لم يحضر)'),
                    'checked_in' => __('حاضر بالصالة جاهز للدخول'),
                    'in_consultation' => __('داخل غرفة الكشف حالياً'),
                    'on_hold' => __('معلق مؤقتاً (متأخر)'),
                    'completed' => __('مكتمل ومنتهي'),
                    'no_show' => __('لم يحضر'),
                ];

                return [
                    'id' => $item->id,
                    'booking_code' => $item->booking_code,
                    'queue_number' => (int) ($item->queue_number ?? 0),
                    'queue_status' => $item->queue_status ?? 'waiting',
                    'queue_status_label' => $statusLabels[$item->queue_status ?? 'waiting'] ?? ($item->queue_status ?? 'waiting'),
                    'is_checked_in' => $item->checked_in_at !== null || $item->queue_status === 'checked_in',
                    'is_current' => $item->queue_status === 'in_consultation',
                    'patient_id' => $item->patient_id,
                    'patient_name' => $item->patient?->name ?? __('غير محدد'),
                    'patient_family_label' => \App\Support\Family\FamilyAccess::guardianLabel($item->patient),
                    'patient_phone' => \App\Support\Family\FamilyAccess::contactPhone($item->patient) ?? '—',
                    'doctor_name' => $item->doctor?->name,
                    'service_name' => $item->service?->title,
                    'time_display' => $item->start_time ? date('h:i A', strtotime($item->start_time)) : null,
                    'checked_in_at' => $item->checked_in_at?->format('h:i A'),
                    'called_in_at' => $item->called_in_at?->format('h:i A'),
                    'served_at' => $item->served_at?->format('h:i A'),
                    'notes' => $item->notes,
                ];
            })->values()->all();

        return [
            'success' => true,
            'status_code' => 200,
            'summary' => [
                'date' => $date,
                'current_turn' => $inConsultation ? (int) $inConsultation->queue_number : 0,
                'current_patient' => $inConsultation ? [
                    'id' => $inConsultation->id,
                    'booking_code' => $inConsultation->booking_code,
                    'queue_number' => (int) $inConsultation->queue_number,
                    'patient_name' => $inConsultation->patient?->name,
                    'called_in_at' => $inConsultation->called_in_at?->format('h:i A'),
                ] : null,
                'total_booked' => $totalBooked,
                'checked_in_count' => $checkedInCount,
                'waiting_count' => $waitingCount,
                'on_hold_count' => $onHoldCount,
                'completed_count' => $completedCount,
            ],
            'data' => $queueItems,
        ];
    }

    // =========================================================================
    // 3. Reception Patient Check-In
    // =========================================================================

    /**
     * Mark a patient as arrived at the clinic reception.
     */
    public function checkInPatient(ClinicStaff $staff, int $appointmentId): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments', 'check_in_patient'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }

        return DB::transaction(function () use ($staff, $appointmentId) {
            $appointment = Appointment::withoutGlobalScopes()->inClinic()
                ->with(['patient', 'doctor', 'clinic', 'branch'])
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->lockForUpdate()
                ->find($appointmentId);

            if (! $appointment) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => __('الموعد المحدد غير موجود.'),
                ];
            }

            if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('لا يمكن تسجيل حضور لموعد ملغي أو مرفوض.'),
                ];
            }

            if (in_array($appointment->queue_status, ['in_consultation', 'completed'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('المريض مسجل بالفعل كـ ').($appointment->queue_status === 'completed' ? __('كشف مكتمل') : __('داخل غرفة الكشف حالياً')).'.',
                ];
            }

            $appointment->update([
                'queue_status' => 'checked_in',
                'checked_in_at' => Carbon::now(),
            ]);

            // Send confirmation notification to patient strictly after transaction commit
            if ($appointment->patient) {
                $patient = $appointment->patient;
                $queueNumber = (int) $appointment->queue_number;
                $appointmentIdVal = (int) $appointment->id;
                DB::afterCommit(function () use ($patient, $queueNumber, $appointmentIdVal) {
                    $localeGuard = $this->pushNotification->speakToUser($patient);
                    try {
                        $this->pushNotification->sendToUser(
                            $patient,
                            __('تم تأكيد الحضور'),
                            __('أهلاً بك في العيادة، تم تأكيد حضورك بنجاح لكشف رقم :queue_number. يرجى الانتظار في الصالة حتى استدعاء دورك.', ['queue_number' => $queueNumber]),
                            [
                                'type' => 'queue_checked_in',
                                'appointment_id' => $appointmentIdVal,
                                'queue_number' => $queueNumber,
                            ]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Push notification check-in error: '.$e->getMessage());
                    }
                });
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم تسجيل حضور المريض (رقم الدور: :queue_number) بالعيادة بنجاح.', ['queue_number' => $appointment->queue_number]),
                'data' => [
                    'appointment_id' => $appointment->id,
                    'queue_number' => (int) $appointment->queue_number,
                    'queue_status' => 'checked_in',
                    'checked_in_at' => $appointment->checked_in_at?->toIso8601String(),
                    'patient_name' => $appointment->patient?->name,
                ],
            ];
        });
    }

    // =========================================================================
    // 4. Advance to Next Patient (Next Turn)
    // =========================================================================

    /**
     * Advance the queue to the next patient.
     * Accessible by Doctor, Receptionist, or Nurse.
     */
    public function callNextPatient(
        ClinicStaff $staff,
        ?int $branchId = null,
        ?int $clinicStaffId = null
    ): array {
        if (! $this->canManageQueue($staff, ['manage_appointments'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }
        $clinicId = (int) $staff->clinic_id;
        $today = Carbon::today()->toDateString();

        if (strtolower($staff->staff_type) === 'doctor') {
            $clinicStaffId = (int) $staff->id;
        }
        if ($branchId && ! $this->staffCanUseBranch($staff, $branchId)) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور هذا الفرع.')];
        }
        if ($clinicStaffId && ! ClinicStaff::withoutGlobalScopes()
            ->where('id', $clinicStaffId)
            ->where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->where('is_active', true)
            ->exists()) {
            return ['success' => false, 'status_code' => 422, 'message' => __('الطبيب المحدد غير صالح لهذه العيادة.')];
        }
        if ($clinicStaffId && $branchId) {
            $selectedDoctor = ClinicStaff::withoutGlobalScopes()->find($clinicStaffId);
            if ($selectedDoctor && ! $this->staffCanUseBranch($selectedDoctor, $branchId)) {
                return ['success' => false, 'status_code' => 422, 'message' => __('الطبيب المحدد غير مرتبط بالفرع المختار.')];
            }
        }

        return DB::transaction(function () use ($staff, $clinicId, $today, $branchId, $clinicStaffId) {
            // 1. Complete currently serving patient (if any)
            $currentServing = Appointment::withoutGlobalScopes()->inClinic()
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->where('appointment_date', $today)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('queue_status', 'in_consultation')
                ->lockForUpdate()
                ->first();

            if ($currentServing) {
                $currentServing->update([
                    'queue_status' => 'completed',
                    'status' => 'completed',
                    'served_at' => Carbon::now(),
                ]);
            }

            // 2. Select next patient to enter:
            // Priority: Checked-in patients first (physically in the clinic), ordered by queue_number
            // Secondary: Waiting patients ordered by queue_number
            $nextPatient = Appointment::withoutGlobalScopes()->inClinic()
                ->with(['patient', 'doctor', 'branch'])
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->where('appointment_date', $today)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                ->whereIn('queue_status', ['checked_in', 'waiting'])
                ->orderByRaw("CASE WHEN queue_status = 'checked_in' THEN 0 ELSE 1 END")
                ->orderBy('queue_number', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->first();

            if (! $nextPatient) {
                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => __('اكتملت جميع كشوفات اليوم ولا توجد حالات بالانتظار.'),
                    'current_patient' => null,
                    'completed_patient' => $currentServing ? [
                        'id' => $currentServing->id,
                        'queue_number' => (int) $currentServing->queue_number,
                        'patient_name' => $currentServing->patient?->name,
                    ] : null,
                ];
            }

            // 3. Mark next patient as in_consultation
            $nextPatient->update([
                'queue_status' => 'in_consultation',
                'called_in_at' => Carbon::now(),
            ]);

            // Notify called patient and approaching patient strictly after transaction commit
            $nextQueueNumber = (int) $nextPatient->queue_number;
            DB::afterCommit(function () use ($nextPatient, $nextQueueNumber, $clinicId, $branchId, $clinicStaffId, $today) {
                $this->notifyTurnArrived($nextPatient);
                $this->notifyApproachingPatient(
                    $nextQueueNumber,
                    $clinicId,
                    $branchId,
                    $clinicStaffId,
                    $today
                );
            });

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم استدعاء المريض رقم :queue_number بنجاح.', ['queue_number' => $nextPatient->queue_number]),
                'current_patient' => [
                    'id' => $nextPatient->id,
                    'booking_code' => $nextPatient->booking_code,
                    'queue_number' => (int) $nextPatient->queue_number,
                    'patient_name' => $nextPatient->patient?->name,
                    'called_in_at' => $nextPatient->called_in_at?->format('h:i A'),
                ],
                'completed_patient' => $currentServing ? [
                    'id' => $currentServing->id,
                    'booking_code' => $currentServing->booking_code,
                    'queue_number' => (int) $currentServing->queue_number,
                    'patient_name' => $currentServing->patient?->name,
                ] : null,
            ];
        });
    }

    // =========================================================================
    // 5. Hold / Delay Late Patient
    // =========================================================================

    /**
     * Put an absent/late patient on hold so queue is not blocked.
     */
    public function holdPatient(ClinicStaff $staff, int $appointmentId, ?string $reason = null): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }

        return DB::transaction(function () use ($staff, $appointmentId) {
            $appointment = Appointment::withoutGlobalScopes()->inClinic()
                ->with(['patient', 'doctor'])
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->lockForUpdate()
                ->find($appointmentId);

            if (! $appointment) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => __('الموعد المحدد غير موجود.'),
                ];
            }

            if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('لا يمكن وضع موعد ملغي أو مرفوض في الانتظار المؤقت.'),
                ];
            }

            if ($appointment->queue_status === 'completed') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('المريض مسجل بالفعل ككشف مكتمل ولا يمكن تأجيله.'),
                ];
            }

            $appointment->update([
                'queue_status' => 'on_hold',
            ]);

            if ($appointment->patient) {
                $patient = $appointment->patient;
                $queueNumber = (int) $appointment->queue_number;
                $appId = (int) $appointment->id;
                DB::afterCommit(function () use ($patient, $queueNumber, $appId) {
                    $localeGuard = $this->pushNotification->speakToUser($patient);
                    try {
                        $this->pushNotification->sendToUser(
                            $patient,
                            __('تأجيل الدور مؤقتاً'),
                            __('لقد حان دور موعدك رقم :queue_number ولكن لم يتم تأكيد حضورك بالعيادة بعد. تم وضع دورك بالانتظار المؤقت لحين وصولك.', ['queue_number' => $queueNumber]),
                            [
                                'type' => 'queue_held',
                                'appointment_id' => $appId,
                                'queue_number' => $queueNumber,
                            ]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Push notification hold error: '.$e->getMessage());
                    }
                });
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم وضع المريض رقم :queue_number في قائمة الانتظار المؤقت (Hold).', ['queue_number' => $appointment->queue_number]),
                'data' => [
                    'appointment_id' => $appointment->id,
                    'queue_number' => (int) $appointment->queue_number,
                    'queue_status' => 'on_hold',
                ],
            ];
        });
    }

    // =========================================================================
    // 6. Recall Held Patient (When Arrived)
    // =========================================================================

    /**
     * Recall a previously held patient when they finally arrive at clinic.
     */
    public function recallPatient(ClinicStaff $staff, int $appointmentId): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }

        return DB::transaction(function () use ($staff, $appointmentId) {
            $appointment = Appointment::withoutGlobalScopes()->inClinic()
                ->with(['patient', 'doctor'])
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->lockForUpdate()
                ->find($appointmentId);

            if (! $appointment) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => __('الموعد المحدد غير موجود.'),
                ];
            }

            if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('لا يمكن استعادة دور موعد ملغي أو مرفوض.'),
                ];
            }

            if ($appointment->queue_status === 'completed') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('المريض مسجل بالفعل ككشف مكتمل ولا يمكن استعادته.'),
                ];
            }

            $appointment->update([
                'queue_status' => 'checked_in',
                'checked_in_at' => Carbon::now(),
            ]);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم تسجيل حضور المريض رقم :queue_number وإدراجه بأولوية الدخول القادمة.', ['queue_number' => $appointment->queue_number]),
                'data' => [
                    'appointment_id' => $appointment->id,
                    'queue_number' => (int) $appointment->queue_number,
                    'queue_status' => 'checked_in',
                ],
            ];
        });
    }

    // =========================================================================
    // 7. Call Specific Patient Directly (Manual / Emergency)
    // =========================================================================

    /**
     * Call a specific patient directly into consultation (Emergency or Manual priority).
     */
    public function callSpecificPatient(ClinicStaff $staff, int $appointmentId): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }
        $clinicId = (int) $staff->clinic_id;

        return DB::transaction(function () use ($staff, $appointmentId) {
            $target = Appointment::withoutGlobalScopes()->inClinic()
                ->with(['patient', 'doctor'])
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->lockForUpdate()
                ->find($appointmentId);

            if (! $target) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => __('الموعد المحدد غير موجود.'),
                ];
            }

            if (in_array($target->status, ['cancelled', 'rejected', 'completed'], true) || $target->queue_status === 'completed') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('لا يمكن استدعاء موعد مكتمل أو ملغي.'),
                ];
            }

            // Complete current serving if any
            $currentServing = Appointment::withoutGlobalScopes()->inClinic()
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->where('branch_id', $target->branch_id)
                ->where('clinic_staff_id', $target->clinic_staff_id)
                ->where('appointment_date', $target->appointment_date instanceof \Carbon\Carbon ? $target->appointment_date->toDateString() : $target->appointment_date)
                ->where('queue_status', 'in_consultation')
                ->where('id', '!=', $target->id)
                ->lockForUpdate()
                ->first();

            if ($currentServing) {
                $currentServing->update([
                    'queue_status' => 'completed',
                    'status' => 'completed',
                    'served_at' => Carbon::now(),
                ]);
            }

            $target->update([
                'queue_status' => 'in_consultation',
                'called_in_at' => Carbon::now(),
            ]);

            // Notify called patient directly strictly after transaction commit
            DB::afterCommit(function () use ($target) {
                $this->notifyTurnArrived($target);
            });

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم إدخال المريض رقم :queue_number لغرفة الكشف.', ['queue_number' => $target->queue_number]),
                'current_patient' => [
                    'id' => $target->id,
                    'queue_number' => (int) $target->queue_number,
                    'patient_name' => $target->patient?->name,
                ],
                'completed_patient' => $currentServing ? [
                    'id' => $currentServing->id,
                    'queue_number' => (int) $currentServing->queue_number,
                    'patient_name' => $currentServing->patient?->name,
                ] : null,
            ];
        });
    }

    /**
     * The queue's bell: tell a waiting patient their turn is next, as a real push to their
     * phone (it rings and vibrates there) plus the card in their app's notifications.
     */
    public function alertPatient(ClinicStaff $staff, int $appointmentId): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments', 'check_in_patient'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }

        $appointment = Appointment::withoutGlobalScopes()->inClinic()
            ->with(['patient', 'clinic'])
            ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
            ->find($appointmentId);

        if (! $appointment) {
            return ['success' => false, 'status_code' => 404, 'message' => __('الموعد المحدد غير موجود.')];
        }

        if (in_array($appointment->status, ['cancelled', 'rejected', 'completed', 'no_show'], true)
            || in_array($appointment->queue_status, ['in_consultation', 'completed'], true)) {
            return ['success' => false, 'status_code' => 422, 'message' => __('لا يمكن تنبيه مريض خارج قائمة الانتظار.')];
        }

        if (! $appointment->patient_id || empty($this->pushNotification->getPatientTokens((int) $appointment->patient_id))) {
            return ['success' => false, 'status_code' => 422, 'message' => __('المريض لا يستخدم التطبيق على هاتفه، لا يمكن إرسال إشعار له.')];
        }

        // One ring at a time: a double tap does not buzz the patient twice.
        if (! \Illuminate\Support\Facades\Cache::add('queue_bell:'.$appointment->id, true, 30)) {
            return ['success' => false, 'status_code' => 429, 'message' => __('تم تنبيه المريض للتو، انتظر قليلاً قبل التنبيه مرة أخرى.')];
        }

        $localeGuard = $this->pushNotification->speakToUser($appointment->patient);
        try {
            $this->pushNotification->notifyQueueTurnProgress($appointment, (int) $appointment->queue_number, 1);
        } catch (\Throwable $e) {
            Log::warning('Push notification queue bell error: '.$e->getMessage());

            return ['success' => false, 'status_code' => 500, 'message' => __('تعذر إرسال الإشعار، حاول مرة أخرى.')];
        }
        unset($localeGuard);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم إرسال إشعار واهتزاز لهاتف المريض :name (رقم :queue_number).', [
                'name' => $appointment->patient?->name,
                'queue_number' => (int) $appointment->queue_number,
            ]),
        ];
    }

    // =========================================================================
    // Helper: Smart Notification when Turn is 3 away
    // =========================================================================

    /**
     * Send approaching turn notification to patient 3 turns away.
     */
    protected function notifyApproachingPatient(
        int $currentTurn,
        int $clinicId,
        ?int $branchId,
        ?int $clinicStaffId,
        string $date
    ): void {
        $alertTurn = $currentTurn + 3;

        $approaching = Appointment::withoutGlobalScopes()->inClinic()
            ->with('patient')
            ->where('clinic_id', $clinicId)
            ->where('appointment_date', $date)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('queue_number', $alertTurn)
            ->whereIn('queue_status', ['waiting'])
            ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
            ->first();

        if ($approaching && $approaching->patient) {
            $localeGuard = $this->pushNotification->speakToUser($approaching->patient);
            try {
                $this->pushNotification->sendToUser(
                    $approaching->patient,
                    __('اقترب موعد دورك بالعيادة'),
                    __('الدور الحالي عند الطبيب رقم :current_turn، متبقي 3 حالات على دورك (كشف رقم :alert_turn). يرجى التوجه للعيادة لتأكيد حضورك لدى الاستقبال.', ['current_turn' => $currentTurn, 'alert_turn' => $alertTurn]),
                    [
                        'type' => 'queue_approaching',
                        'appointment_id' => $approaching->id,
                        'queue_number' => $alertTurn,
                        'current_turn' => $currentTurn,
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Push notification approaching error: '.$e->getMessage());
            }
        }
    }

    /**
     * Mark patient consultation as completed.
     */
    public function finishConsultation(ClinicStaff $staff, int $appointmentId): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بإدارة طابور العيادة.')];
        }
        $clinicId = (int) $staff->clinic_id;

        return DB::transaction(function () use ($staff, $appointmentId) {
            $target = Appointment::withoutGlobalScopes()->inClinic()
                ->with(['patient', 'doctor'])
                ->where(fn ($query) => $this->scopeQueueAppointments($query, $staff))
                ->lockForUpdate()
                ->find($appointmentId);

            if (! $target) {
                return ['success' => false, 'status_code' => 404, 'message' => __('الموعد المحدد غير موجود.')];
            }

            if (in_array($target->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => __('لا يمكن إنهاء كشف لموعد ملغي أو مرفوض.'),
                ];
            }

            $target->update([
                'queue_status' => 'completed',
                'status' => 'completed',
                'served_at' => Carbon::now(),
            ]);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم إنهاء كشف المريض رقم :queue_number بنجاح.', ['queue_number' => $target->queue_number]),
                'data' => [
                    'id' => $target->id,
                    'queue_number' => (int) $target->queue_number,
                    'queue_status' => 'completed',
                ],
            ];
        });
    }

    /**
     * Register a walk-in patient directly into today's queue atomically.
     */
    public function registerWalkIn(ClinicStaff $staff, array $data): array
    {
        if (! $this->canManageQueue($staff, ['manage_appointments'])) {
            return ['success' => false, 'status_code' => 403, 'message' => __('غير مصرح بتسجيل مريض في الطابور.')];
        }
        $clinicId = (int) $staff->clinic_id;
        $name = trim($data['patient_name'] ?? '');
        $phone = trim($data['patient_phone'] ?? '');

        if ($name === '' || $phone === '') {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => __('اسم المريض ورقم الهاتف مطلوبان لتسجيل الحضور الفوري.'),
            ];
        }

        $branchId = isset($data['branch_id']) ? (int) $data['branch_id'] : ($staff->branch_id ? (int) $staff->branch_id : null);
        if (! $branchId) {
            $assignedBranches = $this->assignedBranchIds($staff);
            $branchId = count($assignedBranches) === 1 ? $assignedBranches[0] : null;
        }
        if (! $branchId || ! $this->staffCanUseBranch($staff, $branchId)) {
            return ['success' => false, 'status_code' => 422, 'message' => __('يرجى اختيار فرع مصرح به لتسجيل الحضور الفوري.')];
        }

        $isDoctor = strtolower((string) $staff->staff_type) === 'doctor';
        $doctorId = isset($data['clinic_staff_id']) ? (int) $data['clinic_staff_id'] : null;
        if ($isDoctor) {
            $doctorId = (int) $staff->id;
        }
        if (! $doctorId) {
            return ['success' => false, 'status_code' => 422, 'message' => __('يرجى اختيار الطبيب المسؤول عن المريض.')];
        }
        $doctor = ClinicStaff::withoutGlobalScopes()
            ->whereKey($doctorId)
            ->where('clinic_id', $clinicId)
            ->where('staff_type', 'doctor')
            ->where('is_active', true)
            ->first();
        if (! $doctor || ($isDoctor && (int) $doctor->id !== (int) $staff->id)) {
            return ['success' => false, 'status_code' => 422, 'message' => __('الطبيب المحدد غير صالح لهذه العيادة.')];
        }
        if (! $this->staffCanUseBranch($doctor, $branchId)) {
            return ['success' => false, 'status_code' => 422, 'message' => __('الطبيب المحدد غير مرتبط بالفرع المختار.')];
        }

        $serviceId = isset($data['service_id']) ? (int) $data['service_id'] : null;
        if (! $serviceId) {
            return ['success' => false, 'status_code' => 422, 'message' => __('يرجى اختيار الخدمة الطبية المطلوبة.')];
        }
        $service = Service::withoutGlobalScopes()
            ->whereKey($serviceId)
            ->where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $branchId))
            ->first();
        if (! $service) {
            return ['success' => false, 'status_code' => 422, 'message' => __('الخدمة غير متاحة في الفرع المختار.')];
        }

        $today = Carbon::today()->toDateString();
        $notes = $data['notes'] ?? 'حجز فوري بالاستقبال (Walk-in)';
        $durationMinutes = max(1, (int) ($service->estimated_duration ?: 15));

        return DB::transaction(function () use ($clinicId, $branchId, $doctorId, $serviceId, $name, $phone, $today, $notes, $durationMinutes) {
            // Find or create Patient for this clinic
            $patient = Patient::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->first();

            if (! $patient) {
                $patient = Patient::create([
                    'clinic_id' => $clinicId,
                    'name' => $name,
                    'phone' => $phone,
                ]);
            }

            // Atomic sequential queue number calculation for today with row-level lock
            $maxQueue = Appointment::withoutGlobalScopes()->inClinic()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                ->where('appointment_date', $today)
                ->lockForUpdate()
                ->max('queue_number');

            $assignedQueueNumber = ($maxQueue ? (int) $maxQueue : 0) + 1;

            $bookingCode = 'WLK-'.strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));

            $appointment = Appointment::create([
                'clinic_id' => $clinicId,
                'branch_id' => $branchId,
                'patient_id' => $patient->id,
                'clinic_staff_id' => $doctorId,
                'service_id' => $serviceId,
                'appointment_date' => $today,
                'start_time' => Carbon::now()->format('H:i:s'),
                'end_time' => Carbon::now()->addMinutes($durationMinutes)->format('H:i:s'),
                'status' => 'confirmed',
                'queue_number' => $assignedQueueNumber,
                'queue_status' => 'checked_in',
                'checked_in_at' => Carbon::now(),
                'booking_code' => $bookingCode,
                'payment_method' => 'cash',
                'payment_status' => 'unpaid',
                'notes' => $notes,
            ]);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => __('تم تسجيل المريض بنجاح بالدور رقم :assigned_queue_number.', ['assigned_queue_number' => $assignedQueueNumber]),
                'data' => [
                    'appointment_id' => $appointment->id,
                    'booking_code' => $appointment->booking_code,
                    'queue_number' => (int) $appointment->queue_number,
                    'queue_status' => 'checked_in',
                    'patient_name' => $patient->name,
                    'patient_phone' => $patient->phone,
                    'checked_in_at' => $appointment->checked_in_at?->toIso8601String(),
                ],
            ];
        });
    }

    private function canManageQueue(ClinicStaff $staff, array $permissions = ['manage_appointments']): bool
    {
        if (! $staff->is_active || ! $staff->clinic_id) {
            return false;
        }

        if (strtolower((string) $staff->staff_type) === 'doctor') {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($staff->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    private function assignedBranchIds(ClinicStaff $staff): array
    {
        $staff->loadMissing('branches');
        $branchIds = $staff->branches->modelKeys();

        if ($branchIds === [] && $staff->branch_id) {
            $branchIds = [(int) $staff->branch_id];
        }
        if ($branchIds === [] && strtolower((string) $staff->staff_type) === 'doctor') {
            $branchIds = $staff->schedules()
                ->whereNotNull('branch_id')
                ->distinct()
                ->pluck('branch_id')
                ->all();
        }

        return array_values(array_unique(array_map('intval', $branchIds)));
    }

    private function staffCanUseBranch(ClinicStaff $staff, int $branchId): bool
    {
        if (! Branch::withoutGlobalScopes()->whereKey($branchId)->where('clinic_id', $staff->clinic_id)->exists()) {
            return false;
        }

        $assignedBranchIds = $this->assignedBranchIds($staff);
        if (strtolower((string) $staff->staff_type) === 'doctor' && $assignedBranchIds === []) {
            return false;
        }

        return $assignedBranchIds === [] || in_array($branchId, $assignedBranchIds, true);
    }

    private function scopeQueueAppointments(Builder $query, ClinicStaff $staff): Builder
    {
        $query->where('clinic_id', $staff->clinic_id);

        $isDoctor = strtolower((string) $staff->staff_type) === 'doctor';
        if ($isDoctor) {
            $query->where('clinic_staff_id', $staff->id);
        } else {
            $branchIds = $this->assignedBranchIds($staff);
            if ($branchIds !== []) {
                $query->whereIn('branch_id', $branchIds);
            }
        }

        return $query;
    }

    /**
     * Send instant notification to patient when their turn arrives.
     */
    protected function notifyTurnArrived(Appointment $appointment): void
    {
        if (! $appointment->patient) {
            return;
        }

        $localeGuard = $this->pushNotification->speakToUser($appointment->patient);
        try {
            $clinicId = (int) $appointment->clinic_id;
            $queueNum = (int) $appointment->queue_number;
            $title = __('حان دورك الآن للكشف');
            $message = __('تفضل بالدخول لغرفة الطبيب الآن، دورك الحالي هو رقم :queue_num.', ['queue_num' => $queueNum]);
            $actionUrl = '/mobile/booking/queue-tracker?appointment_id='.$appointment->id.'&booking_code='.$appointment->booking_code;

            $this->pushNotification->sendToUser(
                $appointment->patient,
                $title,
                $message,
                [
                    'type' => 'queue_turn_arrived',
                    'appointment_id' => (string) $appointment->id,
                    'queue_number' => $queueNum,
                ]
            );

            if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $clinicId,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'queue_turn_arrived',
                    'title' => $title,
                    'message' => $message,
                    'icon' => 'door_front',
                    'color' => 'emerald',
                    'action_url' => $actionUrl,
                    'action_label' => __('عرض الدور'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Push notification next turn error: '.$e->getMessage());
        }
    }
}
