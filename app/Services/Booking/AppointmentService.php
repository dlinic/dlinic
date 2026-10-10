<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\Services\PaymentManager;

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

        // Clean any expired pending appointments for this clinic to release slots & capacity
        $this->cancelExpiredPaymentAppointments($clinicId);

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

        // 5.5 Validate booking window & check clinic approval
        $notes = $data['notes'] ?? null;
        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        $requiresApproval = $setting ? (bool) $setting->requires_approval : false;
        $isStaffUser = $actingUser instanceof ClinicStaff;
        $needsClinicApproval = $requiresApproval && !$isStaffUser;

        // Abuse Check: patients with >= 3 expired/unpaid cancellations in past 30 days
        $abuseCount = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->where('status', 'rejected')
            ->where('rejection_reason', 'LIKE', '%مهلة السداد%')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        if ($abuseCount >= 3 && !$isStaffUser) {
            $needsClinicApproval = true;
            $notes = ($notes ? $notes . ' | ' : '') . 'تنبيه نظام: تم تحويل الحجز للموافقة المسبقة بسبب تكرار عدم سداد 3 حجوزات سابقة خلال 30 يوماً.';
        }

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

        // 7. Follow-Up Detection & Pricing
        $followupWindow = $setting ? (int) ($setting->followup_window_days ?? 14) : 14;
        $followupFee = $setting ? (float) ($setting->followup_fee ?? 0.00) : 0.00;
        $isFollowup = !empty($data['is_followup']);
        $consultationType = ($data['consultation_type'] ?? (!empty($data['is_video_call']) ? 'video_call' : 'in_clinic'));

        if (!$isFollowup && $followupWindow > 0) {
            $hasRecentCompleted = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('status', 'completed')
                ->where('appointment_date', '>=', Carbon::parse($date)->subDays($followupWindow)->format('Y-m-d'))
                ->exists();

            if ($hasRecentCompleted) {
                $isFollowup = true;
            }
        }

        // 8. Build notes & check payment method
        $serviceId = isset($data['service_id']) && !empty($data['service_id']) ? (int)$data['service_id'] : null;

        $requestedMethod = $data['payment_method'] ?? 'cash';
        $isOnlinePayment = in_array($requestedMethod, ['online_paymob', 'card', 'wallet'], true);

        // Calculate amount
        $amount = 0.0;
        if ($isFollowup) {
            $amount = $followupFee;
        } elseif ($serviceId) {
            $service = Service::find($serviceId);
            $amount = (float) ($service?->price ?? 0.0);
        }
        if (!$isFollowup && $amount <= 0.0) {
            $amount = 100.0; // Default consultation fee
        }

        $isFreeFollowup = ($isFollowup && $amount <= 0.0);

        $clinic = Clinic::find($clinicId);
        if ($isOnlinePayment && !$isFreeFollowup) {
            if (!$clinic || !$clinic->hasOnlinePaymentsEnabled()) {
                return $this->error(422, 'الدفع الإلكتروني غير متاح لهذه العيادة بناءً على باقتها الحالية أو إعدادات البوابة.');
            }
        }

        // Deposit calculations
        $depositAmount = null;
        $remainingAmount = null;
        $amountToChargeOnline = $amount;

        if ($isOnlinePayment && !$isFreeFollowup && $amount > 0) {
            $depType = $setting ? (string) ($setting->deposit_type ?? 'none') : 'none';
            $depVal  = $setting ? (float) ($setting->deposit_amount ?? 0.0) : 0.0;

            if ($depType === 'fixed' && $depVal > 0) {
                $depositAmount = min($depVal, $amount);
                $remainingAmount = $amount - $depositAmount;
                $amountToChargeOnline = $depositAmount;
            } elseif ($depType === 'percentage' && $depVal > 0) {
                $depositAmount = round(($depVal / 100) * $amount, 2);
                $remainingAmount = $amount - $depositAmount;
                $amountToChargeOnline = $depositAmount;
            } else {
                $depositAmount = $amount;
                $remainingAmount = 0.0;
                $amountToChargeOnline = $amount;
            }
        }

        $bookedByType = $isStaffUser ? 'staff' : 'patient';
        $bookedById = $actingUser && isset($actingUser->id) ? (int) $actingUser->id : $patientId;

        // 9. Clash/Capacity check + create (atomic)
        try {
            $appointment = DB::transaction(function () use (
                $branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd,
                $clinicId, $patientId, $notes, $serviceId, $isOnlinePayment, $amountToChargeOnline,
                $depositAmount, $remainingAmount, $isFollowup, $isFreeFollowup, $needsClinicApproval,
                $consultationType, $bookedByType, $bookedById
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

                $initialStatus = $needsClinicApproval 
                    ? 'pending' 
                    : (($isOnlinePayment && !$isFreeFollowup) ? 'pending' : 'confirmed');

                $initialPaymentStatus = $isFreeFollowup 
                    ? 'paid' 
                    : ($needsClinicApproval ? 'unpaid' : ($isOnlinePayment ? 'pending' : 'unpaid'));

                $initialMethod = $isFreeFollowup 
                    ? 'free_followup' 
                    : ($isOnlinePayment ? 'online_paymob' : 'cash');

                $initialDeadline = (!$needsClinicApproval && $isOnlinePayment && !$isFreeFollowup) 
                    ? Carbon::now()->addMinutes(15) 
                    : null;

                $assignedQueueNumber = null;
                if (!$isTimeSlotEnabled) {
                    $maxQueue = Appointment::withoutGlobalScopes()
                        ->where('clinic_id', $clinicId)
                        ->where('branch_id', $branchId)
                        ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                        ->whereDate('appointment_date', $date)
                        ->lockForUpdate()
                        ->max('queue_number');

                    $assignedQueueNumber = ($maxQueue ? (int)$maxQueue : 0) + 1;
                }

                $appointmentData = [
                    'clinic_id' => $clinicId,
                    'branch_id' => $branchId,
                    'patient_id' => $patientId,
                    'clinic_staff_id' => $clinicStaffId,
                    'service_id' => $serviceId,
                    'appointment_date' => $date,
                    'start_time' => $formattedStart,
                    'end_time' => $formattedEnd,
                    'status' => $initialStatus,
                    'queue_number' => $assignedQueueNumber,
                    'queue_status' => 'waiting',
                    'payment_method' => $initialMethod,
                    'payment_status' => $initialPaymentStatus,
                    'paid_amount' => $isFreeFollowup ? 0.0 : $amountToChargeOnline,
                    'deposit_amount' => $depositAmount,
                    'remaining_amount' => $remainingAmount,
                    'is_followup' => $isFollowup,
                    'payment_deadline_at' => $initialDeadline,
                    'notes' => $notes,
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'consultation_type')) {
                    $appointmentData['consultation_type'] = $consultationType;
                }

                $appointment = Appointment::create($appointmentData);

                if ($consultationType === 'video_call' && \Illuminate\Support\Facades\Schema::hasColumn('appointments', 'consultation_type')) {
                    app(\Modules\VideoCall\Services\VideoCallBookingService::class)
                        ->createForAppointment($appointment, $bookedByType, $bookedById);
                }

                return $appointment;
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Appointment save error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return $this->error(500, 'حدث خطأ أثناء حفظ الموعد. يرجى المحاولة مرة أخرى: ' . $e->getMessage());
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

        // Free Follow-up confirmation
        if ($isFreeFollowup) {
            $this->pushNotification->notifyNewAppointment($appointment, $actingUser);

            return [
                'success'      => true,
                'status_code'  => 201,
                'message'      => 'تم تأكيد حجز موعد الاستشارة المجانية بنجاح.',
                'booking_code' => $appointment->booking_code,
                'payment'      => [
                    'required'    => false,
                    'method'      => 'free_followup',
                    'is_followup' => true,
                ],
                'data'         => $this->formatAppointmentItem($appointment),
            ];
        }

        // If clinic requires approval by staff and user is not staff, halt direct payment & wait for staff review
        if ($needsClinicApproval) {
            $this->pushNotification->notifyNewAppointment($appointment, $actingUser);

            return [
                'success'      => true,
                'status_code'  => 201,
                'message'      => 'تم تسجيل طلب الحجز بنجاح وهو قيد مراجعة طاقم العيادة للموافقة عليه.' . ($isOnlinePayment ? ' سيتم إشعاركم فور الموافقة لإتمام عملية السداد.' : ''),
                'booking_code' => $appointment->booking_code,
                'payment'      => [
                    'required'         => false,
                    'pending_approval' => true,
                    'method'           => $requestedMethod,
                ],
                'data'         => $this->formatAppointmentItem($appointment),
            ];
        }

        // Handle Online Payment Initiation (Direct booking mode)
        if ($isOnlinePayment && $clinic) {
            $paymentManager = app(PaymentManager::class);
            $gateway = $paymentManager->forClinic($clinic, 'paymob');

            $payload = new PaymentPayload(
                amount: $amountToChargeOnline,
                currency: 'EGP',
                orderId: (string) $appointment->id,
                clinicId: $clinicId,
                patientId: $patientId,
                appointmentId: $appointment->id,
                customerName: $patient->name,
                customerEmail: $patient->email ?? 'patient@myclinic.com',
                customerPhone: $patient->phone ?? '+201000000000',
                paymentMethodType: $requestedMethod === 'wallet' ? 'wallet' : 'card',
            );

            $paymentResponse = $gateway->initiatePayment($payload);

            Payment::create([
                'clinic_id'         => $clinicId,
                'appointment_id'    => $appointment->id,
                'patient_id'        => $patientId,
                'amount'            => $amountToChargeOnline,
                'currency'          => 'EGP',
                'payment_method'    => $requestedMethod === 'wallet' ? 'wallet' : 'card',
                'gateway_name'      => 'paymob',
                'paymob_order_id'   => $paymentResponse->gatewayOrderId,
                'checkout_url'      => $paymentResponse->redirectUrl,
                'payment_token'     => $paymentResponse->paymentToken,
                'idempotency_token' => sha1((string) $appointment->id . '-' . (string) $amountToChargeOnline),
                'status'            => 'pending',
            ]);

            return [
                'success'      => true,
                'status_code'  => 201,
                'message'      => ($depositAmount !== null && $depositAmount < $amount)
                    ? 'تم تسجيل طلب الحجز مبدئياً. يرجى سداد العربون لتأكيد الموعد.'
                    : 'تم تسجيل طلب الحجز مبدئياً. يرجى إتمام السداد لتأكيد الموعد.',
                'booking_code' => $appointment->booking_code,
                'payment'      => [
                    'required'         => true,
                    'method'           => $requestedMethod === 'wallet' ? 'wallet' : 'card',
                    'redirect_url'     => $paymentResponse->redirectUrl,
                    'payment_token'    => $paymentResponse->paymentToken,
                    'amount'           => $amountToChargeOnline,
                    'total_amount'     => $amount,
                    'deposit_amount'   => $depositAmount,
                    'remaining_amount' => $remainingAmount,
                    'deadline_at'      => $appointment->payment_deadline_at?->toIso8601String(),
                ],
                'data'         => $this->formatAppointmentItem($appointment),
            ];
        }

        // Send Push Notification for Instant Confirmed Cash Appointments
        $this->pushNotification->notifyNewAppointment($appointment, $actingUser);

        return [
            'success'      => true,
            'status_code'  => 201,
            'message'      => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            'booking_code' => $appointment->booking_code,
            'payment'      => [
                'required' => false,
                'method'   => 'cash',
            ],
            'data'         => $this->formatAppointmentItem($appointment),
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

        $isOnlinePayment = ($appointment->payment_method === 'online_paymob');
        $isPaid = ($appointment->payment_status === 'paid');

        if ($isOnlinePayment && !$isPaid) {
            $setting = ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
            $timeoutHours = (int) ($setting?->payment_timeout_hours ?? 10);
            $deadline = Carbon::now()->addHours($timeoutHours);

            $appointment->update([
                'payment_status'      => 'pending',
                'payment_deadline_at' => $deadline,
            ]);

            $paymentManager = app(PaymentManager::class);
            $clinic = Clinic::find($appointment->clinic_id);
            $paymentData = null;

            if ($clinic && $clinic->hasOnlinePaymentsEnabled()) {
                try {
                    $gateway = $paymentManager->forClinic($clinic, 'paymob');
                    $payload = new PaymentPayload(
                        amount: (float) $appointment->paid_amount,
                        currency: 'EGP',
                        orderId: (string) $appointment->id,
                        clinicId: (int) $appointment->clinic_id,
                        patientId: (int) $appointment->patient_id,
                        appointmentId: (int) $appointment->id,
                        customerName: $appointment->patient?->name ?? 'Patient',
                        customerEmail: $appointment->patient?->email ?? 'patient@myclinic.com',
                        customerPhone: $appointment->patient?->phone ?? '+201000000000',
                        paymentMethodType: 'card',
                    );

                    $paymentResponse = $gateway->initiatePayment($payload);

                    Payment::updateOrCreate(
                        [
                            'clinic_id'      => $appointment->clinic_id,
                            'appointment_id' => $appointment->id,
                        ],
                        [
                            'patient_id'      => $appointment->patient_id,
                            'amount'          => $appointment->paid_amount,
                            'currency'        => 'EGP',
                            'payment_method'  => 'card',
                            'gateway_name'    => 'paymob',
                            'paymob_order_id' => $paymentResponse->gatewayOrderId,
                            'status'          => 'pending',
                        ]
                    );

                    $paymentData = [
                        'required'     => true,
                        'redirect_url' => $paymentResponse->redirectUrl,
                        'payment_token'=> $paymentResponse->paymentToken,
                        'amount'       => (float) $appointment->paid_amount,
                        'deadline_at'  => $deadline->toIso8601String(),
                    ];
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to initiate payment on confirm: " . $e->getMessage());
                }
            }

            try {
                $this->pushNotification->notifyAppointmentApprovedPendingPayment(
                    $appointment->fresh(['branch', 'doctor', 'patient', 'clinic']),
                    $paymentData['redirect_url'] ?? null
                );
            } catch (\Throwable) {}

            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => 'تمت الموافقة على طلب الحجز بنجاح. تم تفعيل مرحلة السداد للمريض وتوليد رابط الدفع.',
                'booking_code'=> $appointment->booking_code,
                'payment'     => $paymentData,
                'data'        => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
            ];
        }

        $appointment->update(['status' => 'confirmed']);
        $appointment->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);

        // Send Push Notification to patient with operational details (date, time, branch location)
        $this->pushNotification->notifyAppointmentConfirmed($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']));

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم تأكيد الحجز بنجاح.',
            'data'        => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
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

        DB::transaction(function () use ($affectedAppointments) {
            foreach ($affectedAppointments as $apt) {
                if (in_array($apt->payment_status, ['paid', 'partial_paid'], true) && (float) $apt->paid_amount > 0) {
                    if ($apt->payment_method === 'online_paymob') {
                        $payment = Payment::where('appointment_id', $apt->id)
                            ->where('status', 'paid')
                            ->whereNotNull('transaction_id')
                            ->latest()
                            ->first();

                        if ($payment && !empty($payment->transaction_id)) {
                            $clinic = Clinic::find($apt->clinic_id);
                            if ($clinic) {
                                try {
                                    $gateway = app(PaymentManager::class)->forClinic($clinic, 'paymob');
                                    $refundRes = $gateway->refundPayment($payment->transaction_id, (float) $apt->paid_amount, 'إلغاء جميع مواعيد اليوم');
                                    if ($refundRes['success'] ?? false) {
                                        $payment->update(['status' => 'refunded']);
                                    }
                                } catch (\Throwable $e) {
                                    \Illuminate\Support\Facades\Log::error('Auto gateway refund failed for appointment ' . $apt->id . ': ' . $e->getMessage());
                                }
                            }
                        }
                    }
                    $apt->payment_status = 'refunded';
                }

                $apt->update([
                    'status'           => 'cancelled',
                    'payment_status'   => $apt->payment_status,
                    'rejection_reason' => 'تم إلغاء جميع مواعيد هذا اليوم من قِبل العيادة وإعادة المبالغ المسددة.',
                ]);
            }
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

        $isEligibleForRefund = true;
        $refundNotice = null;

        // إذا كان الإلغاء من المريض، نتحقق من مهلة الاسترداد المحددة في إعدادات العيادة
        if ($actingUser instanceof Patient) {
            $setting = ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
            $refundDays  = (int) ($setting?->cancellation_refund_days ?? 0);
            $refundHours = (int) ($setting?->cancellation_refund_hours ?? 0);
            $totalRequiredMinutes = ($refundDays * 24 * 60) + ($refundHours * 60);

            if ($totalRequiredMinutes > 0 && $appointment->appointment_date && $appointment->start_time) {
                $aptDate = is_string($appointment->appointment_date)
                    ? $appointment->appointment_date
                    : $appointment->appointment_date->format('Y-m-d');
                $aptDateTime = Carbon::parse($aptDate . ' ' . $appointment->start_time);
                $diffInMinutes = Carbon::now()->diffInMinutes($aptDateTime, false);

                if ($diffInMinutes < $totalRequiredMinutes) {
                    $isEligibleForRefund = false;
                    $refundNotice = 'تم الإلغاء بدون استرداد مالي لتجاوز المهلة المحددة المسموح بها للاسترداد قبل موعد الكشف.';
                }
            }
        }

        if ($isEligibleForRefund && in_array($appointment->payment_status, ['paid', 'partial_paid'], true) && (float) $appointment->paid_amount > 0) {
            if ($appointment->payment_method === 'online_paymob') {
                $payment = Payment::where('appointment_id', $appointment->id)
                    ->where('status', 'paid')
                    ->whereNotNull('transaction_id')
                    ->latest()
                    ->first();

                if ($payment && !empty($payment->transaction_id)) {
                    $clinic = Clinic::find($appointment->clinic_id);
                    if ($clinic) {
                        try {
                            $gateway = app(PaymentManager::class)->forClinic($clinic, 'paymob');
                            $refundResult = $gateway->refundPayment($payment->transaction_id, (float) $appointment->paid_amount, $reason ?: 'إلغاء الموعد');
                            if ($refundResult['success'] ?? false) {
                                $payment->update(['status' => 'refunded']);
                            }
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error('Gateway refund error on cancelAppointment: ' . $e->getMessage());
                        }
                    }
                }
            }
            $appointment->payment_status = 'refunded';
        }

        $appointment->update([
            'status'           => 'cancelled',
            'payment_status'   => $appointment->payment_status,
            'rejection_reason' => $reason ?: ($refundNotice ?: 'تم الإلغاء بناءً على طلب المستخدم.'),
        ]);

        // Send Push Notification
        $this->pushNotification->notifyAppointmentCancelled($appointment->fresh(['branch.clinic', 'doctor', 'patient']), $actingUser, $reason);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => $refundNotice ? ('تم إلغاء الموعد بنجاح. ' . $refundNotice) : 'تم إلغاء الموعد بنجاح.',
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Reschedule an existing appointment to another available slot.
     */
    public function rescheduleAppointment(int $appointmentId, array $data, $actingUser): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient', 'service'])->find($appointmentId);

        if (!$appointment) {
            return $this->error(404, 'الموعد المحدد غير موجود.');
        }

        if (!$this->canActOnAppointment($appointment, $actingUser)) {
            return $this->error(403, 'غير مصرح لك بتعديل هذا الموعد.');
        }

        if (in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
            return $this->error(400, 'لا يمكن إعادة جدولة موعد بهذه الحالة.');
        }

        $clinicId = (int) $appointment->clinic_id;

        // 1. Resolve Target Branch
        $targetBranchId = isset($data['branch_id']) && !empty($data['branch_id'])
            ? (int) $data['branch_id']
            : (int) $appointment->branch_id;

        $targetBranch = Branch::where('id', $targetBranchId)->where('clinic_id', $clinicId)->first();
        if (!$targetBranch) {
            return $this->error(422, 'فرع العيادة المحدد غير موجود أو لا ينتمي لهذه العيادة.');
        }

        // 2. Resolve Doctor (Clinic Staff)
        $clinicStaffId = isset($data['clinic_staff_id']) && !empty($data['clinic_staff_id'])
            ? (int) $data['clinic_staff_id']
            : ($appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null);

        if ($clinicStaffId) {
            $staff = ClinicStaff::where('id', $clinicStaffId)->where('clinic_id', $clinicId)->first();
            if (!$staff) {
                return $this->error(422, 'الطبيب المعالج المحدد غير موجود أو لا ينتمي لهذه العيادة.');
            }
        }

        // 3. Resolve Service & Branch-specific pricing
        $currentService = $appointment->service ?? ($appointment->service_id ? Service::find($appointment->service_id) : null);
        $targetService = null;
        $targetServiceId = null;

        if (isset($data['service_id']) && !empty($data['service_id'])) {
            $requestedServiceId = (int) $data['service_id'];
            $chosenService = Service::where('id', $requestedServiceId)->where('clinic_id', $clinicId)->first();
            if (!$chosenService) {
                return $this->error(422, 'الخدمة الطبية المحددة غير موجودة أو لا تتبع هذه العيادة.');
            }

            // Check if service belongs to a different branch
            if ($chosenService->branch_id !== null && (int) $chosenService->branch_id !== $targetBranchId) {
                $branchCounterpart = Service::where('clinic_id', $clinicId)
                    ->where('branch_id', $targetBranchId)
                    ->where('is_active', true)
                    ->where('title', $chosenService->title)
                    ->first();
                if ($branchCounterpart) {
                    $targetService = $branchCounterpart;
                    $targetServiceId = $branchCounterpart->id;
                } else {
                    return $this->error(422, 'الخدمة الطبية المحددة غير متاحة في الفرع المختار.');
                }
            } else {
                // If global service, check if target branch has a branch-specific override
                if ($chosenService->branch_id === null) {
                    $branchOverride = Service::where('clinic_id', $clinicId)
                        ->where('branch_id', $targetBranchId)
                        ->where('is_active', true)
                        ->where('title', $chosenService->title)
                        ->first();
                    if ($branchOverride) {
                        $targetService = $branchOverride;
                        $targetServiceId = $branchOverride->id;
                    } else {
                        $targetService = $chosenService;
                        $targetServiceId = $chosenService->id;
                    }
                } else {
                    $targetService = $chosenService;
                    $targetServiceId = $chosenService->id;
                }
            }
        } else {
            // Keep current service, but account for branch change
            if ($currentService) {
                if ($currentService->branch_id !== null && (int) $currentService->branch_id !== $targetBranchId) {
                    $matchedService = Service::where('clinic_id', $clinicId)
                        ->where('is_active', true)
                        ->where('title', $currentService->title)
                        ->where(function ($q) use ($targetBranchId) {
                            $q->where('branch_id', $targetBranchId)->orWhereNull('branch_id');
                        })
                        ->orderByRaw('branch_id IS NULL ASC')
                        ->first();

                    if ($matchedService) {
                        $targetService = $matchedService;
                        $targetServiceId = $matchedService->id;
                    } else {
                        return $this->error(422, 'الخدمة الحالية غير متوفرة في الفرع المختار، يرجى اختيار الخدمة المناسبة لهذا الفرع.');
                    }
                } else {
                    // Current service is global, check if target branch has branch-specific price
                    if ($targetBranchId !== (int) $appointment->branch_id && $currentService->branch_id === null) {
                        $branchOverride = Service::where('clinic_id', $clinicId)
                            ->where('branch_id', $targetBranchId)
                            ->where('is_active', true)
                            ->where('title', $currentService->title)
                            ->first();
                        if ($branchOverride) {
                            $targetService = $branchOverride;
                            $targetServiceId = $branchOverride->id;
                        } else {
                            $targetService = $currentService;
                            $targetServiceId = $currentService->id;
                        }
                    } else {
                        $targetService = $currentService;
                        $targetServiceId = $currentService->id;
                    }
                }
            } else {
                $targetServiceId = $appointment->service_id;
            }
        }

        // 4. Validate Date, Time & Booking window
        $newDate = $data['appointment_date'];
        $formattedStart = date('H:i:s', strtotime($data['start_time']));
        $formattedEnd = isset($data['end_time'])
            ? date('H:i:s', strtotime($data['end_time']))
            : date('H:i:s', strtotime($data['start_time'] . ' +30 minutes'));

        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        if ($bookingWindowDays !== null && $bookingWindowDays > 0) {
            $maxAllowedDate = Carbon::today()->addDays((int) $bookingWindowDays)->format('Y-m-d');
            if ($newDate > $maxAllowedDate) {
                return $this->error(422, "لا يمكن إعادة الجدولة إلى هذا التاريخ. أقصى موعد متاح للحجز مسبقاً هو حتى {$maxAllowedDate} (خلال {$bookingWindowDays} يوماً).");
            }
        }

        // 5. Validate Slot Availability for Target Branch & Staff
        $slotCheck = $this->validateSlotAvailability(
            $targetBranchId,
            $clinicStaffId,
            $newDate,
            $formattedStart,
            $formattedEnd
        );

        if (!$slotCheck['available']) {
            return $this->error(422, $slotCheck['message']);
        }

        // 6. Pricing & Financial Calculations
        $originalPrice = (float) ($currentService?->price ?? (($appointment->paid_amount ?? 0.0) + ($appointment->remaining_amount ?? 0.0)));

        $newPrice = 0.0;
        if ($appointment->is_followup) {
            $newPrice = $setting ? (float) ($setting->followup_fee ?? 0.0) : 0.0;
        } elseif ($targetService) {
            $newPrice = (float) ($targetService->price ?? 0.0);
        } else {
            $newPrice = $originalPrice > 0 ? $originalPrice : 100.0;
        }

        // 7. Payment Method (Cash vs Online)
        $requestedPaymentMethod = $data['payment_method'] ?? null;
        if ($requestedPaymentMethod) {
            $newPaymentMethod = in_array($requestedPaymentMethod, ['online_paymob', 'card', 'wallet'], true)
                ? 'online_paymob'
                : 'cash';
        } else {
            $newPaymentMethod = $appointment->payment_method ?? 'cash';
        }

        $paidAmount = (float) ($appointment->paid_amount ?? 0.0);
        $depositAmount = $appointment->deposit_amount;
        $remainingAmount = (float) ($appointment->remaining_amount ?? 0.0);
        $paymentStatus = $appointment->payment_status;

        $refundDue = 0.0;
        $refundType = null;
        $refundMessage = '';

        $isPaidOrPartial = in_array($appointment->payment_status, ['paid', 'partial_paid'], true) && $paidAmount > 0;

        if ($isPaidOrPartial) {
            if ($newPrice > $paidAmount) {
                // New service/branch is more expensive: remaining amount to pay
                $remainingAmount = round($newPrice - $paidAmount, 2);
                $paymentStatus = 'partial_paid';
            } elseif ($newPrice < $paidAmount) {
                // New service/branch is cheaper: refund excess amount
                $refundDue = round($paidAmount - $newPrice, 2);
                $paidAmount = $newPrice;
                $remainingAmount = 0.0;
                $paymentStatus = 'paid';

                if ($appointment->payment_method === 'online_paymob') {
                    $refundType = 'gateway';
                    $payment = Payment::where('appointment_id', $appointment->id)
                        ->where('status', 'paid')
                        ->whereNotNull('transaction_id')
                        ->latest()
                        ->first();

                    if ($payment && !empty($payment->transaction_id)) {
                        $clinic = Clinic::find($clinicId);
                        if ($clinic) {
                            try {
                                $gateway = app(PaymentManager::class)->forClinic($clinic, 'paymob');
                                $refundRes = $gateway->refundPayment($payment->transaction_id, $refundDue, 'استرداد فرق السعر لتعديل الخدمة أو الفرع');
                                if ($refundRes['success'] ?? false) {
                                    $refundMessage = "تم استرداد فرق السعر ({$refundDue} ج.م) إلى بطاقة المريض البنكية بنجاح.";
                                } else {
                                    $refundType = 'cash';
                                    $refundMessage = "تعذر استرداد فرق السعر عبر بوابة الدفع الإلكترونية، سيتم رد المبلغ ({$refundDue} ج.م) للمريض نقداً من استقبال العيادة.";
                                }
                            } catch (\Throwable $e) {
                                \Illuminate\Support\Facades\Log::error('Gateway price diff refund error on reschedule: ' . $e->getMessage());
                                $refundType = 'cash';
                                $refundMessage = "حدث خطأ أثناء معالجة البوابة الإلكترونية، سيتم رد فرق السعر ({$refundDue} ج.م) نقداً من استقبال العيادة.";
                            }
                        }
                    } else {
                        $refundType = 'cash';
                        $refundMessage = "لا يوجد سجل معاملة إلكترونية صالحة؛ سيتم رد فرق السعر ({$refundDue} ج.م) نقداً للمريض من استقبال العيادة.";
                    }
                } else {
                    // Paid in cash
                    $refundType = 'cash';
                    $refundMessage = "يوجد فرق سعر مسترد للمريض نقداً بقيمة ({$refundDue} ج.م) يتم تسليمه له من استقبال العيادة.";
                }
            } else {
                // Price exactly matches paid amount
                $remainingAmount = 0.0;
                $paymentStatus = 'paid';
            }
        } else {
            // Unpaid or pending appointment
            $paidAmount = 0.0;
            if ($newPaymentMethod === 'online_paymob') {
                $depType = $setting ? (string) ($setting->deposit_type ?? 'none') : 'none';
                $depVal  = $setting ? (float) ($setting->deposit_amount ?? 0.0) : 0.0;

                if ($depType === 'fixed' && $depVal > 0) {
                    $depositAmount = min($depVal, $newPrice);
                    $remainingAmount = round($newPrice - $depositAmount, 2);
                } elseif ($depType === 'percentage' && $depVal > 0) {
                    $depositAmount = round(($depVal / 100) * $newPrice, 2);
                    $remainingAmount = round($newPrice - $depositAmount, 2);
                } else {
                    $depositAmount = $newPrice;
                    $remainingAmount = 0.0;
                }
                $paymentStatus = 'pending';
            } else {
                $depositAmount = null;
                $remainingAmount = $newPrice;
                $paymentStatus = 'unpaid';
            }
        }

        // 8. Atomic Clash Check & Database Update
        $updated = DB::transaction(function () use (
            $appointment, $targetBranchId, $clinicStaffId, $targetServiceId,
            $newDate, $formattedStart, $formattedEnd, $data,
            $newPaymentMethod, $paidAmount, $depositAmount, $remainingAmount,
            $paymentStatus, $refundDue, $refundType
        ) {
            $clinicId = $appointment->clinic_id;
            $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
            $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;

            if ($isTimeSlotEnabled) {
                $clash = Appointment::where('branch_id', $targetBranchId)
                    ->where('id', '!=', $appointment->id)
                    ->whereDate('appointment_date', $newDate)
                    ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                    ->where('start_time', '<', $formattedEnd)
                    ->where('end_time', '>', $formattedStart)
                    ->when($clinicStaffId, fn($q, $id) => $q->where('clinic_staff_id', $id))
                    ->lockForUpdate()
                    ->exists();

                if ($clash) {
                    return 'clash';
                }
            } else {
                $shift = $this->findShiftForAppointment(
                    $targetBranchId,
                    $clinicStaffId,
                    $newDate,
                    $formattedStart,
                    $formattedEnd
                );

                if ($shift && $shift['capacity'] !== null && $shift['capacity'] > 0) {
                    $bookedCount = Appointment::where('branch_id', $targetBranchId)
                        ->where('id', '!=', $appointment->id)
                        ->whereDate('appointment_date', $newDate)
                        ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                        ->when($clinicStaffId, fn($q, $id) => $q->where('clinic_staff_id', $id))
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
            if ($refundDue > 0 && $refundType === 'cash') {
                $cashNote = "مستحق استرداد نقدي للمريض: {$refundDue} ج.م بسبب تعديل الخدمة/الفرع.";
                $notes = $notes ? ($notes . ' | ' . $cashNote) : $cashNote;
            }

            $appointment->update([
                'branch_id'        => $targetBranchId,
                'clinic_staff_id'  => $clinicStaffId,
                'service_id'       => $targetServiceId,
                'appointment_date' => $newDate,
                'start_time'       => $formattedStart,
                'end_time'         => $formattedEnd,
                'status'           => 'rescheduled',
                'payment_method'   => $newPaymentMethod,
                'paid_amount'      => $paidAmount,
                'deposit_amount'   => $depositAmount,
                'remaining_amount' => $remainingAmount,
                'payment_status'   => $paymentStatus,
                'notes'            => $notes,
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
        $this->pushNotification->notifyAppointmentRescheduled($appointment->fresh(['branch.clinic', 'doctor', 'patient', 'service']), $actingUser);

        $successMessage = 'تم تعديل موعد الكشف بنجاح دون أي تعارض.';
        if ($refundDue > 0 && !empty($refundMessage)) {
            $successMessage = 'تم تعديل موعد الكشف بنجاح. ' . $refundMessage;
        } elseif ($remainingAmount > 0 && $isPaidOrPartial) {
            $methodDesc = $newPaymentMethod === 'cash' ? 'نقداً بالعيادة' : 'إلكترونياً أو بالعيادة';
            $successMessage = "تم تعديل موعد الكشف بنجاح. يوجد فرق سعر متبقي للدفع بقيمة ({$remainingAmount} ج.م) {$methodDesc}.";
        }

        return [
            'success'           => true,
            'status_code'       => 200,
            'message'           => $successMessage,
            'data'              => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient', 'service'])),
            'financial_summary' => [
                'original_price'    => round($originalPrice, 2),
                'new_price'         => round($newPrice, 2),
                'price_difference'  => round($newPrice - $originalPrice, 2),
                'paid_amount'       => round($paidAmount, 2),
                'remaining_amount'  => round($remainingAmount, 2),
                'payment_status'    => $paymentStatus,
                'payment_method'    => $newPaymentMethod,
                'refund_due'        => round($refundDue, 2),
                'refund_type'       => $refundType,
                'refund_message'    => $refundMessage,
            ],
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

        $query = Appointment::with(['branch', 'doctor', 'service', 'clinic.appointmentSetting', 'videoCall'])->whereIn('patient_id', $patientIds);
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

    /**
     * Get complete details of an appointment and its examination/consultation.
     */
    public function getAppointmentDetails(int $id, $actingUser = null): array
    {
        $appointment = Appointment::withoutGlobalScopes()
            ->with([
                'clinic',
                'clinic.appointmentSetting',
                'clinic.specialty',
                'branch',
                'patient',
                'doctor' => fn($q) => $q->with(['certificates', 'awards']),
                'service' => fn($q) => $q->with('category'),
                'payments' => fn($q) => $q->latest(),
                'videoCall',
                'review',
            ])
            ->find($id);

        if (!$appointment) {
            return $this->error(404, 'الموعد المحدد غير موجود.');
        }

        if ($actingUser && !$this->canViewAppointment($appointment, $actingUser)) {
            return $this->error(403, 'غير مصرح لك بالاطلاع على تفاصيل هذا الموعد.');
        }

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم جلب تفاصيل الموعد والكشف بنجاح.',
            'data'        => $this->formatComprehensiveAppointmentDetails($appointment, $actingUser),
        ];
    }

    /**
     * Check if actingUser is allowed to view appointment details.
     */
    public function canViewAppointment(Appointment $appointment, $actingUser): bool
    {
        if (!$actingUser) {
            return true;
        }

        if ($actingUser instanceof ClinicStaff) {
            return (int) $appointment->clinic_id === (int) $actingUser->clinic_id;
        }

        if ($actingUser instanceof Patient) {
            $patientIds = [(int) $actingUser->id];
            if ($actingUser->global_profile_id) {
                $linked = Patient::withoutGlobalScopes()
                    ->where('global_profile_id', $actingUser->global_profile_id)
                    ->pluck('id')
                    ->map(fn($pid) => (int) $pid)
                    ->toArray();
                $patientIds = array_unique(array_merge($patientIds, $linked));
            }
            return in_array((int) $appointment->patient_id, $patientIds, true);
        }

        if ($actingUser instanceof \App\Models\User) {
            return true;
        }

        return false;
    }

    /**
     * Format comprehensive appointment and examination details with all possible attributes.
     */
    public function formatComprehensiveAppointmentDetails(Appointment $appointment, $actingUser = null): array
    {
        $statusMap = [
            'pending'     => ['label' => 'قيد الانتظار والتأكيد', 'icon' => 'hourglass_top', 'badge' => 'bg-amber-500/10 text-amber-600 border-amber-500/20', 'color' => '#d97706'],
            'confirmed'   => ['label' => 'مؤكد ومعتمد', 'icon' => 'check_circle', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20', 'color' => '#059669'],
            'rescheduled' => ['label' => 'تم تعديل الموعد', 'icon' => 'update', 'badge' => 'bg-sky-500/10 text-sky-600 border-sky-500/20', 'color' => '#0284c7'],
            'completed'   => ['label' => 'مكتمل ومنتهي', 'icon' => 'task_alt', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20', 'color' => '#10b981'],
            'cancelled'   => ['label' => 'ملغي', 'icon' => 'cancel', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20', 'color' => '#e11d48'],
            'rejected'    => ['label' => 'مرفوض', 'icon' => 'block', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20', 'color' => '#e11d48'],
            'no_show'     => ['label' => 'لم يحضر (غياب)', 'icon' => 'person_off', 'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20', 'color' => '#6b7280'],
        ];

        $statusMeta = $statusMap[$appointment->status] ?? [
            'label' => $appointment->status,
            'icon'  => 'info',
            'badge' => 'bg-slate-500/10 text-slate-600 border-slate-500/20',
            'color' => '#64748b',
        ];

        $paymentStatusMap = [
            'unpaid'             => 'غير مدفوع',
            'pending'            => 'قيد انتظار السداد',
            'paid'               => 'تم الدفع بالكامل',
            'partial_paid'       => 'مدفوع جزئياً',
            'refunded'           => 'مسترد بالكامل',
            'partially_refunded' => 'مسترد جزئياً',
        ];

        $paymentMethodMap = [
            'cash'           => 'الدفع نقداً في مقر العيادة',
            'online_paymob'  => 'دفع إلكتروني (بطاقة بنكية / محفظة)',
            'card'           => 'بطاقة ائتمانية / بنكية',
            'vodafone_cash'  => 'محفظة إلكترونية',
            'free_followup'  => 'استشارة متابعة مجانية',
        ];

        // Dates & Times
        $dateObj = $appointment->appointment_date ? Carbon::parse($appointment->appointment_date) : null;
        $dateYmd = $dateObj ? $dateObj->format('Y-m-d') : null;
        $formattedArabicDate = $dateObj ? $dateObj->locale('ar')->translatedFormat('l d F Y') : null;
        $dayNameAr = $dateObj ? $dateObj->locale('ar')->translatedFormat('l') : null;
        $dayNameEn = $dateObj ? $dateObj->format('l') : null;

        $startTimeRaw = $appointment->start_time;
        $endTimeRaw = $appointment->end_time;
        $startTimeFormatted = $startTimeRaw ? str_replace(['AM', 'PM'], ['ص', 'م'], date('h:i A', strtotime($startTimeRaw))) : null;
        $endTimeFormatted = $endTimeRaw ? str_replace(['AM', 'PM'], ['ص', 'م'], date('h:i A', strtotime($endTimeRaw))) : null;
        $timeRange = ($startTimeFormatted && $endTimeFormatted) ? "{$startTimeFormatted} - {$endTimeFormatted}" : $startTimeFormatted;

        $durationMinutes = 30;
        if ($startTimeRaw && $endTimeRaw) {
            $durationMinutes = max(1, (int) round((strtotime($endTimeRaw) - strtotime($startTimeRaw)) / 60));
        }

        $appointmentDateTime = ($dateYmd && $startTimeRaw) ? Carbon::parse("{$dateYmd} {$startTimeRaw}") : $dateObj;
        $remainingTimeHuman = $appointmentDateTime ? $appointmentDateTime->locale('ar')->diffForHumans() : null;
        $isPast = $appointmentDateTime ? $appointmentDateTime->isPast() : false;
        $isToday = $dateObj ? $dateObj->isToday() : false;

        $bookingCode = $appointment->booking_code;
        $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($bookingCode);

        // Service & Consultation details (تفاصيل الكشف والخدمة)
        $service = $appointment->service;
        $category = $service?->category;
        $servicePrice = $service ? (float) $service->price : (float) ($appointment->paid_amount ?? 0.0);

        $instructionsList = [
            'الحضور قبل الموعد المحدد بـ 15 دقيقة لإنهاء إجراءات الدخول وقياس العلامات الحيوية.',
            'إحضار كافة الفحوصات والتحاليل والتقارير الطبية السابقة ذات الصلة أو قائمة الأدوية الحالية.',
            'إبراز رمز QR المرفق أو كود الحجز لموظف الاستقبال عند الحضور لمقر العيادة.',
            'في حال الرغبة في إعادة جدولة الموعد أو إلغائه، يرجى القيام بذلك قبل الموعد بساعتين على الأقل.',
        ];
        if ($service && !empty($service->instructions)) {
            array_unshift($instructionsList, $service->instructions);
        }

        // Doctor details (الطبيب المعالج)
        $doctor = $appointment->doctor;
        $doctorSpecialty = $doctor?->specialty 
            ?? $appointment->branch?->clinic?->specialty?->name 
            ?? 'استشاري التخصص';

        $certificates = $doctor?->certificates ? $doctor->certificates->map(fn($c) => [
            'id'          => $c->id,
            'name'        => $c->name,
            'institution' => $c->institution,
            'year'        => $c->year,
        ])->values()->all() : [];

        $awards = $doctor?->awards ? $doctor->awards->map(fn($a) => [
            'id'           => $a->id,
            'title'        => $a->title,
            'organization' => $a->organization,
            'year'         => $a->year,
        ])->values()->all() : [];

        // Patient details (المريض)
        $patient = $appointment->patient;
        $genderLabel = match ($patient?->gender) {
            'male'   => 'ذكر',
            'female' => 'أنثى',
            default  => null,
        };

        // Branch & Clinic details (الفرع والعيادة)
        $branch = $appointment->branch;
        $clinic = $appointment->clinic ?? $branch?->clinic;

        // Financial & Payment details (الحسابات والمدفوعات)
        $paidAmount = (float) ($appointment->paid_amount ?? 0.0);
        $depositAmount = $appointment->deposit_amount !== null ? (float) $appointment->deposit_amount : null;
        $remainingAmount = $appointment->remaining_amount !== null 
            ? (float) $appointment->remaining_amount 
            : max(0.0, $servicePrice - $paidAmount);

        $isPaid = in_array($appointment->payment_status, ['paid', 'partial_paid'], true);
        $isDeadlineExpired = $appointment->payment_deadline_at ? Carbon::parse($appointment->payment_deadline_at)->isPast() : false;

        $paymentsList = $appointment->payments ? $appointment->payments->map(fn($p) => [
            'id'               => $p->id,
            'amount'           => (float) $p->amount,
            'formatted_amount' => number_format((float) $p->amount, 2) . ' ج.م',
            'currency'         => $p->currency ?? 'EGP',
            'status'           => $p->status,
            'payment_method'   => $p->payment_method,
            'gateway_name'     => $p->gateway_name,
            'transaction_id'   => $p->transaction_id,
            'paid_at'          => $p->paid_at?->toIso8601String(),
            'refunded_amount'  => (float) ($p->refunded_amount ?? 0.0),
            'checkout_url'     => $p->checkout_url,
        ])->values()->all() : [];

        // Video Call details
        $videoCall = $appointment->videoCall;
        $hasVideoCall = (bool) $videoCall;

        // Review details
        $review = $appointment->review;

        // Available UI Actions
        $isStaff = $actingUser instanceof ClinicStaff;
        $canCancel = in_array($appointment->status, ['pending', 'confirmed', 'rescheduled'], true) && !$isPast;
        $canReschedule = in_array($appointment->status, ['pending', 'confirmed'], true) && !$isPast;
        $canPay = ($appointment->status === 'confirmed') && ($appointment->payment_status !== 'paid') && ($appointment->payment_method === 'online_paymob') && !$isDeadlineExpired;
        $canReview = ($appointment->status === 'completed') && (!$review);
        $canConfirm = $isStaff && ($appointment->status === 'pending');
        $canReject = $isStaff && in_array($appointment->status, ['pending', 'confirmed'], true);
        $canComplete = $isStaff && in_array($appointment->status, ['confirmed', 'rescheduled'], true);
        $canNoShow = $isStaff && in_array($appointment->status, ['confirmed', 'rescheduled'], true);

        return [
            // 1. Basic & Identification Info
            'id'                      => $appointment->id,
            'booking_code'            => $bookingCode,
            'barcode'                 => $bookingCode,
            'qr_code_url'             => $qrCodeUrl,
            'clinic_id'               => $appointment->clinic_id,
            'branch_id'               => $appointment->branch_id,
            'patient_id'              => $appointment->patient_id,
            'clinic_staff_id'         => $appointment->clinic_staff_id,
            'doctor_id'               => $appointment->clinic_staff_id,
            'service_id'              => $appointment->service_id,

            // 2. Status & Lifecycle
            'status'                  => $appointment->status,
            'status_key'              => $appointment->status,
            'status_label'            => $statusMeta['label'],
            'status_badge'            => $statusMeta['badge'],
            'badge_class'             => $statusMeta['badge'],
            'badge_icon'              => $statusMeta['icon'],
            'status_color'            => $statusMeta['color'],
            'is_followup'             => (bool) $appointment->is_followup,
            'is_past'                 => $isPast,
            'is_today'                => $isToday,
            'notes'                   => $appointment->notes,
            'patient_notes'           => $appointment->notes,
            'rejection_reason'        => $appointment->rejection_reason,

            // 3. Timing & Schedule Details (المعاد والوقت)
            'appointment_date'        => $dateYmd,
            'date'                    => $dateYmd,
            'date_formatted'          => $formattedArabicDate,
            'day_name_ar'             => $dayNameAr,
            'day_name_en'             => $dayNameEn,
            'start_time'              => $startTimeRaw,
            'end_time'                => $endTimeRaw,
            'time_display'            => $startTimeFormatted,
            'start_time_formatted'    => $startTimeFormatted,
            'end_time_formatted'      => $endTimeFormatted,
            'time_range'              => $timeRange,
            'duration_minutes'        => $durationMinutes,
            'remaining_time_human'    => $remainingTimeHuman,

            // 4. Consultation & Service Details (تفاصيل الكشف والخدمة)
            'service'                 => [
                'id'                 => $service?->id ?? $appointment->service_id,
                'title'              => $service?->title ?? 'كشف واستشارة طبية',
                'name'               => $service?->title ?? 'كشف واستشارة طبية',
                'category_id'        => $service?->category_id,
                'category_name'      => $category?->name ?? $doctorSpecialty,
                'description'        => $service?->description,
                'price'              => $servicePrice,
                'formatted_price'    => number_format($servicePrice, 2) . ' ج.م',
                'estimated_duration' => $service?->estimated_duration ?? "{$durationMinutes} دقيقة",
                'instructions'       => $service?->instructions,
                'is_active'          => $service?->is_active ?? true,
            ],
            'service_name'            => $service?->title ?? 'كشف واستشارة طبية',
            'service_price'           => $servicePrice,
            'formatted_service_price' => number_format($servicePrice, 2) . ' ج.م',

            // 5. Doctor Details (الطبيب المعالج)
            'doctor'                  => [
                'id'                   => $doctor?->id ?? $appointment->clinic_staff_id,
                'name'                 => $doctor?->name ?? 'د. الطبيب المعالج',
                'title'                => $doctor?->title ?? 'طبيب استشاري',
                'specialty'            => $doctorSpecialty,
                'experience_years'     => $doctor?->experience_years,
                'bio'                  => $doctor?->bio,
                'avatar_url'           => $doctor?->avatar_url ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',
                'phone'                => $doctor?->phone,
                'featured_certificate' => $doctor?->featured_certificate,
                'certificates'         => $certificates,
                'awards'               => $awards,
            ],
            'doctor_name'             => $doctor?->name ?? 'د. الطبيب المعالج',
            'doctor_title'            => $doctor?->title ?? 'طبيب استشاري',
            'doctor_specialty'        => $doctorSpecialty,
            'doctor_avatar'           => $doctor?->avatar_url ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',

            // 6. Patient Details (المريض)
            'patient'                 => [
                'id'           => $patient?->id ?? $appointment->patient_id,
                'name'         => $patient?->name ?? 'مريض العيادة',
                'phone'        => $patient?->phone,
                'email'        => $patient?->email,
                'gender'       => $patient?->gender,
                'gender_label' => $genderLabel,
                'age'          => $patient?->age,
                'birth_date'   => $patient?->birth_date?->format('Y-m-d'),
                'notes'        => $patient?->notes,
            ],
            'patient_name'            => $patient?->name ?? 'مريض العيادة',
            'patient_phone'           => $patient?->phone,

            // 7. Branch & Clinic / Location (الفرع والعيادة ومقر الكشف)
            'branch'                  => [
                'id'              => $branch?->id ?? $appointment->branch_id,
                'name'            => $branch?->name ?? 'فرع العيادة الرئيسي',
                'address'         => $branch?->address ?? 'مقر العيادة',
                'phone'           => $branch?->phone,
                'google_maps_url' => $branch?->google_maps_url ?? 'https://maps.google.com/?q=' . urlencode(($branch?->name ?? '') . ' ' . ($branch?->address ?? '')),
                'latitude'        => $branch?->latitude !== null ? (float) $branch->latitude : null,
                'longitude'       => $branch?->longitude !== null ? (float) $branch->longitude : null,
            ],
            'branch_name'             => $branch?->name ?? 'فرع العيادة الرئيسي',
            'branch_address'          => $branch?->address ?? 'مقر العيادة',
            'branch_phone'            => $branch?->phone,
            'map_url'                 => $branch?->google_maps_url ?? 'https://maps.google.com/?q=' . urlencode(($branch?->name ?? '') . ' ' . ($branch?->address ?? '')),

            'clinic'                  => [
                'id'             => $clinic?->id ?? $appointment->clinic_id,
                'name'           => $clinic?->name ?? 'العيادة التخصصية',
                'doctor_name'    => $clinic?->doctor_name,
                'phone'          => $clinic?->doctor_phone,
                'email'          => $clinic?->doctor_email,
                'logo_url'       => $clinic?->logo ? asset('storage/' . $clinic->logo) : null,
                'specialty'      => $clinic?->specialty?->name,
                'primary_color'  => $clinic?->primary_color ?? '#1e3a8a',
            ],
            'clinic_name'             => $clinic?->name ?? 'العيادة التخصصية',

            // 8. Payment & Financial Details (المدفوعات والمحاسبة والرسوم)
            'payment'                 => [
                'method'                    => $appointment->payment_method,
                'method_label'              => $paymentMethodMap[$appointment->payment_method] ?? $appointment->payment_method,
                'status'                    => $appointment->payment_status,
                'status_label'              => $paymentStatusMap[$appointment->payment_status] ?? $appointment->payment_status,
                'is_paid'                   => $isPaid,
                'total_price'               => $servicePrice,
                'formatted_total_price'     => number_format($servicePrice, 2) . ' ج.م',
                'paid_amount'               => $paidAmount,
                'formatted_paid_amount'     => number_format($paidAmount, 2) . ' ج.م',
                'deposit_amount'            => $depositAmount,
                'remaining_amount'          => $remainingAmount,
                'formatted_remaining_amount'=> number_format($remainingAmount, 2) . ' ج.م',
                'currency'                  => 'EGP',
                'currency_symbol'           => 'ج.م',
                'payment_deadline_at'       => $appointment->payment_deadline_at?->toIso8601String(),
                'is_deadline_expired'       => $isDeadlineExpired,
                'transactions'              => $paymentsList,
            ],
            'payment_method'          => $appointment->payment_method,
            'payment_method_label'    => $paymentMethodMap[$appointment->payment_method] ?? $appointment->payment_method,
            'payment_status'          => $appointment->payment_status,
            'payment_status_label'    => $paymentStatusMap[$appointment->payment_status] ?? $appointment->payment_status,
            'paid_amount'             => $paidAmount,
            'remaining_amount'        => $remainingAmount,
            'deposit_amount'          => $depositAmount,

            // 9. Video Call Consultation (كشف أونلاين عبر مكالمة فيديو)
            'video_call'              => $hasVideoCall ? [
                'is_video_call'     => true,
                'id'                => $videoCall->id,
                'room_id'           => $videoCall->room_id,
                'status'            => $videoCall->status,
                'call_status'       => $videoCall->call_status,
                'starts_at'         => $videoCall->starts_at?->toIso8601String(),
                'ended_at'          => $videoCall->ended_at?->toIso8601String(),
                'duration_minutes'  => ($videoCall->started_at && $videoCall->ended_at)
                    ? (int) round($videoCall->ended_at->diffInMinutes($videoCall->started_at))
                    : null,
                'call_url'          => $videoCall->room_id ? url('/mobile/telehealth/video-call/room/' . rawurlencode((string) $videoCall->room_id)) : null,
            ] : [
                'is_video_call'     => false,
            ],

            // 10. Patient Review (تقييم الزيارة بعد اكتمالها)
            'review'                  => $review ? [
                'id'         => $review->id,
                'rating'     => (int) $review->rating,
                'comment'    => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
            ] : null,

            // 11. Instructions & Guidelines (تعليمات وإرشادات التحضير للكشف)
            'instructions'            => $instructionsList,
            'preparation_instructions'=> $clinic?->appointmentSetting?->preparation_instructions ?? \Modules\Appointment\Models\ClinicAppointmentSetting::defaultPreparationInstructions(),

            // 12. Actions & UI Flags (الإجراءات المتاحة للمستخدم)
            'actions'                 => [
                'can_cancel'     => $canCancel,
                'can_reschedule' => $canReschedule,
                'can_pay'        => $canPay,
                'can_review'     => $canReview,
                'can_confirm'    => $canConfirm,
                'can_reject'     => $canReject,
                'can_complete'   => $canComplete,
                'can_no_show'    => $canNoShow,
            ],

            // Timestamps
            'created_at'              => $appointment->created_at?->toIso8601String(),
            'updated_at'              => $appointment->updated_at?->toIso8601String(),
        ];
    }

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

        $queueNumber = null;
        $shiftStartTime = null;
        $arrivalPolicyNotice = null;

        $setting = $appointment->clinic?->appointmentSetting 
            ?? \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
        $isTimeSlotEnabled = $setting ? (bool) $setting->is_time_slot_enabled : true;

        if (!$isTimeSlotEnabled) {
            $queueNumber = $appointment->queue_number ? (int)$appointment->queue_number : null;
            if (!$queueNumber) {
                $queueNumber = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $appointment->clinic_id)
                    ->where('branch_id', $appointment->branch_id)
                    ->when($appointment->clinic_staff_id, fn($q) => $q->where('clinic_staff_id', $appointment->clinic_staff_id))
                    ->whereDate('appointment_date', $dateStr)
                    ->where('id', '<=', $appointment->id)
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->count();

                if ($queueNumber === 0) {
                    $queueNumber = 1;
                }
            }

            $shift = $this->findShiftForAppointment(
                (int) $appointment->branch_id,
                $appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null,
                $dateStr,
                $appointment->start_time ?? '00:00:00',
                $appointment->end_time ?? '23:59:59'
            );

            $shiftStartTime = $shift['start_time'] ?? $appointment->start_time;
            $arrivalPolicyNotice = 'يرجى التواجد بالعيادة قبل موعد دورك بـ 3 حالات على الأقل لضمان عدم تأجيل كشفك.';
        }

        $videoCall = $appointment->videoCall;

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
            'payment_method' => $appointment->payment_method,
            'payment_status' => $appointment->payment_status,
            'paid_amount' => (float) ($appointment->paid_amount ?? 0.0),
            'deposit_amount' => $appointment->deposit_amount !== null ? (float) $appointment->deposit_amount : null,
            'remaining_amount' => $appointment->remaining_amount !== null ? (float) $appointment->remaining_amount : null,
            'is_followup' => (bool) $appointment->is_followup,
            'payment_deadline_at' => $appointment->payment_deadline_at?->toIso8601String(),
            'notes' => $appointment->notes,
            'preparation_instructions' => $appointment->clinic?->appointmentSetting?->preparation_instructions ?? \Modules\Appointment\Models\ClinicAppointmentSetting::defaultPreparationInstructions(),
            'rejection_reason' => $appointment->rejection_reason,
            'queue_number' => $queueNumber,
            'queue_status' => $appointment->queue_status ?? 'waiting',
            'checked_in_at' => $appointment->checked_in_at?->toIso8601String(),
            'called_in_at' => $appointment->called_in_at?->toIso8601String(),
            'served_at' => $appointment->served_at?->toIso8601String(),
            'shift_start_time' => $shiftStartTime,
            'shift_start_display' => $shiftStartTime ? str_replace(['AM', 'PM'], ['ص', 'م'], date('h:i A', strtotime($shiftStartTime))) : null,
            'arrival_policy_notice' => $arrivalPolicyNotice,
            'video_call' => $videoCall ? [
                'is_video_call' => true,
                'id' => $videoCall->id,
                'room_id' => $videoCall->room_id,
                'status' => $videoCall->status,
                'call_status' => $videoCall->call_status,
                'call_url' => $videoCall->room_id
                    ? url('/mobile/telehealth/video-call/room/' . rawurlencode((string) $videoCall->room_id))
                    : null,
            ] : ['is_video_call' => false],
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
     * Initiate or re-fetch online payment for an approved appointment.
     */
    public function initiatePatientPayment(int $appointmentId, $actingUser, string $channel = 'card'): array
    {
        $appointment = Appointment::with(['clinic', 'patient', 'service'])->find($appointmentId);
        if (!$appointment) {
            return $this->error(404, 'الموعد غير موجود.');
        }

        // Check ownership if patient
        if ($actingUser instanceof Patient && (int) $appointment->patient_id !== (int) $actingUser->id) {
            return $this->error(403, 'غير مصرح لك بسداد هذا الموعد.');
        }

        if ($appointment->payment_status === 'paid') {
            return $this->error(400, 'هذا الموعد تم سداده مسبقاً.');
        }

        // Check for any expired pending appointments for this clinic
        $this->cancelExpiredPaymentAppointments((int) $appointment->clinic_id);
        $appointment->refresh();

        if (in_array($appointment->status, ['rejected', 'cancelled'], true)) {
            return $this->error(400, 'لا يمكن سداد موعد ملغي أو مرفوض.' . ($appointment->rejection_reason ? ' (' . $appointment->rejection_reason . ')' : ''));
        }

        // Check approval requirement
        $setting = ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
        if ($setting && $setting->requires_approval) {
            // Must have been approved by staff (payment_status pending or payment_deadline_at set)
            if ($appointment->status === 'pending' && $appointment->payment_deadline_at === null && $appointment->payment_status === 'unpaid') {
                return $this->error(400, 'طلب الحجز لا يزال قيد المراجعة والموافقة من قِبل إدارة العيادة. سيتم تفعيل السداد فور الموافقة.');
            }
        }

        // Check deadline
        if ($appointment->payment_deadline_at && Carbon::now()->greaterThan($appointment->payment_deadline_at)) {
            return $this->error(422, 'انتهت مهلة السداد المحددة لهذا الحجز.');
        }

        $clinic = Clinic::find($appointment->clinic_id);
        if (!$clinic || !$clinic->hasOnlinePaymentsEnabled()) {
            return $this->error(422, 'الدفع الإلكتروني غير متاح لهذه العيادة.');
        }

        $amount = (float) ($appointment->paid_amount ?: ($appointment->service?->price ?? 100.0));
        $paymentMethodType = ($channel === 'wallet') ? 'wallet' : 'card';

        // Double-click protection & active checkout session reuse (Scenario 4)
        $existingPayment = Payment::withoutGlobalScopes()
            ->where('clinic_id', $appointment->clinic_id)
            ->where('appointment_id', $appointment->id)
            ->where('status', 'pending')
            ->whereNotNull('checkout_url')
            ->where('created_at', '>=', Carbon::now()->subMinutes(15))
            ->first();

        if ($existingPayment && $appointment->payment_deadline_at && Carbon::now()->lessThan($appointment->payment_deadline_at)) {
            return [
                'success'     => true,
                'status_code' => 200,
                'message'     => 'تم استرجاع رابط السداد الحالي بنجاح.',
                'data'        => [
                    'appointment_id' => $appointment->id,
                    'booking_code'   => $appointment->booking_code,
                    'amount'         => (float) $existingPayment->amount,
                    'currency'       => $existingPayment->currency ?? 'EGP',
                    'channel'        => $existingPayment->payment_method ?? $channel,
                    'redirect_url'   => $existingPayment->checkout_url,
                    'payment_token'  => $existingPayment->payment_token,
                    'deadline_at'    => $appointment->payment_deadline_at->toIso8601String(),
                ],
            ];
        }

        $paymentManager = app(PaymentManager::class);
        $gateway = $paymentManager->forClinic($clinic, 'paymob');

        $payload = new PaymentPayload(
            amount: $amount,
            currency: 'EGP',
            orderId: (string) $appointment->id,
            clinicId: (int) $appointment->clinic_id,
            patientId: (int) $appointment->patient_id,
            appointmentId: (int) $appointment->id,
            customerName: $appointment->patient?->name ?? 'Patient',
            customerEmail: $appointment->patient?->email ?? 'patient@myclinic.com',
            customerPhone: $appointment->patient?->phone ?? '+201000000000',
            paymentMethodType: $paymentMethodType,
        );

        $paymentResponse = $gateway->initiatePayment($payload);

        $timeoutHours = (int) ($setting?->payment_timeout_hours ?? 10);
        $deadline = $appointment->payment_deadline_at ?? Carbon::now()->addHours($timeoutHours);

        $appointment->update([
            'payment_method'      => 'online_paymob',
            'payment_status'      => 'pending',
            'paid_amount'         => $amount,
            'payment_deadline_at' => $deadline,
        ]);

        Payment::updateOrCreate(
            [
                'clinic_id'      => $appointment->clinic_id,
                'appointment_id' => $appointment->id,
            ],
            [
                'patient_id'        => $appointment->patient_id,
                'amount'            => $amount,
                'currency'          => 'EGP',
                'payment_method'    => $paymentMethodType,
                'gateway_name'      => 'paymob',
                'paymob_order_id'   => $paymentResponse->gatewayOrderId,
                'checkout_url'      => $paymentResponse->redirectUrl,
                'payment_token'     => $paymentResponse->paymentToken,
                'idempotency_token' => sha1((string) $appointment->id . '-' . (string) $amount),
                'status'            => 'pending',
            ]
        );

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم توليد رابط الدفع الإلكتروني بنجاح.',
            'data'        => [
                'appointment_id' => $appointment->id,
                'booking_code'   => $appointment->booking_code,
                'amount'         => $amount,
                'currency'       => 'EGP',
                'channel'        => $paymentMethodType,
                'redirect_url'   => $paymentResponse->redirectUrl,
                'payment_token'  => $paymentResponse->paymentToken,
                'deadline_at'    => $deadline->toIso8601String(),
            ],
        ];
    }

    /**
     * إلغاء المواعيد الإلكترونية التي تجاوزت مهلة السداد المحددة دون دفع،
     * وتحديث سبب الرفض/الإلغاء وتحرير الموعد لمرضى آخرين.
     */
    public function cancelExpiredPaymentAppointments(?int $clinicId = null): int
    {
        $now = Carbon::now();
        $expiredAppointments = Appointment::withoutGlobalScopes()
            ->when($clinicId, fn($q) => $q->where('clinic_id', $clinicId))
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('payment_method', 'online_paymob')
            ->where('payment_status', 'pending')
            ->whereNotNull('payment_deadline_at')
            ->where('payment_deadline_at', '<', $now)
            ->get();

        $count = 0;
        foreach ($expiredAppointments as $apt) {
            $setting = ClinicAppointmentSetting::where('clinic_id', $apt->clinic_id)->first();
            $hours = (int) ($setting?->payment_timeout_hours ?? 10);

            $reason = "تم إلغاء الحجز لتجاوز مهلة السداد المحددة ({$hours} ساعات) دون إتمام عملية الدفع. يرجى مراجعة المواعيد المتاحة لإعادة الحجز.";

            $apt->update([
                'status'           => 'rejected',
                'payment_status'   => 'unpaid',
                'rejection_reason' => $reason,
            ]);

            try {
                $this->pushNotification->notifyAppointmentRejected(
                    $apt->fresh(['branch', 'doctor', 'patient', 'clinic']),
                    $reason
                );
            } catch (\Throwable) {}

            $count++;
        }

        return $count;
    }

    /**
     * إرسال تنبيهات للمرضى قبل انتهاء مهلة سداد الحجز بساعتين.
     */
    public function sendPaymentDeadlineReminders(?int $clinicId = null): int
    {
        $now = Carbon::now();
        $twoHoursFromNow = Carbon::now()->addHours(2);

        $pendingAppointments = Appointment::withoutGlobalScopes()
            ->when($clinicId, fn($q) => $q->where('clinic_id', $clinicId))
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('payment_method', 'online_paymob')
            ->where('payment_status', 'pending')
            ->whereNotNull('payment_deadline_at')
            ->where('payment_deadline_at', '>', $now)
            ->where('payment_deadline_at', '<=', $twoHoursFromNow)
            ->whereNull('payment_reminder_sent_at')
            ->get();

        $count = 0;
        foreach ($pendingAppointments as $apt) {
            $apt->update([
                'payment_reminder_sent_at' => $now,
            ]);

            try {
                $diffInHours = max(1, (int) round($apt->payment_deadline_at->diffInMinutes($now) / 60));
                $this->pushNotification->notifyPaymentDeadlineReminder(
                    $apt->fresh(['branch', 'doctor', 'patient', 'clinic']),
                    $diffInHours
                );
            } catch (\Throwable) {}

            $count++;
        }

        return $count;
    }

    /**
     * Refund an appointment payment (via Paymob gateway for online cards or cash at the clinic).
     */
    public function refundAppointment(int $appointmentId, $actingUser, ?string $refundType = 'gateway', ?string $reason = null): array
    {
        $appointment = $this->findForStaff($appointmentId, $actingUser);
        if (isset($appointment['success'])) {
            return $appointment;
        }

        if (!in_array($appointment->payment_status, ['paid', 'partial_paid'], true)) {
            return $this->error(400, 'لا يمكن استرداد موعد لم يتم سداده.');
        }

        $paidAmount = (float) $appointment->paid_amount;
        if ($paidAmount <= 0.0) {
            return $this->error(400, 'المبلغ المسدد يساوي صفر.');
        }

        $isOnline = ($appointment->payment_method === 'online_paymob');

        if ($isOnline) {
            $payment = Payment::where('appointment_id', $appointment->id)
                ->where('status', 'paid')
                ->whereNotNull('transaction_id')
                ->latest()
                ->first();

            if (!$payment || empty($payment->transaction_id)) {
                return $this->error(422, 'تعذر العثور على رقم المعاملة البنكية للاسترداد عبر بوابة الدفع.');
            }

            $clinic = Clinic::find($appointment->clinic_id);
            $gateway = app(PaymentManager::class)->forClinic($clinic, 'paymob');
            $refundResult = $gateway->refundPayment($payment->transaction_id, $paidAmount, $reason);

            if (!$refundResult['success']) {
                return $this->error(422, $refundResult['message'] ?? 'فشلت عملية الاسترداد عبر بوابة الدفع.');
            }

            $payment->update(['status' => 'refunded']);
        }

        $appointment->update([
            'payment_status'   => 'refunded',
            'status'           => 'cancelled',
            'rejection_reason' => $reason ?: 'تم استرداد المبلغ وإلغاء الموعد.',
        ]);

        $methodLabel = $isOnline 
            ? 'عبر بوابة الدفع مباشرة إلى بطاقة المريض البنكية' 
            : 'نقداً في العيادة';

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => "تم استرداد المبلغ ({$paidAmount} ج.م) {$methodLabel} بنجاح وإلغاء الموعد.",
            'data'        => [
                'appointment_id' => $appointment->id,
                'refunded_amount'=> $paidAmount,
                'refund_type'    => $isOnline ? 'gateway' : 'cash',
                'payment_method' => $appointment->payment_method,
            ],
        ];
    }

    /**
     * Build a standard error response array.
     */
    private function error(int $code, string $message): array
    {
        return ['success' => false, 'status_code' => $code, 'message' => $message];
    }
}
