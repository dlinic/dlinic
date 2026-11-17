<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Notification\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        if (!empty($patient->global_profile_id)) {
            $linkedIds = Patient::withoutGlobalScopes()
                ->where('global_profile_id', $patient->global_profile_id)
                ->pluck('id')
                ->all();
            if (!empty($linkedIds)) {
                $patientIds = array_values(array_unique(array_merge($patientIds, $linkedIds)));
            }
        }

        $query = Appointment::with(['branch', 'doctor', 'clinic', 'service'])
            ->where(function ($q) use ($patientIds) {
                $q->whereIn('patient_id', $patientIds);
            })
            ->when($targetClinicId, fn($q) => $q->where('clinic_id', $targetClinicId));

        if ($appointmentId) {
            $appointment = $query->where('id', $appointmentId)->first();
        } elseif ($bookingCode) {
            $appointment = $query->where('booking_code', $bookingCode)->first();
        } else {
            // Find patient's latest active/upcoming appointment for today or upcoming days
            $appointment = $query->whereDate('appointment_date', '>=', Carbon::today()->toDateString())
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->orderBy('appointment_date', 'asc')
                ->orderBy('id', 'asc')
                ->first();
        }

        if (!$appointment) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'لا يوجد موعد كشف نشط لهذا المريض.',
            ];
        }

        $dateStr = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date->format('Y-m-d');

        $clinicId = (int)$appointment->clinic_id;
        $branchId = (int)$appointment->branch_id;
        $clinicStaffId = $appointment->clinic_staff_id ? (int)$appointment->clinic_staff_id : null;

        // Ensure queue_number is populated
        $myTurn = $appointment->queue_number ? (int)$appointment->queue_number : null;
        if (!$myTurn) {
            $myTurn = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->where('id', '<=', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->count();

            if ($myTurn === 0) {
                $myTurn = 1;
            }
        }

        // Current serving patient
        $currentServing = Appointment::withoutGlobalScopes()
            ->with('patient')
            ->where('clinic_id', $clinicId)
            ->where('branch_id', $branchId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->whereDate('appointment_date', $dateStr)
            ->where('queue_status', 'in_consultation')
            ->first();

        $currentTurn = $currentServing ? (int)$currentServing->queue_number : 0;

        // Count patients ahead
        $remainingPatients = 0;
        if ($appointment->queue_status === 'in_consultation') {
            $remainingPatients = 0;
            $queueMessage = 'دورك الآن — أنت داخل غرفة الكشف حالياً.';
        } elseif ($appointment->queue_status === 'completed') {
            $remainingPatients = 0;
            $queueMessage = 'اكتمل الكشف وتمت المغادرة.';
        } elseif ($appointment->queue_status === 'on_hold') {
            $remainingPatients = 0;
            $queueMessage = 'تم وضع موعدك في الانتظار المؤقت لحين تأكيد حضورك لدى الاستقبال.';
        } else {
            $remainingPatients = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->where('queue_number', '<', $myTurn)
                ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                ->whereIn('queue_status', ['waiting', 'checked_in', 'in_consultation', 'on_hold'])
                ->count();

            $queueMessage = $remainingPatients === 0
                ? 'أنت المريض التالي مباشرة، يرجى الاستعداد.'
                : "متبقي أمامك {$remainingPatients} حالات حتى يحين دورك.";
        }

        // Average consultation duration & estimated wait time
        $avgDurationMinutes = 15;
        $estimatedMinutes = $remainingPatients * $avgDurationMinutes;
        $estimatedWaitTime = $remainingPatients === 0
            ? 'أقل من 5 دقائق'
            : ($estimatedMinutes < 60 ? "{$estimatedMinutes} دقيقة" : sprintf('%d ساعة و %d دقيقة', intdiv($estimatedMinutes, 60), $estimatedMinutes % 60));

        // Doctor status & shift times
        $doctorStatus = $currentServing
            ? 'الطبيب متواجد حالياً ويقوم بالكشف'
            : 'العيادة جاهزة وفي انتظار بدء الكشوفات';

        // Recent history (last 3 completed or active)
        $recentHistory = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('branch_id', $branchId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->whereDate('appointment_date', $dateStr)
            ->whereIn('queue_status', ['in_consultation', 'completed'])
            ->orderByRaw("CASE WHEN queue_status = 'in_consultation' THEN 0 ELSE 1 END")
            ->orderBy('queue_number', 'desc')
            ->limit(3)
            ->get()
            ->map(function ($item) {
                return [
                    'turn' => (int)($item->queue_number ?? 0),
                    'status' => $item->queue_status === 'in_consultation' ? 'داخل غرفة الكشف حالياً' : 'مكتمل وتمت المغادرة',
                    'time' => $item->called_in_at ? Carbon::parse($item->called_in_at)->translatedFormat('h:i A') : null,
                ];
            })->values()->all();

        return [
            'success' => true,
            'status_code' => 200,
            'data' => [
                'appointment_id'        => $appointment->id,
                'booking_code'          => $appointment->booking_code,
                'patient_name'          => $appointment->patient?->name,
                'doctor_name'           => $appointment->doctor?->name ?? 'الطبيب المعالج',
                'branch_name'           => $appointment->branch?->name,
                'service_title'         => $appointment->service?->title,
                'appointment_date'      => $dateStr,
                'current_turn'          => $currentTurn,
                'my_turn'               => $myTurn,
                'remaining_patients'    => $remainingPatients,
                'estimated_wait_time'   => $estimatedWaitTime,
                'queue_status'          => $appointment->queue_status ?? 'waiting',
                'is_checked_in'         => $appointment->checked_in_at !== null || $appointment->queue_status === 'checked_in',
                'checked_in_at'         => $appointment->checked_in_at?->toIso8601String(),
                'called_in_at'          => $appointment->called_in_at?->toIso8601String(),
                'served_at'             => $appointment->served_at?->toIso8601String(),
                'doctor_status'         => $doctorStatus,
                'queue_message'         => $queueMessage,
                'arrival_policy_notice' => 'يرجى التواجد بالعيادة قبل موعد دورك بـ 3 حالات على الأقل لضمان عدم تأجيل كشفك.',
                'recent_history'        => $recentHistory,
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
        $clinicId = isset($filters['clinic_id']) ? (int)$filters['clinic_id'] : (int)$staff->clinic_id;
        $date = $filters['date'] ?? Carbon::today()->toDateString();
        $branchId = isset($filters['branch_id']) ? (int)$filters['branch_id'] : null;
        $clinicStaffId = isset($filters['clinic_staff_id']) ? (int)$filters['clinic_staff_id'] : null;

        if (!$clinicStaffId && strtolower($staff->staff_type) === 'doctor') {
            $clinicStaffId = (int)$staff->id;
        }

        $search = $filters['search'] ?? null;
        $statusFilter = $filters['status'] ?? null;

        $baseQuery = Appointment::withoutGlobalScopes()
            ->with(['patient', 'doctor', 'service', 'branch'])
            ->where('clinic_id', $clinicId)
            ->whereDate('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'rejected']);

        if ($branchId) {
            $baseQuery->where('branch_id', $branchId);
        }
        if ($clinicStaffId) {
            $baseQuery->where('clinic_staff_id', $clinicStaffId);
        }

        // Search by patient name, phone, queue number, or booking code
        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('booking_code', 'LIKE', "%{$search}%")
                  ->orWhere('queue_number', $search)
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
                'waiting'         => 'في الانتظار (لم يحضر)',
                'checked_in'      => 'حاضر بالصالة جاهز للدخول',
                'in_consultation' => 'داخل غرفة الكشف حالياً',
                'on_hold'         => 'معلق مؤقتاً (متأخر)',
                'completed'       => 'مكتمل ومنتهي',
                'no_show'         => 'لم يحضر',
            ];

            return [
                'id'                 => $item->id,
                'booking_code'       => $item->booking_code,
                'queue_number'       => (int)($item->queue_number ?? 0),
                'queue_status'       => $item->queue_status ?? 'waiting',
                'queue_status_label' => $statusLabels[$item->queue_status ?? 'waiting'] ?? ($item->queue_status ?? 'waiting'),
                'is_checked_in'      => $item->checked_in_at !== null || $item->queue_status === 'checked_in',
                'is_current'         => $item->queue_status === 'in_consultation',
                'patient_id'         => $item->patient_id,
                'patient_name'       => $item->patient?->name ?? 'غير محدد',
                'patient_phone'      => $item->patient?->phone ?? '—',
                'doctor_name'        => $item->doctor?->name,
                'service_name'       => $item->service?->title,
                'time_display'       => $item->start_time ? date('h:i A', strtotime($item->start_time)) : null,
                'checked_in_at'      => $item->checked_in_at?->format('h:i A'),
                'called_in_at'       => $item->called_in_at?->format('h:i A'),
                'served_at'          => $item->served_at?->format('h:i A'),
                'notes'              => $item->notes,
            ];
        })->values()->all();

        return [
            'success' => true,
            'status_code' => 200,
            'summary' => [
                'date'                  => $date,
                'current_turn'          => $inConsultation ? (int)$inConsultation->queue_number : 0,
                'current_patient'       => $inConsultation ? [
                    'id'           => $inConsultation->id,
                    'booking_code' => $inConsultation->booking_code,
                    'queue_number' => (int)$inConsultation->queue_number,
                    'patient_name' => $inConsultation->patient?->name,
                    'called_in_at' => $inConsultation->called_in_at?->format('h:i A'),
                ] : null,
                'total_booked'          => $totalBooked,
                'checked_in_count'      => $checkedInCount,
                'waiting_count'         => $waitingCount,
                'on_hold_count'         => $onHoldCount,
                'completed_count'       => $completedCount,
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
        return DB::transaction(function () use ($staff, $appointmentId) {
            $appointment = Appointment::withoutGlobalScopes()
                ->with(['patient', 'doctor', 'clinic', 'branch'])
                ->where('clinic_id', $staff->clinic_id)
                ->lockForUpdate()
                ->find($appointmentId);

            if (!$appointment) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'الموعد المحدد غير موجود.',
                ];
            }

            if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'لا يمكن تسجيل حضور لموعد ملغي أو مرفوض.',
                ];
            }

            if (in_array($appointment->queue_status, ['in_consultation', 'completed'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'المريض مسجل بالفعل كـ ' . ($appointment->queue_status === 'completed' ? 'كشف مكتمل' : 'داخل غرفة الكشف حالياً') . '.',
                ];
            }

            $appointment->update([
                'queue_status'  => 'checked_in',
                'checked_in_at' => Carbon::now(),
            ]);

            // Send confirmation notification to patient strictly after transaction commit
            if ($appointment->patient) {
                $patient = $appointment->patient;
                $queueNumber = (int) $appointment->queue_number;
                $appointmentIdVal = (int) $appointment->id;
                DB::afterCommit(function () use ($patient, $queueNumber, $appointmentIdVal) {
                    try {
                        $this->pushNotification->sendToUser(
                            $patient,
                            'تم تأكيد الحضور',
                            "أهلاً بك في العيادة، تم تأكيد حضورك بنجاح لكشف رقم {$queueNumber}. يرجى الانتظار في الصالة حتى استدعاء دورك.",
                            [
                                'type'           => 'queue_checked_in',
                                'appointment_id' => $appointmentIdVal,
                                'queue_number'   => $queueNumber,
                            ]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Push notification check-in error: ' . $e->getMessage());
                    }
                });
            }

            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => "تم تسجيل حضور المريض (رقم الدور: {$appointment->queue_number}) بالعيادة بنجاح.",
                'data'        => [
                    'appointment_id' => $appointment->id,
                    'queue_number'   => (int)$appointment->queue_number,
                    'queue_status'   => 'checked_in',
                    'checked_in_at'  => $appointment->checked_in_at?->toIso8601String(),
                    'patient_name'   => $appointment->patient?->name,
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
        $clinicId = (int)$staff->clinic_id;
        $today = Carbon::today()->toDateString();

        if (!$clinicStaffId && strtolower($staff->staff_type) === 'doctor') {
            $clinicStaffId = (int)$staff->id;
        }

        return DB::transaction(function () use ($clinicId, $today, $branchId, $clinicStaffId) {
            // 1. Complete currently serving patient (if any)
            $currentServing = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->whereDate('appointment_date', $today)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('queue_status', 'in_consultation')
                ->lockForUpdate()
                ->first();

            if ($currentServing) {
                $currentServing->update([
                    'queue_status' => 'completed',
                    'status'       => 'completed',
                    'served_at'    => Carbon::now(),
                ]);
            }

            // 2. Select next patient to enter:
            // Priority: Checked-in patients first (physically in the clinic), ordered by queue_number
            // Secondary: Waiting patients ordered by queue_number
            $nextPatient = Appointment::withoutGlobalScopes()
                ->with(['patient', 'doctor', 'branch'])
                ->where('clinic_id', $clinicId)
                ->whereDate('appointment_date', $today)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                ->whereIn('queue_status', ['checked_in', 'waiting'])
                ->orderByRaw("CASE WHEN queue_status = 'checked_in' THEN 0 ELSE 1 END")
                ->orderBy('queue_number', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->first();

            if (!$nextPatient) {
                return [
                    'success'           => true,
                    'status_code'       => 200,
                    'message'           => 'اكتملت جميع كشوفات اليوم ولا توجد حالات بالانتظار.',
                    'current_patient'   => null,
                    'completed_patient' => $currentServing ? [
                        'id'           => $currentServing->id,
                        'queue_number' => (int)$currentServing->queue_number,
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
            $nextQueueNumber = (int)$nextPatient->queue_number;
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
                'success'           => true,
                'status_code'       => 200,
                'message'           => "تم استدعاء المريض رقم {$nextPatient->queue_number} بنجاح.",
                'current_patient'   => [
                    'id'           => $nextPatient->id,
                    'booking_code' => $nextPatient->booking_code,
                    'queue_number' => (int)$nextPatient->queue_number,
                    'patient_name' => $nextPatient->patient?->name,
                    'called_in_at' => $nextPatient->called_in_at?->format('h:i A'),
                ],
                'completed_patient' => $currentServing ? [
                    'id'           => $currentServing->id,
                    'booking_code' => $currentServing->booking_code,
                    'queue_number' => (int)$currentServing->queue_number,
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
        return DB::transaction(function () use ($staff, $appointmentId, $reason) {
            $appointment = Appointment::withoutGlobalScopes()
                ->with(['patient', 'doctor'])
                ->where('clinic_id', $staff->clinic_id)
                ->lockForUpdate()
                ->find($appointmentId);

            if (!$appointment) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'الموعد المحدد غير موجود.',
                ];
            }

            if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'لا يمكن وضع موعد ملغي أو مرفوض في الانتظار المؤقت.',
                ];
            }

            if ($appointment->queue_status === 'completed') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'المريض مسجل بالفعل ككشف مكتمل ولا يمكن تأجيله.',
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
                    try {
                        $this->pushNotification->sendToUser(
                            $patient,
                            'تأجيل الدور مؤقتاً',
                            "لقد حان دور موعدك رقم {$queueNumber} ولكن لم يتم تأكيد حضورك بالعيادة بعد. تم وضع دورك بالانتظار المؤقت لحين وصولك.",
                            [
                                'type'           => 'queue_held',
                                'appointment_id' => $appId,
                                'queue_number'   => $queueNumber,
                            ]
                        );
                    } catch (\Throwable $e) {
                        Log::warning('Push notification hold error: ' . $e->getMessage());
                    }
                });
            }

            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => "تم وضع المريض رقم {$appointment->queue_number} في قائمة الانتظار المؤقت (Hold).",
                'data'        => [
                    'appointment_id' => $appointment->id,
                    'queue_number'   => (int)$appointment->queue_number,
                    'queue_status'   => 'on_hold',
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
        return DB::transaction(function () use ($staff, $appointmentId) {
            $appointment = Appointment::withoutGlobalScopes()
                ->with(['patient', 'doctor'])
                ->where('clinic_id', $staff->clinic_id)
                ->lockForUpdate()
                ->find($appointmentId);

            if (!$appointment) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'الموعد المحدد غير موجود.',
                ];
            }

            if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'لا يمكن استعادة دور موعد ملغي أو مرفوض.',
                ];
            }

            if ($appointment->queue_status === 'completed') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'المريض مسجل بالفعل ككشف مكتمل ولا يمكن استعادته.',
                ];
            }

            $appointment->update([
                'queue_status'  => 'checked_in',
                'checked_in_at' => Carbon::now(),
            ]);

            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => "تم تسجيل حضور المريض رقم {$appointment->queue_number} وإدراجه بأولوية الدخول القادمة.",
                'data'        => [
                    'appointment_id' => $appointment->id,
                    'queue_number'   => (int)$appointment->queue_number,
                    'queue_status'   => 'checked_in',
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
        $clinicId = (int)$staff->clinic_id;

        return DB::transaction(function () use ($clinicId, $appointmentId) {
            $target = Appointment::withoutGlobalScopes()
                ->with(['patient', 'doctor'])
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->find($appointmentId);

            if (!$target) {
                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'الموعد المحدد غير موجود.',
                ];
            }

            if (in_array($target->status, ['cancelled', 'rejected', 'completed'], true) || $target->queue_status === 'completed') {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'لا يمكن استدعاء موعد مكتمل أو ملغي.',
                ];
            }

            // Complete current serving if any
            $currentServing = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $target->branch_id)
                ->when($target->clinic_staff_id, fn($q) => $q->where('clinic_staff_id', $target->clinic_staff_id))
                ->whereDate('appointment_date', $target->appointment_date)
                ->where('queue_status', 'in_consultation')
                ->where('id', '!=', $target->id)
                ->lockForUpdate()
                ->first();

            if ($currentServing) {
                $currentServing->update([
                    'queue_status' => 'completed',
                    'status'       => 'completed',
                    'served_at'    => Carbon::now(),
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
                'success'           => true,
                'status_code'       => 200,
                'message'           => "تم إدخال المريض رقم {$target->queue_number} لغرفة الكشف.",
                'current_patient'   => [
                    'id'           => $target->id,
                    'queue_number' => (int)$target->queue_number,
                    'patient_name' => $target->patient?->name,
                ],
                'completed_patient' => $currentServing ? [
                    'id'           => $currentServing->id,
                    'queue_number' => (int)$currentServing->queue_number,
                    'patient_name' => $currentServing->patient?->name,
                ] : null,
            ];
        });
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

        $approaching = Appointment::withoutGlobalScopes()
            ->with('patient')
            ->where('clinic_id', $clinicId)
            ->whereDate('appointment_date', $date)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('queue_number', $alertTurn)
            ->whereIn('queue_status', ['waiting'])
            ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
            ->first();

        if ($approaching && $approaching->patient) {
            try {
                $this->pushNotification->sendToUser(
                    $approaching->patient,
                    'اقترب موعد دورك بالعيادة',
                    "الدور الحالي عند الطبيب رقم {$currentTurn}، متبقي 3 حالات على دورك (كشف رقم {$alertTurn}). يرجى التوجه للعيادة لتأكيد حضورك لدى الاستقبال.",
                    [
                        'type'           => 'queue_approaching',
                        'appointment_id' => $approaching->id,
                        'queue_number'   => $alertTurn,
                        'current_turn'   => $currentTurn,
                    ]
                );
            } catch (\Throwable $e) {
                Log::warning('Push notification approaching error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Mark patient consultation as completed.
     */
    public function finishConsultation(ClinicStaff $staff, int $appointmentId): array
    {
        $clinicId = (int)$staff->clinic_id;

        return DB::transaction(function () use ($clinicId, $appointmentId) {
            $target = Appointment::withoutGlobalScopes()
                ->with(['patient', 'doctor'])
                ->where('clinic_id', $clinicId)
                ->lockForUpdate()
                ->find($appointmentId);

            if (!$target) {
                return ['success' => false, 'status_code' => 404, 'message' => 'الموعد المحدد غير موجود.'];
            }

            if (in_array($target->status, ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'status_code' => 422,
                    'message' => 'لا يمكن إنهاء كشف لموعد ملغي أو مرفوض.',
                ];
            }

            $target->update([
                'queue_status' => 'completed',
                'status'       => 'completed',
                'served_at'    => Carbon::now(),
            ]);

            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => "تم إنهاء كشف المريض رقم {$target->queue_number} بنجاح.",
                'data'        => [
                    'id'           => $target->id,
                    'queue_number' => (int)$target->queue_number,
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
        $clinicId = (int)$staff->clinic_id;
        $name = trim($data['patient_name'] ?? '');
        $phone = trim($data['patient_phone'] ?? '');

        if ($name === '' || $phone === '') {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => 'اسم المريض ورقم الهاتف مطلوبان لتسجيل الحضور الفوري.',
            ];
        }

        $branchId = isset($data['branch_id']) ? (int)$data['branch_id'] : ($staff->branch_id ?? null);
        if (!$branchId) {
            $branch = \Modules\Clinic\Models\Branch::where('clinic_id', $clinicId)->first();
            $branchId = $branch?->id;
        }

        $doctorId = isset($data['clinic_staff_id']) ? (int)$data['clinic_staff_id'] : null;
        if (!$doctorId && strtolower($staff->staff_type) === 'doctor') {
            $doctorId = (int)$staff->id;
        }
        if (!$doctorId) {
            $doctor = ClinicStaff::where('clinic_id', $clinicId)
                ->where('staff_type', 'doctor')
                ->first();
            $doctorId = $doctor?->id;
        }

        $serviceId = isset($data['service_id']) ? (int)$data['service_id'] : null;
        if (!$serviceId) {
            $service = \Modules\Appointment\Models\Service::where('clinic_id', $clinicId)->first();
            $serviceId = $service?->id;
        }

        $today = Carbon::today()->toDateString();
        $notes = $data['notes'] ?? 'حجز فوري بالاستقبال (Walk-in)';

        return DB::transaction(function () use ($clinicId, $branchId, $doctorId, $serviceId, $name, $phone, $today, $notes) {
            // Find or create Patient for this clinic
            $patient = Patient::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->first();

            if (!$patient) {
                $patient = Patient::create([
                    'clinic_id' => $clinicId,
                    'name' => $name,
                    'phone' => $phone,
                ]);
            }

            // Atomic sequential queue number calculation for today with row-level lock
            $maxQueue = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                ->whereDate('appointment_date', $today)
                ->lockForUpdate()
                ->max('queue_number');

            $assignedQueueNumber = ($maxQueue ? (int)$maxQueue : 0) + 1;

            $bookingCode = 'WLK-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 6));

            $appointment = Appointment::create([
                'clinic_id'        => $clinicId,
                'branch_id'        => $branchId,
                'patient_id'       => $patient->id,
                'clinic_staff_id'  => $doctorId,
                'service_id'       => $serviceId,
                'appointment_date' => $today,
                'start_time'       => Carbon::now()->format('H:i:s'),
                'end_time'         => Carbon::now()->addMinutes(15)->format('H:i:s'),
                'status'           => 'confirmed',
                'queue_number'     => $assignedQueueNumber,
                'queue_status'     => 'checked_in',
                'checked_in_at'    => Carbon::now(),
                'booking_code'     => $bookingCode,
                'payment_method'   => 'cash',
                'payment_status'   => 'unpaid',
                'notes'            => $notes,
            ]);

            return [
                'success'     => true,
                'status_code' => 201,
                'message'     => "تم تسجيل المريض بنجاح بالدور رقم {$assignedQueueNumber}.",
                'data'        => [
                    'appointment_id' => $appointment->id,
                    'booking_code'   => $appointment->booking_code,
                    'queue_number'   => (int)$appointment->queue_number,
                    'queue_status'   => 'checked_in',
                    'patient_name'   => $patient->name,
                    'patient_phone'  => $patient->phone,
                    'checked_in_at'  => $appointment->checked_in_at?->toIso8601String(),
                ],
            ];
        });
    }

    /**
     * Send instant notification to patient when their turn arrives.
     */
    protected function notifyTurnArrived(Appointment $appointment): void
    {
        if (! $appointment->patient) {
            return;
        }

        try {
            $clinicId = (int) $appointment->clinic_id;
            $queueNum = (int) $appointment->queue_number;
            $title = 'حان دورك الآن للكشف';
            $message = "تفضل بالدخول لغرفة الطبيب الآن، دورك الحالي هو رقم {$queueNum}.";
            $actionUrl = '/mobile/booking/queue-tracker?appointment_id=' . $appointment->id . '&booking_code=' . $appointment->booking_code;

            $this->pushNotification->sendToUser(
                $appointment->patient,
                $title,
                $message,
                [
                    'type'           => 'queue_turn_arrived',
                    'appointment_id' => (string) $appointment->id,
                    'queue_number'   => $queueNum,
                ]
            );

            if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id'    => $clinicId,
                    'patient_id'   => $appointment->patient_id,
                    'type'         => 'queue_turn_arrived',
                    'title'        => $title,
                    'message'      => $message,
                    'icon'         => 'door_front',
                    'color'        => 'emerald',
                    'action_url'   => $actionUrl,
                    'action_label' => 'عرض الدور',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Push notification next turn error: ' . $e->getMessage());
        }
    }
}
