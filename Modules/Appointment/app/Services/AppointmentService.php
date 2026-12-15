<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use App\Models\Clinic;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\AppointmentHistory;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Appointment\Models\Service;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Services\PushNotificationService;
use Modules\Patient\Models\Patient;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentWebhookLog;
use Modules\Payment\Services\PaymentManager;
use Modules\Payment\Services\PaymentStateMachine;

class AppointmentService
{
    /**
     * The phone booking screen saves the chosen time before the patient picks how to pay.
     * Until then the slot is only held: no alerts, and it is freed if no method is chosen.
     */
    public const PAYMENT_METHOD_NOT_CHOSEN = 'not_chosen';

    /** Minutes a held slot waits for the patient to choose how to pay. */
    public const PAYMENT_CHOICE_HOLD_MINUTES = 15;

    /** How long an expired online booking is held when Paymob gives no clear answer. */
    private const PAYMENT_EXPIRY_UNRESOLVED_GRACE_MINUTES = 60;

    /** Expiry runs on slot and booking requests too, so ask Paymob at most this often per attempt. */
    private const PAYMENT_EXPIRY_INQUIRY_INTERVAL_SECONDS = 300;

    public function __construct(
        protected ?PushNotificationService $pushNotification = null
    ) {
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

        // Expired payment holds are released by the scheduled appointments:cancel-expired-payments
        // (every 5 minutes), not here: booking no longer waits on Paymob for other patients' holds.

        // 2. Validate branch belongs to clinic
        $branchId = (int) $data['branch_id'];
        $branch = Branch::where('id', $branchId)
            ->where('clinic_id', $clinicId)
            ->where('status', 'active')
            ->first();
        // Clinics are in the central database, branches in the clinic database: check separately.
        if ($branch && ! \App\Models\Clinic::query()->whereKey($clinicId)->where('status', 'active')->exists()) {
            $branch = null;
        }
        if (! $branch) {
            return $this->error(403, __('الفرع المحدد غير موجود أو لا ينتمي لعيادتك.'));
        }

        // 3. Resolve doctor and enforce clinic ownership before using the supplied ID
        if (! empty($data['clinic_staff_id'])) {
            $requestedDoctor = ClinicStaff::where('id', (int) $data['clinic_staff_id'])
                ->where('clinic_id', $clinicId)
                ->where('is_active', true)
                ->first();

            if (! $requestedDoctor) {
                return $this->error(403, __('الطبيب المحدد غير موجود أو لا ينتمي لعيادتك.'));
            }

            $clinicStaffId = (int) $requestedDoctor->id;
        } else {
            $clinicStaffId = $this->resolveDoctor($data, $actingUser, $clinicId);
        }

        // 3.1 Check doctor/clinic vacation mode
        $isVacation = false;
        $vacationMsg = __('الطبيب في إجازة حالياً ولا يستقبل حجوزات جديدة.');
        try {
            if (\App\Support\TableCheck::exists('clinic_appointment_settings')) {
                $aptSetting = ClinicAppointmentSetting::withoutGlobalScopes()->where('clinic_id', $clinicId)->first();
                if ($aptSetting && (bool) $aptSetting->vacation_mode) {
                    $isVacation = true;
                    if (! empty($aptSetting->vacation_message)) {
                        $vacationMsg = (string) $aptSetting->vacation_message;
                    }
                }
            }
        } catch (\Throwable) {
        }

        if (! $isVacation) {
            try {
                $cachedSettings = Cache::get("doctor_hub_c{$clinicId}_doctor_settings");
                if (is_array($cachedSettings) && ! empty($cachedSettings['vacation_mode'])) {
                    $isVacation = true;
                    if (! empty($cachedSettings['vacation_message'])) {
                        $vacationMsg = (string) $cachedSettings['vacation_message'];
                    }
                }
            } catch (\Throwable) {
            }
        }

        if ($isVacation) {
            return $this->error(422, $vacationMsg);
        }

        // 4. Validate patient belongs to clinic
        $patient = Patient::where('id', $patientId)->where('clinic_id', $clinicId)->first();
        if (! $patient) {
            return $this->error(403, __('المريض المحدد غير موجود أو لا ينتمي لعيادتك.'));
        }

        // 5. Format times
        $date = $data['appointment_date'] ?? $data['date'] ?? null;
        $formattedStart = date('H:i:s', strtotime($data['start_time']));
        $formattedEnd = isset($data['end_time'])
            ? date('H:i:s', strtotime($data['end_time']))
            : date('H:i:s', strtotime($data['start_time'].' +30 minutes'));

        // 5.5 Validate booking window & check clinic approval
        $notes = $data['notes'] ?? null;
        $setting = $this->getClinicAppointmentSetting($clinicId);
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        $isOnlineBooking = in_array(($data['consultation_type'] ?? (! empty($data['is_video_call']) ? 'video_call' : '')), ['online', 'video', 'video_call'], true);
        $requiresApproval = $this->bookingNeedsApproval((int) $clinicId, $isOnlineBooking, $setting);
        $isStaffUser = $actingUser instanceof ClinicStaff;
        $needsClinicApproval = $requiresApproval && ! $isStaffUser;

        // Abuse Check: patients with >= 3 expired/unpaid cancellations in past 30 days
        $abuseCount = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->where('status', 'rejected')
            ->where('rejection_reason', 'LIKE', '%مهلة السداد%')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            // A patient whose card the gateway declined did try to pay; that is not abuse.
            ->whereDoesntHave('payments', fn ($q) => $q->withoutGlobalScopes()->where('status', 'failed'))
            ->count();

        if ($abuseCount >= 3 && ! $isStaffUser) {
            $needsClinicApproval = true;
            $notes = ($notes ? $notes.' | ' : '').'تنبيه نظام: تم تحويل الحجز للموافقة المسبقة بسبب تكرار عدم سداد 3 حجوزات سابقة خلال 30 يوماً.';
        }

        if ($bookingWindowDays !== null && $bookingWindowDays > 0) {
            $maxAllowedDate = Carbon::today()->addDays((int) $bookingWindowDays)->format('Y-m-d');
            if ($date > $maxAllowedDate) {
                return $this->error(422, __('لا يمكن الحجز في هذا التاريخ. أقصى موعد متاح للحجز مسبقاً هو حتى :max_allowed_date (خلال :booking_window_days يوماً).', ['max_allowed_date' => $maxAllowedDate, 'booking_window_days' => $bookingWindowDays]));
            }
        }

        // 6. Validate slot is within working schedule / exceptions. An online consultation
        // follows the doctor's online hours (the times the booking screen offers), not the
        // branch's in-person hours, and lasts one online slot.
        $isOnlineConsultation = $isOnlineBooking;
        if ($isOnlineConsultation) {
            $slotCheck = $this->validateOnlineSlotAvailability((int) $clinicId, $clinicStaffId, (string) $date, $formattedStart);
            if ($slotCheck['available']) {
                $formattedEnd = $slotCheck['end_time'];
            }
        } else {
            $slotCheck = $this->validateSlotAvailability($branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd);
        }
        if (! $slotCheck['available']) {
            return $this->error(422, $slotCheck['message']);
        }

        // 7. Follow-Up Detection & Pricing
        $followupWindow = $setting ? (int) ($setting->followup_window_days ?? 14) : 14;
        $followupFee = $setting ? (float) ($setting->followup_fee ?? 0.00) : 0.00;
        $requestedFollowup = ! empty($data['is_followup']);
        $rawConsultationType = ($data['consultation_type'] ?? (! empty($data['is_video_call']) ? 'video_call' : 'in_clinic'));
        $consultationType = in_array($rawConsultationType, ['online', 'video', 'video_call'], true) ? 'video_call' : $rawConsultationType;

        if ($consultationType === 'video_call') {
            $clinicModel = Clinic::find($clinicId);
            if (! $clinicModel || ! $clinicModel->hasVideoConsultationsEnabled()) {
                return $this->error(422, __('ميزة الاستشارات الطبية المرئية (كشف أونلاين) غير متاحة لهذه العيادة أو غير مفعلة في باقتها.'));
            }
        }

        // An online consultation has no follow-up price: it is always the online fee.
        if ($isOnlineBooking) {
            $requestedFollowup = false;
        }
        $hasRecentCompleted = ! $isOnlineBooking && $patientId
            && $this->followupFeeFor($clinicId, (int) $patientId, $clinicStaffId, (string) $date) !== null;

        if ($requestedFollowup && ! $hasRecentCompleted) {
            $staffActor = $actingUser instanceof ClinicStaff ? $actingUser : null;
            $mayOverrideFollowup = $staffActor
                && $staffActor->is_active
                && ($staffActor->staff_type === 'doctor' || $staffActor->hasPermission('manage_billing'));
            if (! $mayOverrideFollowup) {
                return $this->error(422, __('عفواً، لا يمكن حجز الموعد كسعر إعادة كشف (استشارة). لا توجد زيارة سابقة مكتملة ومؤهلة لنفس الطبيب خلال فترة المتابعة المسموح بها (:followup_window يوماً).', ['followup_window' => $followupWindow]));
            }
        }

        $staffActor = $actingUser instanceof ClinicStaff ? $actingUser : null;
        $mayOverrideFollowup = $staffActor
            && $staffActor->is_active
            && ($staffActor->staff_type === 'doctor' || $staffActor->hasPermission('manage_billing'));
        $isFollowup = $hasRecentCompleted || ($requestedFollowup && (bool) $mayOverrideFollowup);

        // 8. Build notes & check payment method
        $serviceId = isset($data['service_id']) && is_numeric($data['service_id']) && (int) $data['service_id'] > 0 ? (int) $data['service_id'] : null;
        // An online consultation has no service: it is one consultation at the online fee
        // the doctor sets in the online settings.
        if ($consultationType === 'video_call') {
            $serviceId = null;
        }

        $requestedMethod = $data['payment_method'] ?? 'cash';
        $isOnlinePayment = $this->isOnlinePaymentMethod($requestedMethod);
        $requestedGatewayName = $this->gatewayNameForPaymentMethod($requestedMethod);

        $service = null;
        if ($serviceId) {
            $service = Service::where('id', $serviceId)
                ->where('clinic_id', $clinicId)
                ->where('is_active', true)
                ->where(function ($query) use ($branchId) {
                    $query->whereNull('branch_id')->orWhere('branch_id', $branchId);
                })
                ->first();

            if (! $service) {
                return $this->error(422, __('الخدمة الطبية المحددة غير موجودة أو لا تنتمي لعيادتك.'));
            }
        }

        // Calculate amount
        $amount = 0.0;
        if ($isFollowup) {
            $amount = $followupFee;
        } elseif ($consultationType === 'video_call') {
            $videoSettings = \Illuminate\Support\Facades\DB::table('clinic_video_settings')
                ->where('clinic_id', $clinicId)
                ->first();
            $amount = $videoSettings ? (float) $videoSettings->consultation_fee : 0.0;
        } elseif ($service) {
            $amount = (float) $service->price;
        }
        // The price always comes from the clinic's own settings; never invent one. Every
        // service has a price (required when it is created); 0 means the clinic made it
        // free. Staff may book without a service (price settled at the visit).
        if (! $isFollowup && $amount <= 0.0 && ! $service && ! $isStaffUser) {
            return $this->error(422, __('يرجى اختيار الخدمة المطلوبة لإتمام الحجز.'));
        }

        // Free booking: a free follow-up, or a service the clinic priced at 0.
        $isFreeFollowup = $amount <= 0.0 && ($isFollowup || $service !== null);
        $freeMethod = $isFollowup ? 'free_followup' : 'free_service';

        // Patient picked a time on the phone but has not chosen how to pay yet.
        $isChoiceHold = $requestedMethod === self::PAYMENT_METHOD_NOT_CHOSEN && ! $isStaffUser && ! $isFreeFollowup;

        $clinic = Clinic::find($clinicId);
        if ($isOnlinePayment && ! $isFreeFollowup) {
            if (! $clinic || ! $clinic->hasOnlinePaymentsEnabled()) {
                return $this->error(422, __('الدفع الإلكتروني غير متاح لهذه العيادة بناءً على باقتها الحالية أو إعدادات البوابة.'));
            }
            if (! $clinicStaffId || ! ClinicStaff::whereKey($clinicStaffId)
                ->where('clinic_id', $clinicId)
                ->where('staff_type', 'doctor')
                ->where('is_active', true)
                ->exists()) {
                return $this->error(422, __('يجب تحديد طبيب نشط لديه حساب Paymob مستقل لإتمام الدفع الإلكتروني.'));
            }
        }

        // Deposit calculations
        $depositAmount = null;
        $remainingAmount = null;
        $amountToChargeOnline = $amount;

        // An online consultation takes no deposit: it is paid in full.
        if ($isOnlinePayment && ! $isFreeFollowup && $amount > 0 && $consultationType !== 'video_call') {
            $depType = $setting ? ($setting->deposit_type instanceof \Modules\Appointment\Enums\DepositType ? $setting->deposit_type->value : (string) ($setting->deposit_type ?? 'none')) : 'none';
            $depVal = $setting ? (float) ($setting->deposit_amount ?? 0.0) : 0.0;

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

        // A walk-in the clinic team registers for a patient standing at reception: in a clinic that
        // books by number, the shift's capacity does not turn them away.
        $isStaffWalkIn = $isStaffUser && ! empty($data['is_walk_in']);

        $bookedByType = $isStaffUser ? 'staff' : 'patient';
        $bookedById = $actingUser && isset($actingUser->id) ? (int) $actingUser->id : $patientId;

        // 9. Clash/Capacity check + create (atomic).
        // The lock closes the check-then-insert race when two identical booking
        // requests arrive at the same time. The database clash check remains
        // authoritative after the lock is released.
        $requestIdempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        $bookingPayloadFingerprint = hash('sha256', json_encode([
            'patient_id' => (int) $patientId,
            'branch_id' => (int) $branchId,
            'clinic_staff_id' => $clinicStaffId === null ? null : (int) $clinicStaffId,
            'service_id' => $serviceId === null ? null : (int) $serviceId,
            'date' => (string) $date,
            'start_time' => (string) $formattedStart,
            'end_time' => (string) $formattedEnd,
            'payment_method' => (string) $requestedMethod,
            'consultation_type' => (string) $consultationType,
            'is_followup' => (bool) $isFollowup,
            'notes' => (string) ($notes ?? ''),
            'booking_actor_type' => (string) $bookedByType,
            'booking_actor_id' => (int) $bookedById,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        // Lock at the shared scheduling-resource level, not the patient level.
        // When a doctor is selected, lock on (clinic, doctor, date) so bookings
        // for the same doctor across different branches serialize on one lock.
        // Otherwise fall back to (clinic, branch, date).
        $lockScope = $clinicStaffId
            ? ['doctor-day', (int) $clinicId, (int) $clinicStaffId, (string) $date]
            : ['branch-day', (int) $clinicId, (int) $branchId, (string) $date];
        $bookingLockFingerprint = implode('|', $lockScope);
        $bookingLock = Cache::lock(
            'appointment-create:'.(int) $clinicId.':'.hash('sha256', $bookingLockFingerprint),
            60
        );

        // Another booking for this doctor's day is being saved: wait for it (it takes well under a
        // second) instead of telling the patient to try again. Only a lock held longer than this
        // (something stuck) gives the "try again" answer.
        try {
            $bookingLock->block(5);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return $this->error(409, __('يوجد طلب حجز مماثل قيد المعالجة. يرجى الانتظار ثم المحاولة مرة أخرى.'));
        }

        try {
            $appointment = DB::transaction(function () use (
                $branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd,
                $clinicId, $patientId, $notes, $serviceId, $isOnlinePayment,
                $depositAmount, $remainingAmount, $isFollowup, $isFreeFollowup, $isChoiceHold, $freeMethod, $needsClinicApproval, $data,
                $consultationType, $bookedByType, $bookedById, $requestedMethod, $requestedGatewayName,
                $requestIdempotencyKey, $actingUser, $bookingPayloadFingerprint, $isStaffWalkIn
            ) {
                if ($requestIdempotencyKey !== '' && $this->hasColumnCached('appointments', 'idempotency_key')) {
                    $replayed = Appointment::withoutGlobalScopes()
                        ->where('clinic_id', $clinicId)
                        ->where('idempotency_key', $requestIdempotencyKey)
                        ->first();
                    if ($replayed) {
                        if ((int) $replayed->patient_id !== (int) $patientId) {
                            return 'idempotency_patient_mismatch';
                        }
                        if (! $this->hasColumnCached('appointments', 'idempotency_fingerprint')
                            || empty($replayed->idempotency_fingerprint)
                            || ! hash_equals((string) $replayed->idempotency_fingerprint, (string) $bookingPayloadFingerprint)) {
                            return 'idempotency_payload_mismatch';
                        }

                        return ['replay' => $replayed];
                    }
                }

                $setting = $this->getClinicAppointmentSetting($clinicId);
                // Online consultations always book exact times, even in a clinic that books by
                // number for in-person visits.
                $isTimeSlotEnabled = ($setting ? (bool) $setting->is_time_slot_enabled : true) || $consultationType === 'video_call';

                if ($isTimeSlotEnabled) {
                    $clashQuery = $this->applyDateFilter(Appointment::query(), 'appointment_date', (string) $date)
                        ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                        ->where('start_time', '<', $formattedEnd)
                        ->where('end_time', '>', $formattedStart);

                    if ($clinicStaffId) {
                        $clashQuery->where('clinic_id', $clinicId)->where('clinic_staff_id', $clinicStaffId);
                    } else {
                        $clashQuery->where('branch_id', $branchId);
                    }

                    $clash = $clashQuery->lockForUpdate()->exists();

                    if ($clash) {
                        return 'clash';
                    }

                    if ($clinicStaffId && class_exists(\Modules\VideoCall\Models\VideoCall::class) && $this->hasTableCached('video_calls')) {
                        $videoClash = $this->applyDateFilter(
                            \Modules\VideoCall\Models\VideoCall::where('clinic_id', $clinicId)
                                ->where('clinic_staff_id', $clinicStaffId),
                            'call_date',
                            (string) $date
                        )
                            ->activeSlotLocks()
                            ->where('start_time', '<', $formattedEnd)
                            ->where('end_time', '>', $formattedStart)
                            ->lockForUpdate()
                            ->exists();

                        if ($videoClash) {
                            return 'clash';
                        }
                    }

                    if ($this->hasTableCached('slot_reservations') && $clinicStaffId !== null) {
                        $inserted = DB::table('slot_reservations')->insertOrIgnore([
                            'clinic_id' => $clinicId,
                            'branch_id' => $branchId,
                            'clinic_staff_id' => $clinicStaffId,
                            'appointment_date' => $date,
                            'start_time' => $formattedStart,
                            'state' => 'held',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        if ((int) $inserted !== 1) {
                            return 'reservation_conflict';
                        }
                    }
                } else {
                    $shift = $this->findShiftForAppointment($branchId, $clinicStaffId, $date, $formattedStart, $formattedEnd);
                    if (! $isStaffWalkIn && $shift && $shift['capacity'] !== null && $shift['capacity'] > 0) {
                        $bookedCount = $this->applyDateFilter(
                            Appointment::where('branch_id', $branchId),
                            'appointment_date',
                            (string) $date
                        )
                            ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                            ->where('start_time', '<', $shift['end_time'])
                            ->where('end_time', '>', $shift['start_time'])
                            ->inClinic()
                            ->lockForUpdate()
                            ->count();

                        if ($bookedCount >= (int) $shift['capacity']) {
                            return 'full';
                        }
                    }
                }

                $initialStatus = $needsClinicApproval
                    ? 'pending'
                    : ((($isOnlinePayment || $isChoiceHold) && ! $isFreeFollowup) ? 'pending' : 'confirmed');

                $initialPaymentStatus = $isFreeFollowup
                    ? 'paid'
                    : ($needsClinicApproval ? 'unpaid' : (($isOnlinePayment || $isChoiceHold) ? 'pending' : 'unpaid'));

                $initialMethod = $isFreeFollowup
                    ? $freeMethod
                    : ($isChoiceHold
                        ? self::PAYMENT_METHOD_NOT_CHOSEN
                        : ($isOnlinePayment
                            ? ($requestedGatewayName === 'paymob' ? 'online_paymob' : $requestedMethod)
                            : 'cash'));

                $initialDeadline = (! $needsClinicApproval && ! $isFreeFollowup && ($isOnlinePayment || $isChoiceHold))
                    ? Carbon::now()->addMinutes($isChoiceHold ? self::PAYMENT_CHOICE_HOLD_MINUTES : 15)
                    : null;

                $assignedQueueNumber = null;
                if (! $isTimeSlotEnabled) {
                    $maxQueue = $this->applyDateFilter(
                        Appointment::withoutGlobalScopes()
                            ->where('clinic_id', $clinicId)
                            ->where('branch_id', $branchId)
                            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId)),
                        'appointment_date',
                        (string) $date
                    )
                        ->inClinic()
                        ->lockForUpdate()
                        ->max('queue_number');

                    $assignedQueueNumber = ($maxQueue ? (int) $maxQueue : 0) + 1;
                } else {
                    $existingCount = $this->applyDateFilter(
                        Appointment::withoutGlobalScopes()
                            ->where('clinic_id', $clinicId)
                            ->where('branch_id', $branchId)
                            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId)),
                        'appointment_date',
                        (string) $date
                    )
                        ->where('start_time', '<=', $formattedStart)
                        ->whereNotIn('status', ['cancelled', 'rejected'])
                        ->inClinic()
                        ->count();

                    $assignedQueueNumber = max(1, $existingCount + 1);
                }
                // An online consultation has no place in the clinic queue.
                if ($consultationType === 'video_call') {
                    $assignedQueueNumber = null;
                }

                $appointmentData = [
                    'clinic_id' => $clinicId,
                    'branch_id' => $branchId,
                    'patient_id' => $patientId,
                    'booked_by_patient_id' => ($actingUser instanceof Patient && (int) $actingUser->id !== (int) $patientId) ? (int) $actingUser->id : null,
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
                    'paid_amount' => 0.0,
                    'deposit_amount' => $depositAmount,
                    'remaining_amount' => $remainingAmount,
                    'is_followup' => $isFollowup,
                    'payment_deadline_at' => $initialDeadline,
                    'notes' => $notes,
                    'idempotency_key' => $requestIdempotencyKey !== '' ? $requestIdempotencyKey : null,
                    'idempotency_fingerprint' => $requestIdempotencyKey !== '' ? $bookingPayloadFingerprint : null,
                ];
                if ($this->hasColumnCached('appointments', 'consultation_type')) {
                    $appointmentData['consultation_type'] = $consultationType;
                }
                foreach (['visit_address', 'visit_latitude', 'visit_longitude'] as $visitField) {
                    if (array_key_exists($visitField, $data) && $this->hasColumnCached('appointments', $visitField)) {
                        $appointmentData[$visitField] = $data[$visitField];
                    }
                }

                $existingColumns = $this->getColumnListingCached('appointments');
                $safeAppointmentData = array_intersect_key($appointmentData, array_flip($existingColumns));

                $appointment = Appointment::create($safeAppointmentData);

                if ($isTimeSlotEnabled && $clinicStaffId !== null && $this->hasTableCached('slot_reservations')) {
                    $this->applyDateFilter(
                        DB::table('slot_reservations')
                            ->where('clinic_id', $clinicId)->where('branch_id', $branchId)->where('clinic_staff_id', $clinicStaffId),
                        'appointment_date',
                        (string) $date
                    )
                        ->where('start_time', $formattedStart)
                        ->update(['appointment_id' => $appointment->id, 'state' => 'booked', 'updated_at' => now()]);
                }
                $this->recordTransition($appointment, null, $initialStatus, $actingUser, 'appointment.created');

                if ($consultationType === 'video_call' && $this->hasColumnCached('appointments', 'consultation_type')) {
                    app(\Modules\VideoCall\Services\VideoCallBookingService::class)
                        ->createForAppointment($appointment, $bookedByType, $bookedById);
                }

                return $appointment;
            });
        } catch (\Throwable $e) {
            if ($this->isBookingConflictException($e)) {
                \Illuminate\Support\Facades\Log::warning('Appointment save lock/conflict contention', [
                    'exception' => get_class($e),
                    'exception_message' => $e->getMessage(),
                    'clinic_id' => $clinicId,
                    'patient_id' => $patientId,
                ]);

                return $this->error(409, __('الفترة المختارة لم تعد متاحة أو يوجد طلب حجز مماثل قيد المعالجة. يرجى المحاولة مرة أخرى.'), 'SLOT_CONFLICT');
            }

            \Illuminate\Support\Facades\Log::error('Appointment save error', [
                'exception' => get_class($e),
                'exception_message' => $e->getMessage(),
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
            ]);

            return $this->error(500, __('حدث خطأ أثناء حفظ الموعد. يرجى المحاولة مرة أخرى.'));
        } finally {
            $bookingLock->release();
        }

        if ($appointment === 'idempotency_patient_mismatch') {
            return $this->error(422, __('مفتاح منع التكرار مستخدم مسبقاً لمريض آخر أو بيانات مختلفة.'), 'IDEMPOTENCY_MISMATCH');
        }

        if ($appointment === 'idempotency_payload_mismatch') {
            return $this->error(422, __('مفتاح منع التكرار مستخدم لبيانات حجز مختلفة. استخدم مفتاحاً جديداً.'), 'IDEMPOTENCY_MISMATCH');
        }

        if ($appointment === 'clash') {
            return $this->error(422, __('يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.'));
        }

        if ($appointment === 'full') {
            return $this->error(422, __('اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إضافة حجز جديد.'));
        }

        if ($appointment === 'reservation_conflict') {
            return $this->error(409, __('الفترة المختارة لم تعد متاحة.'), 'SLOT_UNAVAILABLE');
        }

        if (is_array($appointment) && isset($appointment['replay'])) {
            $replayed = $appointment['replay']->fresh(['branch', 'doctor', 'patient', 'service', 'clinic']);

            return ['success' => true, 'status_code' => 200, 'message' => __('تمت إعادة نتيجة الطلب السابق.'), 'idempotent_replay' => true, 'booking_code' => $replayed->booking_code, 'data' => $this->formatAppointmentItem($replayed)];
        }

        if (! $appointment || ! ($appointment instanceof Appointment)) {
            return $this->error(422, __('تعذر إتمام الحجز.'));
        }

        $appointment->load(['branch', 'doctor', 'patient', 'service', 'clinic']);

        // Free booking (follow-up or a service priced at 0): nothing to pay, so it is real now.
        if ($isFreeFollowup) {
            $this->pushNotification->notifyNewAppointment($appointment, $actingUser);
            if ($appointment->status === 'confirmed' && $actingUser instanceof Patient) {
                $this->pushNotification->notifyAppointmentConfirmed($appointment);
            }

            return [
                'success' => true,
                'status_code' => 201,
                'message' => $isFollowup
                    ? __('تم تأكيد حجز موعد الاستشارة المجانية بنجاح.')
                    : __('تم تأكيد حجز الخدمة المجانية بنجاح.'),
                'booking_code' => $appointment->booking_code,
                'payment' => [
                    'required' => false,
                    'method' => $freeMethod,
                    'is_followup' => $isFollowup,
                ],
                'data' => $this->formatAppointmentItem($appointment),
            ];
        }

        // If clinic requires approval by staff and user is not staff, halt direct payment & wait for staff review
        if ($needsClinicApproval) {
            $this->pushNotification->notifyNewAppointment($appointment, $actingUser);

            return [
                'success' => true,
                'status_code' => 201,
                'message' => __('تم تسجيل طلب الحجز بنجاح وهو قيد مراجعة طاقم العيادة للموافقة عليه.').($isOnlinePayment ? __(' سيتم إشعاركم فور الموافقة لإتمام عملية السداد.') : ''),
                'booking_code' => $appointment->booking_code,
                'payment' => [
                    'required' => false,
                    'pending_approval' => true,
                    'method' => $requestedMethod,
                ],
                'data' => $this->formatAppointmentItem($appointment),
            ];
        }

        // Only a held slot: nobody is told until the patient chooses cash or pays.
        if ($isChoiceHold) {
            return [
                'success' => true,
                'status_code' => 201,
                'message' => __('تم حجز الموعد مؤقتاً. اختر طريقة الدفع لإتمام الحجز.'),
                'booking_code' => $appointment->booking_code,
                'payment' => [
                    'required' => true,
                    'method' => self::PAYMENT_METHOD_NOT_CHOSEN,
                    'deadline_at' => $appointment->payment_deadline_at?->toIso8601String(),
                ],
                'data' => $this->formatAppointmentItem($appointment),
            ];
        }

        // Route every booking-created checkout through the same durable attempt
        // path used by patient retries, staff approval, and the appointment API.
        if ($isOnlinePayment && $clinic) {
            $paymentResult = $this->initiatePatientPayment(
                (int) $appointment->id,
                $patient,
                $this->paymobChannelForMethod($requestedMethod) ?? 'card',
            );

            if (! ($paymentResult['success'] ?? false)) {
                // Keep the booking and reserved slot intact. A provider timeout may
                // have an unresolved outcome, which the durable attempt must recover.
                return [
                    'success' => false,
                    'status_code' => (int) ($paymentResult['status_code'] ?? 502),
                    'message' => $paymentResult['message'] ?? __('تعذر بدء الدفع الإلكتروني. أعد المحاولة من صفحة الحجز.'),
                    'booking_code' => $appointment->booking_code,
                    'appointment_id' => $appointment->id,
                    'payment' => [
                        'required' => true,
                        'status' => 'pending',
                        'retry_allowed' => true,
                    ],
                    'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient', 'service', 'clinic'])),
                ];
            }

            $paymentData = $paymentResult['data'];
            $gatewayMode = $paymentData['gateway_mode'];
            $isLive = (bool) $paymentData['is_live'];
            $isSandbox = (bool) $paymentData['is_sandbox'];
            $isSandboxMock = (bool) $paymentData['is_sandbox_mock'];

            return [
                'success' => true,
                'status_code' => 201,
                'message' => ($depositAmount !== null && $depositAmount < $amount)
                    ? __('تم تسجيل طلب الحجز مبدئياً. يرجى سداد العربون لتأكيد الموعد.')
                    : __('تم تسجيل طلب الحجز مبدئياً. يرجى إتمام السداد لتأكيد الموعد.'),
                'booking_code' => $appointment->booking_code,
                'payment' => [
                    'required' => true,
                    'method' => $this->paymobChannelForMethod($requestedMethod) ?? 'card',
                    'redirect_url' => $paymentData['redirect_url'],
                    'payment_token' => $paymentData['payment_token'],
                    'amount' => $paymentData['amount'],
                    'total_amount' => $amount,
                    'deposit_amount' => $depositAmount,
                    'remaining_amount' => $remainingAmount,
                    'deadline_at' => $paymentData['deadline_at'],
                    'is_live' => $isLive,
                    'is_sandbox_mock' => $isSandboxMock,
                    'is_sandbox' => $isSandbox,
                    'gateway_mode' => $gatewayMode,
                ],
                'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient', 'service', 'clinic'])),
            ];
        }

        // Send Push Notification for Instant Confirmed Cash Appointments
        $this->pushNotification->notifyNewAppointment($appointment, $actingUser);
        if ($appointment->status === 'confirmed' && $actingUser instanceof Patient) {
            $this->pushNotification->notifyAppointmentConfirmed($appointment);
        }

        return [
            'success' => true,
            'status_code' => 201,
            'message' => __('تم تأكيد حجز الموعد بنجاح دون أي تعارض.'),
            'booking_code' => $appointment->booking_code,
            'payment' => [
                'required' => false,
                'method' => 'cash',
            ],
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
            return $this->error(400, __('يمكن تأكيد الحجوزات التي هي قيد المراجعة فقط. الحالة الحالية: ').$appointment->status);
        }

        if ($appointment->reschedule_requested_at) {
            return $this->approveMoveRequest($appointment, $actingUser);
        }

        $isOnlinePayment = $this->isOnlinePaymentMethod($appointment->payment_method);
        $isPaid = ($appointment->payment_status === 'paid');

        // Approved, but the patient still has to choose how to pay (and pay) before
        // the booking counts. Keep it pending with the clinic's payment deadline.
        if ($appointment->payment_method === self::PAYMENT_METHOD_NOT_CHOSEN && ! $isPaid) {
            $timeoutHours = $this->paymentTimeoutHours((int) $appointment->clinic_id, (string) $appointment->consultation_type === 'video_call');

            $appointment->update([
                'payment_status' => 'pending',
                'payment_deadline_at' => Carbon::now()->addHours($timeoutHours),
            ]);
            $this->recordTransition($appointment, 'pending', 'pending', $actingUser, 'appointment.approved_awaiting_payment');

            try {
                $this->pushNotification->notifyAppointmentApprovedPendingPayment(
                    $appointment->fresh(['branch', 'doctor', 'patient', 'clinic']),
                    route('mobile.booking.payment', [
                        'booking_code' => $appointment->booking_code,
                        'appointment_id' => $appointment->id,
                    ], false)
                );
            } catch (\Throwable) {
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تمت الموافقة على طلب الحجز. سيتأكد الحجز بعد أن يختار المريض طريقة الدفع ويسدد.'),
                'booking_code' => $appointment->booking_code,
                'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
            ];
        }

        if ($isOnlinePayment && ! $isPaid) {
            $timeoutHours = $this->paymentTimeoutHours((int) $appointment->clinic_id, (string) $appointment->consultation_type === 'video_call');
            $deadline = Carbon::now()->addHours($timeoutHours);

            $appointment->update([
                'payment_status' => 'pending',
                'payment_deadline_at' => $deadline,
            ]);

            $clinic = Clinic::find($appointment->clinic_id);
            $paymentData = null;

            if ($clinic && $clinic->hasOnlinePaymentsEnabled()) {
                try {
                    $appointment->loadMissing('patient');
                    $channel = $this->paymobChannelForMethod($appointment->payment_method) ?? 'card';
                    $paymentResult = $this->initiatePatientPayment(
                        (int) $appointment->id,
                        $appointment->patient,
                        $channel
                    );
                    if (! ($paymentResult['success'] ?? false)) {
                        if (($paymentResult['status_code'] ?? null) === 422) {
                            return $this->error(502, __('تمت مراجعة الحجز لكن تعذر تجهيز رابط الدفع. حدّث بيانات الفوترة أو إعدادات حساب الطبيب ثم أعد المحاولة.'));
                        }

                        return $paymentResult;
                    }

                    $data = $paymentResult['data'];
                    $paymentData = [
                        'required' => true,
                        'redirect_url' => $data['redirect_url'],
                        'payment_token' => $data['payment_token'],
                        'amount' => $data['amount'],
                        'deadline_at' => $data['deadline_at'],
                        'is_live' => $data['is_live'],
                        'is_sandbox_mock' => $data['is_sandbox_mock'],
                        'is_sandbox' => $data['is_sandbox'],
                        'gateway_mode' => $data['gateway_mode'],
                    ];
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to initiate payment on confirm.', [
                        'exception' => get_class($e),
                        'appointment_id' => $appointment->id,
                    ]);
                }
            }

            if ($paymentData === null) {
                return $this->error(502, __('تمت مراجعة الحجز لكن تعذر تجهيز رابط الدفع. حدّث بيانات الفوترة أو إعدادات حساب الطبيب ثم أعد المحاولة.'));
            }

            try {
                $this->pushNotification->notifyAppointmentApprovedPendingPayment(
                    $appointment->fresh(['branch', 'doctor', 'patient', 'clinic']),
                    $paymentData['redirect_url'] ?? null
                );
            } catch (\Throwable) {
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تمت الموافقة على طلب الحجز بنجاح. تم تفعيل مرحلة السداد للمريض وتوليد رابط الدفع.'),
                'booking_code' => $appointment->booking_code,
                'payment' => $paymentData,
                'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
            ];
        }

        // Online consultation paid by a transfer outside the app (InstaPay, wallet): the clinic
        // confirms here that the money arrived, which confirms the booking and marks it paid.
        if ($this->isAwaitingOfflineTransfer($appointment)) {
            DB::transaction(function () use ($appointment, $actingUser) {
                $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->first();
                if (! $locked || ! $this->isAwaitingOfflineTransfer($locked)) {
                    return;
                }
                $received = max(0, round($this->bookingPrice($locked) - (float) ($locked->coupon_discount ?? 0), 2));
                $locked->update([
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'paid_amount' => $received,
                    'payment_deadline_at' => null,
                ]);
                $this->recordTransition($locked, 'pending', 'confirmed', $actingUser, 'appointment.offline_transfer_received');
                $locked->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled', 'payment_status' => 'paid', 'paid_amount' => $received]);
            });
            DB::afterCommit(function () use ($appointment) {
                try {
                    $this->pushNotification->notifyAppointmentConfirmed($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']));
                } catch (\Throwable) {
                }
            });

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم تأكيد استلام المبلغ وتأكيد الحجز.'),
                'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
            ];
        }

        $fromStatus = $appointment->status;
        DB::transaction(function () use ($appointment, $fromStatus, $actingUser) {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->first();
            if ($locked && $locked->status === 'pending') {
                $locked->update(['status' => 'confirmed']);
                $this->recordTransition($locked, $fromStatus, 'confirmed', $actingUser, 'appointment.confirmed');
                $locked->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);
            }
        });

        // Send Push Notification to patient strictly via afterCommit
        DB::afterCommit(function () use ($appointment) {
            try {
                $this->pushNotification->notifyAppointmentConfirmed($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']));
            } catch (\Throwable) {
            }
        });

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم تأكيد الحجز بنجاح.'),
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Reject a pending appointment. Staff only.
     */
    public function rejectAppointment(int $id, $actingUser, ?string $reason): array
    {
        // One rejection at a time per booking: two quick taps must not refund twice.
        $clinicKey = $actingUser instanceof ClinicStaff ? (int) $actingUser->clinic_id : 0;
        $lock = Cache::lock('appointment-reject:'.$clinicKey.':'.$id, 60);
        if (! $lock->get()) {
            return $this->error(409, __('جاري تنفيذ طلب آخر على هذا الحجز، حاول مرة أخرى بعد لحظات.'));
        }

        try {
            return $this->rejectAppointmentLocked($id, $actingUser, $reason);
        } finally {
            $lock->release();
        }
    }

    private function rejectAppointmentLocked(int $id, $actingUser, ?string $reason): array
    {
        $appointment = $this->findForStaff($id, $actingUser);
        if (isset($appointment['success'])) {
            return $appointment;
        }

        if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return $this->error(400, __('لا يمكن رفض موعد بهذه الحالة. الحالة الحالية: ').$appointment->status);
        }

        if ($appointment->status === 'pending' && $appointment->reschedule_requested_at) {
            return $this->declineMoveRequest($appointment, $actingUser, $reason);
        }

        $refundNotice = null;
        $paidPayment = Payment::where('appointment_id', $appointment->id)
            ->whereIn('status', ['paid', 'completed', 'success'])
            ->latest('id')
            ->first();

        $paidAmount = (float) ($appointment->paid_amount > 0
            ? $appointment->paid_amount
            : ($paidPayment?->amount ?? 0.0));

        if ((in_array($appointment->payment_status, ['paid', 'partial_paid'], true) || $paidPayment) && $paidAmount > 0) {
            if ($this->isOnlinePaymentMethod($appointment->payment_method) || ($paidPayment && $paidPayment->gateway_name !== 'cash')) {
                $refundResult = $this->attemptOnlineRefund(
                    $appointment,
                    $paidAmount,
                    $reason ?: 'رفض الحجز من قِبل العيادة'
                );

                if ($refundResult['success']) {
                    $appointment->payment_status = 'refunded';
                    $refundNotice = 'تم استرداد المبلغ إلكترونياً تلقائياً لحساب المريض على Paymob.';
                } else {
                    $refundNotice = 'تعذر استرداد المبلغ إلكترونياً تلقائياً، يرجى مراجعته من شاشة المدفوعات.';
                }
            } else {
                $refundNotice = 'يجب رد المبلغ نقداً من استقبال العيادة.';
            }
        }

        $fromStatus = $appointment->status;
        $appointment->update([
            'status' => 'rejected',
            'payment_status' => $appointment->payment_status,
            'rejection_reason' => $reason ?: ($refundNotice ?: 'تم الرفض من قِبل العيادة.'),
        ]);
        $this->releaseReservation($appointment);
        $this->recordTransition($appointment, $fromStatus, 'rejected', $actingUser, $reason ?: 'appointment.rejected');

        // Resolve linked patient dispute if exists
        if (\Illuminate\Support\Facades\Schema::hasTable('patient_disputes')) {
            \Illuminate\Support\Facades\DB::table('patient_disputes')
                ->where('appointment_id', $appointment->id)
                ->where('status', '!=', 'resolved')
                ->update([
                    'status' => 'resolved',
                    'admin_notes' => 'تم رفض الموعد واسترداد المبلغ لحساب المريض وتسوية الشكوى تلقائياً.',
                    'resolved_at' => now(),
                ]);
        }

        // Send Push Notification to patient
        $this->pushNotification->notifyAppointmentRejected($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']), $reason);

        $msg = __('تم رفض الحجز.');
        if ($refundNotice) {
            $msg .= ' '.$refundNotice;
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => $msg,
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * Mark an appointment as completed after the visit. Staff only.
     */
    public function completeAppointment(int $id, $actingUser): array
    {
        return DB::transaction(function () use ($id, $actingUser) {
            $appointment = $this->findForStaff($id, $actingUser);
            if (isset($appointment['success'])) {
                return $appointment;
            }

            $locked = Appointment::whereKey($id)->lockForUpdate()->first();
            if (! $locked || ! in_array($locked->status, ['confirmed', 'rescheduled'], true)) {
                return $this->error(400, __('يمكن إكمال المواعيد المؤكدة أو المعاد جدولتها فقط. الحالة الحالية: ').($locked?->status ?? 'non_existent'));
            }

            $fromStatus = $locked->status;
            $locked->update(['status' => 'completed']);
            $this->recordTransition($locked, $fromStatus, 'completed', $actingUser, 'appointment.completed');

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم تسجيل الزيارة كمكتملة.'),
                'data' => $this->formatAppointmentItem($locked->fresh(['branch', 'doctor', 'patient'])),
            ];
        });
    }

    /**
     * Mark an appointment as no-show. Staff only.
     */
    public function markNoShow(int $id, $actingUser): array
    {
        return DB::transaction(function () use ($id, $actingUser) {
            $appointment = $this->findForStaff($id, $actingUser);
            if (isset($appointment['success'])) {
                return $appointment;
            }

            $locked = Appointment::whereKey($id)->lockForUpdate()->first();
            if (! $locked || ! in_array($locked->status, ['confirmed', 'rescheduled'], true)) {
                return $this->error(400, __('يمكن تسجيل الغياب للمواعيد المؤكدة فقط. الحالة الحالية: ').($locked?->status ?? 'non_existent'));
            }

            $fromStatus = $locked->status;
            $locked->update(['status' => 'no_show']);
            $this->releaseReservation($locked);
            $this->recordTransition($locked, $fromStatus, 'no_show', $actingUser, 'appointment.no_show');

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم تسجيل المريض كغائب (no-show).'),
                'data' => $this->formatAppointmentItem($locked->fresh(['branch', 'doctor', 'patient'])),
            ];
        });
    }

    /**
     * Cancel all appointments in a specific branch/date.
     * Returns count of affected appointments before cancelling.
     * Staff only — requires confirm_appointments permission.
     */
    public function cancelDay(int $branchId, string $date, $actingUser, bool $confirmed = false): array
    {
        if (! $actingUser instanceof ClinicStaff) {
            return $this->error(403, __('هذا الإجراء متاح للطاقم الطبي فقط.'));
        }

        $branch = Branch::where('id', $branchId)->where('clinic_id', $actingUser->clinic_id)->first();
        if (! $branch) {
            return $this->error(403, __('الفرع المحدد لا ينتمي لعيادتك.'));
        }

        $affected = Appointment::where('branch_id', $branchId)
            ->where('appointment_date', \App\Support\DayValue::of($date))
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
            ->count();

        // Step 1: Preview — return count without cancelling
        if (! $confirmed) {
            return [
                'success' => true,
                'status_code' => 200,
                'requires_confirm' => true,
                'message' => __('سيتم إلغاء :affected حجز في هذا اليوم. أرسل confirmed=true لتأكيد العملية.', ['affected' => $affected]),
                'affected_count' => $affected,
                'branch' => $branch->name,
                'date' => $date,
            ];
        }

        // Step 2: Execute cancellation
        // Fetch affected appointments with patient and clinic relations before updating status
        $affectedAppointments = Appointment::with(['patient', 'branch.clinic'])
            ->where('branch_id', $branchId)
            ->where('appointment_date', \App\Support\DayValue::of($date))
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
            ->get();

        foreach ($affectedAppointments as $apt) {
            [$paymentStatus, $refundNote] = $this->refundForClinicCancellation($apt, 'إلغاء جميع مواعيد اليوم');
            $cancellationReason = 'تم إلغاء جميع مواعيد هذا اليوم من قِبل العيادة.'.$refundNote;

            DB::transaction(function () use ($apt, $paymentStatus, $cancellationReason, $actingUser) {
                $lockedAppointment = Appointment::withoutGlobalScopes()
                    ->whereKey($apt->id)
                    ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                    ->lockForUpdate()
                    ->first();

                if (! $lockedAppointment) {
                    return;
                }

                $fromStatus = $lockedAppointment->status;
                $lockedAppointment->update([
                    'status' => 'cancelled',
                    'payment_status' => $paymentStatus,
                    'rejection_reason' => $cancellationReason,
                ]);
                $this->releaseReservation($lockedAppointment);
                $this->recordTransition($lockedAppointment, $fromStatus, 'cancelled', $actingUser, $cancellationReason);
            });
        }

        // Send Firebase push notification to all affected patients strictly via afterCommit
        DB::afterCommit(function () use ($branch, $date, $affectedAppointments) {
            try {
                $this->pushNotification->notifyDayCancelled($branch->loadMissing('clinic'), $date, $affectedAppointments);
            } catch (\Throwable) {
            }
        });

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم إلغاء :affected حجز ليوم :date بنجاح.', ['affected' => $affected, 'date' => $date]),
            'affected_count' => $affected,
        ];
    }

    // -------------------------------------------------------------------------
    // Cancel & Reschedule (Patient or Staff)
    // -------------------------------------------------------------------------

    /**
     * Cancel an appointment. Patient can cancel their own; staff can cancel any in their clinic.
     */
    public function cancelAppointment(int $appointmentId, $actingUser, string|array|null $reason = null): array
    {
        // Step 1 (locked, quick): cancel the booking and free its time. The gateway refund runs
        // in step 2, after the lock is gone: a slow Paymob never holds the booking, and a
        // refund that went through is never rolled back by a later database error.
        $step = DB::transaction(function () use ($appointmentId, $actingUser, $reason) {
            $appointment = Appointment::with(['branch', 'doctor', 'patient'])
                ->whereKey($appointmentId)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return $this->error(404, __('mobile.backend.cancel.not_found'));
            }

            if (! $this->canActOnAppointment($appointment, $actingUser)) {
                $msg = ($actingUser instanceof Patient || $actingUser instanceof PatientGlobalProfile)
                    ? __('mobile.backend.cancel.not_yours')
                    : __('mobile.backend.cancel.not_allowed');

                return $this->error(403, $msg);
            }

            if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
                return $this->error(400, __('mobile.backend.cancel.already_closed'));
            }

            // An online consultation: the patient may cancel only up to the clinic's set days before it.
            if (($actingUser instanceof Patient || $actingUser instanceof PatientGlobalProfile)
                && ! $this->patientMayChangeOnlineConsultation($appointment)) {
                return $this->error(422, $this->onlineChangeWindowClosedMessage($appointment));
            }

            $category = null;
            $reasonText = null;

            if (is_array($reason)) {
                $category = $reason['cancellation_category'] ?? null;
                $reasonText = $reason['cancellation_reason'] ?? $reason['reason'] ?? $reason['custom_notes'] ?? null;
                if (! $reasonText && $category) {
                    $categoryLabels = [
                        'emergency' => 'ظرف طارئ غير متوقع',
                        'schedule_conflict' => 'تعارض في المواعيد أو الرغبة في تغيير التاريخ',
                        'health_improved' => 'تحسنت الحالة الصحية بفضل الله',
                        'financial' => 'ظروف مادية أو تكلفة الكشف',
                        'distance_traffic' => 'صعوبة في المواصلات أو بعد المسافة',
                        'other' => 'أسباب شخصية أخرى',
                    ];
                    $reasonText = $categoryLabels[$category] ?? $category;
                }
            } elseif (is_string($reason)) {
                $reasonText = trim($reason);
                $categoryMap = [
                    'ظرف طارئ غير متوقع' => 'emergency',
                    'ظرف طارئ' => 'emergency',
                    'تغيير الموعد لتاريخ آخر' => 'schedule_conflict',
                    'تحسنت الحالة الصحية بفضل الله' => 'health_improved',
                    'emergency' => 'emergency',
                    'schedule_conflict' => 'schedule_conflict',
                    'health_improved' => 'health_improved',
                    'financial' => 'financial',
                    'distance_traffic' => 'distance_traffic',
                    'other' => 'other',
                ];
                $category = $categoryMap[$reasonText] ?? null;
            }

            $isEligibleForRefund = true;
            $refundNotice = null;
            $needsOnlineRefund = false;

            // إذا كان الإلغاء من المريض، نتحقق من مهلة الاسترداد المحددة في إعدادات العيادة
            if (($actingUser instanceof Patient || $actingUser instanceof PatientGlobalProfile)
                && ! $this->patientCancellationIsWithinRefundWindow($appointment)) {
                $isEligibleForRefund = false;
                $refundNotice = __('mobile.backend.cancel.no_refund_window');
            }

            if ($isEligibleForRefund && in_array($appointment->payment_status, ['paid', 'partial_paid'], true) && (float) $appointment->paid_amount > 0) {
                if ($this->isOnlinePaymentMethod($appointment->payment_method)) {
                    $needsOnlineRefund = true; // done in step 2, outside the lock
                } else {
                    // A cash payment is not a refund until the cash is actually
                    // handed back and recorded by staff.
                    $refundNotice = __('mobile.backend.cancel.cash_refund_at_clinic');
                }
            }

            $fromStatus = $appointment->status;
            $effectiveReason = $reasonText ?: ($refundNotice ?: __('mobile.backend.cancel.default_reason'));

            $updateData = [
                'status' => 'cancelled',
                'payment_status' => $appointment->payment_status,
                'rejection_reason' => $effectiveReason,
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'cancellation_category')) {
                $updateData['cancellation_category'] = $category;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'cancellation_reason')) {
                $updateData['cancellation_reason'] = $reasonText;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'cancelled_at')) {
                $updateData['cancelled_at'] = Carbon::now();
            }

            $appointment->update($updateData);
            $this->releaseReservation($appointment);
            $this->recordTransition($appointment, $fromStatus, 'cancelled', $actingUser, $effectiveReason);

            // Resolve linked patient dispute if exists
            if (\Illuminate\Support\Facades\Schema::hasTable('patient_disputes')) {
                \Illuminate\Support\Facades\DB::table('patient_disputes')
                    ->where('appointment_id', $appointment->id)
                    ->where('status', '!=', 'resolved')
                    ->update([
                        'status' => 'resolved',
                        'admin_notes' => 'تم إلغاء الموعد واسترداد المبلغ لحساب المريض وتسوية الشكوى تلقائياً.',
                        'resolved_at' => now(),
                    ]);
            }

            return [
                'cancelled' => true,
                'appointment_id' => (int) $appointment->id,
                'needs_online_refund' => $needsOnlineRefund,
                'refund_amount' => (float) $appointment->paid_amount,
                'reason_text' => $reasonText,
                'refund_notice' => $refundNotice,
                'effective_reason' => $effectiveReason,
            ];
        });

        if (! ($step['cancelled'] ?? false)) {
            return $step; // refused (not found, not allowed, already closed, ...)
        }

        $refundNotice = $step['refund_notice'];
        $effectiveReason = $step['effective_reason'];

        // Step 2: the gateway refund, with no lock held.
        if ($step['needs_online_refund']) {
            $appointment = Appointment::findOrFail($step['appointment_id']);
            $refundResult = $this->attemptOnlineRefund($appointment, $step['refund_amount'], $step['reason_text'] ?: 'إلغاء الموعد');

            if ($refundResult['success']) {
                $appointment->update(['payment_status' => 'refunded']);
                if ((float) ($refundResult['cash_to_return'] ?? 0) > 0) {
                    $refundNotice = __('تم رد :online ج.م إلكترونياً، والباقي :cash ج.م يترد نقداً من استقبال العيادة.', [
                        'online' => $refundResult['online_refunded'], 'cash' => $refundResult['cash_to_return'],
                    ]);
                }
            } else {
                $refundNotice = __('mobile.backend.cancel.online_refund_pending');
                if (! $step['reason_text']) {
                    $effectiveReason = $refundNotice;
                    $appointment->update(['rejection_reason' => $effectiveReason]);
                }
            }
        }

        $appointment = Appointment::with(['branch.clinic', 'doctor', 'patient'])->findOrFail($step['appointment_id']);
        try {
            $this->pushNotification->notifyAppointmentCancelled($appointment, $actingUser, $effectiveReason);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Push notification cancellation dispatch error: '.$e->getMessage());
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => $refundNotice ? __('mobile.backend.cancel.success_with_notice', ['notice' => $refundNotice]) : __('mobile.backend.cancel.success'),
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * The clinic's refund window: a patient who cancels at least this long before
     * the visit gets the money back. No window (0 days, 0 hours) = refund any time.
     */
    public function patientCancellationIsWithinRefundWindow(Appointment $appointment): bool
    {
        // An online consultation the patient may still cancel is refunded (its own window).
        if ((string) $appointment->consultation_type === 'video_call') {
            return $this->patientMayChangeOnlineConsultation($appointment);
        }

        $setting = ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
        $requiredMinutes = ((int) ($setting?->cancellation_refund_days ?? 0) * 24 * 60)
            + ((int) ($setting?->cancellation_refund_hours ?? 0) * 60);

        if ($requiredMinutes <= 0 || ! $appointment->appointment_date || ! $appointment->start_time) {
            return true;
        }

        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date->format('Y-m-d');

        return Carbon::now()->diffInMinutes(Carbon::parse($date.' '.$appointment->start_time), false) >= $requiredMinutes;
    }

    /**
     * What the patient gets back if they cancel right now, for the cancel screen.
     *
     * @return array{policy: string, is_paid: bool, refundable_now: bool, is_online: bool, amount: float}
     */
    public function patientCancellationRefundPreview(Appointment $appointment): array
    {
        $setting = ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
        $amount = (float) $appointment->paid_amount;

        return [
            'policy' => ClinicAppointmentSetting::refundPolicyText($setting),
            'is_paid' => in_array($appointment->payment_status, ['paid', 'partial_paid'], true) && $amount > 0,
            'refundable_now' => $this->patientCancellationIsWithinRefundWindow($appointment),
            'is_online' => $this->isOnlinePaymentMethod($appointment->payment_method),
            'amount' => $amount,
        ];
    }

    /**
     * Reschedule an existing appointment to another available slot.
     */
    public function rescheduleAppointment(int $appointmentId, array $data, $actingUser): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient', 'service'])->find($appointmentId);

        if (! $appointment) {
            return $this->error(404, __('الموعد المحدد غير موجود.'));
        }

        if (! $this->canActOnAppointment($appointment, $actingUser)) {
            return $this->error(403, __('غير مصرح لك بتعديل هذا الموعد.'));
        }

        if (in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
            return $this->error(400, __('لا يمكن إعادة جدولة موعد بهذه الحالة.'));
        }

        // An online consultation: the patient may move it only up to the clinic's set days before it.
        if (($actingUser instanceof Patient || $actingUser instanceof PatientGlobalProfile)
            && ! $this->patientMayChangeOnlineConsultation($appointment)) {
            return $this->error(422, $this->onlineChangeWindowClosedMessage($appointment));
        }

        $clinicId = (int) $appointment->clinic_id;

        // 1. Resolve Target Branch
        $targetBranchId = isset($data['branch_id']) && ! empty($data['branch_id'])
            ? (int) $data['branch_id']
            : (int) $appointment->branch_id;

        $targetBranch = Branch::where('id', $targetBranchId)->where('clinic_id', $clinicId)->first();
        if (! $targetBranch) {
            return $this->error(422, __('فرع العيادة المحدد غير موجود أو لا ينتمي لهذه العيادة.'));
        }

        // 2. Resolve Doctor (Clinic Staff)
        $clinicStaffId = isset($data['clinic_staff_id']) && ! empty($data['clinic_staff_id'])
            ? (int) $data['clinic_staff_id']
            : ($appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null);

        if ($clinicStaffId) {
            $staff = ClinicStaff::where('id', $clinicStaffId)->where('clinic_id', $clinicId)->first();
            if (! $staff) {
                return $this->error(422, __('الطبيب المعالج المحدد غير موجود أو لا ينتمي لهذه العيادة.'));
            }
        }

        // 3. Resolve Service & Branch-specific pricing
        $currentService = $appointment->service ?? ($appointment->service_id ? Service::find($appointment->service_id) : null);
        $targetService = null;
        $targetServiceId = null;

        if (isset($data['service_id']) && ! empty($data['service_id'])) {
            $requestedServiceId = (int) $data['service_id'];
            $chosenService = Service::where('id', $requestedServiceId)->where('clinic_id', $clinicId)->first();
            if (! $chosenService) {
                return $this->error(422, __('الخدمة الطبية المحددة غير موجودة أو لا تتبع هذه العيادة.'));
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
                    return $this->error(422, __('الخدمة الطبية المحددة غير متاحة في الفرع المختار.'));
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
                        return $this->error(422, __('الخدمة الحالية غير متوفرة في الفرع المختار، يرجى اختيار الخدمة المناسبة لهذا الفرع.'));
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
            : date('H:i:s', strtotime($data['start_time'].' +30 minutes'));

        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;
        if ($bookingWindowDays !== null && $bookingWindowDays > 0) {
            $maxAllowedDate = Carbon::today()->addDays((int) $bookingWindowDays)->format('Y-m-d');
            if ($newDate > $maxAllowedDate) {
                return $this->error(422, __('لا يمكن إعادة الجدولة إلى هذا التاريخ. أقصى موعد متاح للحجز مسبقاً هو حتى :max_allowed_date (خلال :booking_window_days يوماً).', ['max_allowed_date' => $maxAllowedDate, 'booking_window_days' => $bookingWindowDays]));
            }
        }

        // 5. Validate Slot Availability for Target Branch & Staff (an online consultation
        // moves within the doctor's online hours).
        $isOnlineConsultation = (string) $appointment->consultation_type === 'video_call';
        if ($isOnlineConsultation) {
            $slotCheck = $this->validateOnlineSlotAvailability((int) $appointment->clinic_id, $clinicStaffId, (string) $newDate, $formattedStart);
            if ($slotCheck['available']) {
                $formattedEnd = $slotCheck['end_time'];
            }
        } else {
            $slotCheck = $this->validateSlotAvailability(
                $targetBranchId,
                $clinicStaffId,
                $newDate,
                $formattedStart,
                $formattedEnd
            );
        }

        if (! $slotCheck['available']) {
            return $this->error(422, $slotCheck['message']);
        }

        // 6. Pricing & Financial Calculations
        // A coupon the patient used at booking stays applied when they move the
        // visit, so a plain date change never asks for the discount back.
        $couponDiscount = (float) ($appointment->coupon_discount ?? 0.0);
        $afterCoupon = fn (float $price): float => max(0.0, round($price - min($price, $couponDiscount), 2));

        $originalPrice = $currentService?->price !== null
            ? $afterCoupon((float) $currentService->price)
            : (float) (($appointment->paid_amount ?? 0.0) + ($appointment->remaining_amount ?? 0.0));

        $newPrice = 0.0;
        if ($appointment->is_followup) {
            $newPrice = $setting ? (float) ($setting->followup_fee ?? 0.0) : 0.0;
        } elseif ($targetService) {
            $newPrice = $afterCoupon((float) ($targetService->price ?? 0.0));
        } else {
            $newPrice = $originalPrice > 0 ? $originalPrice : 100.0;
        }

        // 7. Payment Method (Cash vs Online)
        $requestedPaymentMethod = $data['payment_method'] ?? null;
        if ($requestedPaymentMethod) {
            $newPaymentMethod = $this->isOnlinePaymentMethod($requestedPaymentMethod)
                ? $requestedPaymentMethod
                : 'cash';
        } else {
            $newPaymentMethod = $appointment->payment_method ?? 'cash';
        }

        $paidAmount = (float) ($appointment->paid_amount ?? 0.0);
        $paidAmountBeforeReschedule = $paidAmount;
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

                if ($this->isOnlinePaymentMethod($appointment->payment_method)) {
                    $refundType = 'gateway';
                    $hasPendingRefund = Payment::where('appointment_id', $appointment->id)
                        ->where('status', 'paid')
                        ->whereIn('refund_type', ['partial_pending', 'partial_retry_processing'])
                        ->exists();
                    if ($hasPendingRefund) {
                        return $this->error(
                            409,
                            __('يوجد استرداد فرق سعر سابق معلق لهذا الموعد. يلزم تسويته قبل إعادة الجدولة مرة أخرى.'),
                            'REFUND_PENDING'
                        );
                    }
                    $payment = Payment::where('appointment_id', $appointment->id)
                        ->where('status', 'paid')
                        ->whereNotNull('transaction_id')
                        ->latest()
                        ->first();

                    if ($payment && ! empty($payment->transaction_id)) {
                        $targetGateway = (string) ($payment->gateway_name ?: $this->gatewayNameForPaymentMethod($appointment->payment_method ?? 'paymob'));
                        $refundMessage = __('تم تعديل الموعد وتسجيل استرداد فرق السعر (:refund_due ج.م) قيد التنفيذ على وسيلة الدفع الأصلية.', ['refund_due' => $refundDue]);
                    } else {
                        $refundType = 'cash';
                        $refundMessage = __('لا يوجد سجل معاملة إلكترونية صالحة؛ سيتم رد فرق السعر (:refund_due ج.م) نقداً للمريض من استقبال العيادة.', ['refund_due' => $refundDue]);
                    }
                } else {
                    // Paid in cash
                    $refundType = 'cash';
                    $refundMessage = __('يوجد فرق سعر مسترد للمريض نقداً بقيمة (:refund_due ج.م) يتم تسليمه له من استقبال العيادة.', ['refund_due' => $refundDue]);
                }
            } else {
                // Price exactly matches paid amount
                $remainingAmount = 0.0;
                $paymentStatus = 'paid';
            }
        } else {
            // Unpaid or pending appointment
            $paidAmount = 0.0;
            if ($this->isOnlinePaymentMethod($newPaymentMethod) && (string) $appointment->consultation_type !== 'video_call') {
                $depType = $setting ? ($setting->deposit_type instanceof \Modules\Appointment\Enums\DepositType ? $setting->deposit_type->value : (string) ($setting->deposit_type ?? 'none')) : 'none';
                $depVal = $setting ? (float) ($setting->deposit_amount ?? 0.0) : 0.0;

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
        $oldStatus = (string) $appointment->status;
        $oldSlot = ['branch_id' => $appointment->branch_id, 'clinic_staff_id' => $appointment->clinic_staff_id, 'appointment_date' => (string) $appointment->appointment_date, 'start_time' => $appointment->start_time, 'end_time' => $appointment->end_time];
        $targetGateway = $targetGateway ?? null;
        $payment = $payment ?? null;
        // A patient moving an online consultation at a clinic that approves online bookings:
        // the move waits for the clinic (it takes the new time; declined, it goes back).
        $moveNeedsApproval = ($actingUser instanceof Patient || $actingUser instanceof PatientGlobalProfile)
            && $this->onlineMoveNeedsApproval($appointment);

        // The same lock a new booking takes for that day: a move and a new booking cannot both
        // take the last place of a shift (capacity mode) at the same moment.
        $moveLockScope = $clinicStaffId
            ? ['doctor-day', (int) $appointment->clinic_id, (int) $clinicStaffId, (string) $newDate]
            : ['branch-day', (int) $appointment->clinic_id, (int) $targetBranchId, (string) $newDate];
        $moveLock = Cache::lock('appointment-create:'.(int) $appointment->clinic_id.':'.hash('sha256', implode('|', $moveLockScope)), 60);
        if (! $moveLock->get()) {
            return $this->error(409, __('يوجد طلب حجز مماثل قيد المعالجة. يرجى الانتظار ثم المحاولة مرة أخرى.'));
        }

        try {
        $updated = DB::transaction(function () use (
            $appointment, $targetBranchId, $clinicStaffId, $targetServiceId,
            $newDate, $formattedStart, $formattedEnd, $data,
            $newPaymentMethod, $paidAmount, $depositAmount, $remainingAmount,
            $paymentStatus, $refundDue, $refundType, $payment, $targetGateway, $paidAmountBeforeReschedule,
            $moveNeedsApproval, $oldSlot
        ) {
            $lockedAppointment = Appointment::whereKey($appointment->id)->lockForUpdate()->first();
            if (! $lockedAppointment || in_array($lockedAppointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
                return 'invalid_state';
            }

            $clinicId = $appointment->clinic_id;
            $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
            $isTimeSlotEnabled = ($setting ? (bool) $setting->is_time_slot_enabled : true)
                || (string) $appointment->consultation_type === 'video_call';

            if ($isTimeSlotEnabled) {
                $clashQuery = $this->applyDateFilter(
                    Appointment::where('id', '!=', $appointment->id),
                    'appointment_date',
                    (string) $newDate
                )
                    ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                    ->where('start_time', '<', $formattedEnd)
                    ->where('end_time', '>', $formattedStart);

                if ($clinicStaffId) {
                    $clashQuery->where('clinic_id', $clinicId)->where('clinic_staff_id', $clinicStaffId);
                } else {
                    $clashQuery->where('branch_id', $targetBranchId);
                }

                $clash = $clashQuery->lockForUpdate()->exists();

                if ($clash) {
                    return 'clash';
                }

                if ($clinicStaffId && class_exists(\Modules\VideoCall\Models\VideoCall::class) && $this->hasTableCached('video_calls')) {
                    $videoClash = $this->applyDateFilter(
                        \Modules\VideoCall\Models\VideoCall::where('clinic_id', $clinicId)
                            ->where('clinic_staff_id', $clinicStaffId)
                            // the call of the booking being moved does not block its own new time
                            ->where(fn ($q) => $q->whereNull('appointment_id')->orWhere('appointment_id', '!=', $appointment->id)),
                        'call_date',
                        (string) $newDate
                    )
                        ->activeSlotLocks()
                        ->where('start_time', '<', $formattedEnd)
                        ->where('end_time', '>', $formattedStart)
                        ->lockForUpdate()
                        ->exists();

                    if ($videoClash) {
                        return 'clash';
                    }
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
                    $bookedCount = $this->applyDateFilter(
                        Appointment::where('branch_id', $targetBranchId)
                            ->where('id', '!=', $appointment->id),
                        'appointment_date',
                        (string) $newDate
                    )
                        ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                        ->when($clinicStaffId, fn ($q, $id) => $q->where('clinic_staff_id', $id))
                        ->where('start_time', '<', $shift['end_time'])
                        ->where('end_time', '>', $shift['start_time'])
                        ->inClinic()
                        ->lockForUpdate()
                        ->count();

                    if ($bookedCount >= (int) $shift['capacity']) {
                        return 'full';
                    }
                }
            }

            $notes = $appointment->notes;
            if (! empty($data['notes'])) {
                $notes = $notes ? ($notes.' | '.$data['notes']) : $data['notes'];
            }
            if ($refundDue > 0 && $refundType === 'cash') {
                $cashNote = "مستحق استرداد نقدي للمريض: {$refundDue} ج.م بسبب تعديل الخدمة/الفرع.";
                $notes = $notes ? ($notes.' | '.$cashNote) : $cashNote;
            }

            $appointment->update([
                'branch_id' => $targetBranchId,
                'clinic_staff_id' => $clinicStaffId,
                'service_id' => $targetServiceId,
                'appointment_date' => $newDate,
                'start_time' => $formattedStart,
                'end_time' => $formattedEnd,
                'status' => 'rescheduled',
                'payment_method' => $newPaymentMethod,
                'paid_amount' => $paidAmount,
                'deposit_amount' => $depositAmount,
                'remaining_amount' => $remainingAmount,
                'payment_status' => $paymentStatus,
                'notes' => $notes,
            ]);

            if ($moveNeedsApproval && ($appointment->wasChanged('appointment_date') || $appointment->wasChanged('start_time'))) {
                $appointment->update([
                    'status' => 'pending',
                    'reschedule_requested_at' => now(),
                    'previous_appointment_date' => substr((string) $oldSlot['appointment_date'], 0, 10),
                    'previous_start_time' => $oldSlot['start_time'],
                    'previous_end_time' => $oldSlot['end_time'],
                ]);
            }

            // A moved booking gets its reminders again for the new day.
            if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'attendance_reminder_24h_sent_at')
                && ($appointment->wasChanged('appointment_date') || $appointment->wasChanged('start_time'))) {
                Appointment::whereKey($appointment->id)->update([
                    'attendance_reminder_24h_sent_at' => null,
                    'attendance_reminder_2h_sent_at' => null,
                ]);
            }

            // The online call moves with its booking.
            if (class_exists(\Modules\VideoCall\Models\VideoCall::class) && $this->hasTableCached('video_calls')) {
                \Modules\VideoCall\Models\VideoCall::where('appointment_id', $appointment->id)->update([
                    'clinic_staff_id' => $clinicStaffId,
                    'call_date' => $newDate,
                    'start_time' => $formattedStart,
                    'end_time' => $formattedEnd,
                ]);
                // Waiting for the clinic to approve the move: no one can join until then.
                if ($appointment->reschedule_requested_at && $appointment->status === 'pending') {
                    \Modules\VideoCall\Models\VideoCall::where('appointment_id', $appointment->id)
                        ->activeSlotLocks()
                        ->update(['call_status' => 'pending_approval']);
                }
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('slot_reservations') && $clinicStaffId !== null) {
                DB::table('slot_reservations')->where('appointment_id', $appointment->id)->delete();
                $inserted = DB::table('slot_reservations')->insertOrIgnore([
                    'clinic_id' => $clinicId, 'branch_id' => $targetBranchId, 'clinic_staff_id' => $clinicStaffId,
                    'appointment_date' => $newDate, 'start_time' => $formattedStart, 'appointment_id' => $appointment->id,
                    'state' => 'booked', 'created_at' => now(), 'updated_at' => now(),
                ]);
                if ((int) $inserted !== 1) {
                    // Roll the whole move back: the appointment and call were already updated above.
                    throw new \Modules\Appointment\Exceptions\SlotReservationConflictException();
                }
            }

            if ($refundDue > 0 && $refundType === 'gateway' && $payment && ! empty($payment->transaction_id)) {
                DB::afterCommit(function () use ($clinicId, $appointment, $payment, $refundDue, $targetGateway, $paidAmountBeforeReschedule, $actingUser) {
                    $clinic = Clinic::find($clinicId);
                    try {
                        if (! $clinic) {
                            throw new \RuntimeException('Clinic configuration was not found.');
                        }

                        $result = app(\Modules\Payment\Services\PaymobRefundService::class)->executeRefund(
                            paymentId: (int) $payment->id,
                            clinicId: $clinicId,
                            amount: (float) $refundDue,
                            reason: 'استرداد فرق السعر لتعديل الخدمة أو الفرع',
                            contextType: 'reschedule_price_diff',
                            initiatedBy: $actingUser instanceof \Illuminate\Database\Eloquent\Model ? $actingUser : null,
                            requireAppointment: true,
                            allowDoctorFallback: true
                        );

                        if ($result['success'] ?? false) {
                            return;
                        }

                        if ($result['outcome_unknown'] ?? false) {
                            \Illuminate\Support\Facades\Log::warning('Gateway price diff refund outcome unknown; payment kept in refund_verifying.', [
                                'appointment_id' => $appointment->id,
                                'payment_id' => $payment->id,
                            ]);

                            return;
                        }

                        throw new \RuntimeException($result['message'] ?? 'Gateway rejected the refund.');
                    } catch (\Throwable $e) {
                        $freshPayment = Payment::withoutGlobalScopes()->whereKey($payment->id)->first();
                        if ($freshPayment && $freshPayment->status !== \Modules\Payment\Services\PaymentStateMachine::STATUS_REFUND_VERIFYING) {
                            $response = is_array($freshPayment->gateway_response) ? $freshPayment->gateway_response : [];
                            $response['pending_price_difference_refund'] = [
                                'amount' => $refundDue,
                                'gateway' => $targetGateway,
                                'transaction_id' => $freshPayment->transaction_id,
                                'appointment_id' => $appointment->id,
                                'error' => $e->getMessage(),
                                'recorded_at' => now()->toIso8601String(),
                            ];
                            $freshPayment->update([
                                'gateway_response' => $response,
                                'refund_reason' => 'استرداد فرق السعر معلق: '.$e->getMessage(),
                                'refund_type' => 'partial_pending',
                            ]);
                            $appointment->update([
                                'paid_amount' => $paidAmountBeforeReschedule,
                                'payment_status' => 'paid',
                                'remaining_amount' => 0,
                            ]);
                        }
                        \Illuminate\Support\Facades\Log::error('Gateway price diff refund error on reschedule.', [
                            'exception' => get_class($e),
                            'appointment_id' => $appointment->id,
                            'payment_id' => $payment->id,
                        ]);
                    }
                });
            }

            return true;
        });
        } catch (\Modules\Appointment\Exceptions\SlotReservationConflictException) {
            $updated = 'reservation_conflict';
        } finally {
            $moveLock->release();
        }

        if ($updated === 'invalid_state') {
            return $this->error(400, __('لا يمكن إعادة جدولة موعد بهذه الحالة.'));
        }

        if ($updated === 'clash') {
            return $this->error(422, __('يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.'));
        }

        if ($updated === 'full') {
            return $this->error(422, __('اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إعادة الجدولة إليه.'));
        }

        if ($updated === 'reservation_conflict') {
            return $this->error(409, __('الفترة المختارة لم تعد متاحة.'), 'SLOT_UNAVAILABLE');
        }

        if (! $updated) {
            return $this->error(422, __('تعذر إعادة جدولة الموعد.'));
        }

        $this->recordTransition($appointment, $oldStatus, 'rescheduled', $actingUser, 'appointment.rescheduled', $oldSlot, ['branch_id' => $targetBranchId, 'clinic_staff_id' => $clinicStaffId, 'appointment_date' => $newDate, 'start_time' => $formattedStart, 'end_time' => $formattedEnd]);

        // Send Push Notification strictly via afterCommit
        DB::afterCommit(function () use ($appointment, $actingUser) {
            try {
                $this->pushNotification->notifyAppointmentRescheduled($appointment->fresh(['branch.clinic', 'doctor', 'patient', 'service']), $actingUser);
            } catch (\Throwable) {
            }
        });

        $successMessage = __('تم تعديل موعد الكشف بنجاح دون أي تعارض.');
        if ($moveNeedsApproval && $appointment->fresh()->reschedule_requested_at) {
            $successMessage = __('تم إرسال طلب تغيير الميعاد للعيادة. الميعاد الجديد محجوز لك، وهيتأكد بعد موافقة العيادة. لو العيادة رفضت هيرجع لميعادك القديم.');
        }
        if ($refundDue > 0 && ! empty($refundMessage)) {
            $successMessage = __('تم تعديل موعد الكشف بنجاح. ').$refundMessage;
        } elseif ($remainingAmount > 0 && $isPaidOrPartial) {
            // The difference is paid the same way as the original booking.
            $successMessage = __(
                $this->isOnlinePaymentMethod($newPaymentMethod)
                    ? 'mobile.backend.reschedule.difference_due_online'
                    : 'mobile.backend.reschedule.difference_due_cash',
                ['amount' => __('mobile.backend.common.egp_amount', ['amount' => number_format($remainingAmount, 0)])]
            );
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => $successMessage,
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient', 'service'])),
            'financial_summary' => [
                'original_price' => round($originalPrice, 2),
                'new_price' => round($newPrice, 2),
                'price_difference' => round($newPrice - $originalPrice, 2),
                'paid_amount' => round($paidAmount, 2),
                'remaining_amount' => round($remainingAmount, 2),
                'payment_status' => $paymentStatus,
                'payment_method' => $newPaymentMethod,
                'refund_due' => round($refundDue, 2),
                'refund_type' => $refundType,
                'refund_message' => $refundMessage,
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
                ->with(['clinic.appointmentSetting', 'branch.clinic.specialty', 'doctor', 'patient', 'service', 'videoCall']);
        } else {
            return $this->error(403, __('غير مصرح بهذا الإجراء.'));
        }

        if (! empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (! empty($filters['clinic_staff_id'])) {
            $query->where('clinic_staff_id', $filters['clinic_staff_id']);
        }

        if (! empty($filters['date'])) {
            $query->where('appointment_date', \App\Support\DayValue::of($filters['date']));
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        // Search by patient name or booking code
        if (! empty($filters['search']) && $actingUser instanceof ClinicStaff) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('patient', fn ($p) => $p->where('phone', 'like', "%{$search}%"));
            });
        }

        $appointments = $query
            ->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->paginate($perPage);

        return [
            'success' => true,
            'status_code' => 200,
            'data' => collect($appointments->items())->map(fn ($a) => $this->formatAppointmentItem($a))->all(),
            'pagination' => [
                'total' => $appointments->total(),
                'per_page' => $appointments->perPage(),
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
            ],
        ];
    }

    /** Past and cancelled bookings per page on the patient's screen ("عرض المزيد" brings more). */
    public const PATIENT_HISTORY_PAGE = 15;

    /**
     * Get categorized appointments for a patient: Upcoming, Past, Cancelled.
     *
     * @param  int|null  $historyLimit  past/cancelled rows to return (null: all of them);
     *                                  upcoming bookings are always returned in full.
     */
    public function getPatientAppointments(Patient $patient, ?int $clinicId = null, ?int $historyLimit = null): array
    {
        // Own bookings, family members' bookings, and bookings this account made for a member who is now independent.
        $ownIds = \App\Support\Family\FamilyAccess::ownPatientIds($patient);

        $upcoming = $this->patientAppointmentsQuery($patient, $clinicId, 'upcoming')->get();
        $past = $this->patientAppointmentsQuery($patient, $clinicId, 'past')->when($historyLimit, fn ($q) => $q->limit($historyLimit))->get();
        $cancelled = $this->patientAppointmentsQuery($patient, $clinicId, 'cancelled')->when($historyLimit, fn ($q) => $q->limit($historyLimit))->get();

        $pastCount = $historyLimit && $past->count() >= $historyLimit
            ? $this->patientAppointmentsQuery($patient, $clinicId, 'past', false)->count()
            : $past->count();
        $cancelledCount = $historyLimit && $cancelled->count() >= $historyLimit
            ? $this->patientAppointmentsQuery($patient, $clinicId, 'cancelled', false)->count()
            : $cancelled->count();

        return [
            'counts' => [
                'upcoming' => $upcoming->count(),
                'past' => $pastCount,
                'cancelled' => $cancelledCount,
            ],
            'upcoming' => $upcoming->map(fn ($a) => $this->patientAppointmentRow($a, $ownIds))->all(),
            'past' => $past->map(fn ($a) => $this->patientAppointmentRow($a, $ownIds))->all(),
            'cancelled' => $cancelled->map(fn ($a) => $this->patientAppointmentRow($a, $ownIds))->all(),
            'has_more' => [
                'past' => $historyLimit !== null && $pastCount > $past->count(),
                'cancelled' => $historyLimit !== null && $cancelledCount > $cancelled->count(),
            ],
        ];
    }

    /**
     * One more page of the patient's past or cancelled bookings.
     *
     * @return array{items: array<int, array>, has_more: bool}
     */
    public function getPatientAppointmentHistoryPage(Patient $patient, ?int $clinicId, string $group, int $page, int $perPage = self::PATIENT_HISTORY_PAGE): array
    {
        if (! in_array($group, ['past', 'cancelled'], true)) {
            return ['items' => [], 'has_more' => false];
        }
        $ownIds = \App\Support\Family\FamilyAccess::ownPatientIds($patient);
        $rows = $this->patientAppointmentsQuery($patient, $clinicId, $group)
            ->offset((max(1, $page) - 1) * $perPage)
            ->limit($perPage + 1) // one extra tells whether another page follows
            ->get();

        return [
            'items' => $rows->take($perPage)->map(fn ($a) => $this->patientAppointmentRow($a, $ownIds))->values()->all(),
            'has_more' => $rows->count() > $perPage,
        ];
    }

    /**
     * The patient's bookings in one group, in the screen's order. A booking is over once
     * its day has passed, or it is today and its end (or start) time has passed.
     * upcoming: still ahead and pending/confirmed/rescheduled, soonest first;
     * past: over or completed/no-show (never cancelled/rejected), newest day first;
     * cancelled: cancelled or rejected, most recently changed first.
     */
    private function patientAppointmentsQuery(Patient $patient, ?int $clinicId, string $group, bool $withRelations = true)
    {
        $patientIds = \App\Support\Family\FamilyAccess::bookingPatientIds($patient);
        $ownIds = \App\Support\Family\FamilyAccess::ownPatientIds($patient);
        $today = Carbon::today()->format('Y-m-d');
        $nowTime = Carbon::now()->format('H:i:s');
        $endSql = 'COALESCE(end_time, start_time)';

        $notOver = fn ($q) => $q->where(fn ($w) => $w->where('appointment_date', '>', \App\Support\DayValue::of($today))
            ->orWhere(fn ($t) => $t->where('appointment_date', \App\Support\DayValue::of($today))
                ->where(fn ($e) => $e->whereRaw("{$endSql} IS NULL")->orWhereRaw("{$endSql} >= ?", [$nowTime]))));
        $over = fn ($q) => $q->where(fn ($w) => $w->where('appointment_date', '<', \App\Support\DayValue::of($today))
            ->orWhere(fn ($t) => $t->where('appointment_date', \App\Support\DayValue::of($today))
                ->whereRaw("{$endSql} IS NOT NULL")->whereRaw("{$endSql} < ?", [$nowTime])));

        $query = Appointment::query()
            ->when($withRelations, fn ($q) => $q->with(['patient', 'branch', 'doctor', 'service', 'clinic.appointmentSetting', 'videoCall']))
            ->where(fn ($q) => $q->whereIn('patient_id', $patientIds)->orWhereIn('booked_by_patient_id', $ownIds))
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId));

        return match ($group) {
            'upcoming' => $query->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->where($notOver)
                ->orderBy('appointment_date')->orderBy('start_time')->orderBy('id'),
            'past' => $query->where(fn ($q) => $q->whereNotIn('status', ['cancelled', 'rejected'])->orWhereNull('status'))
                ->where(fn ($q) => $q->where($over)->orWhereIn('status', ['completed', 'no_show']))
                ->orderByDesc('appointment_date')->orderBy('id'),
            default => $query->whereIn('status', ['cancelled', 'rejected'])
                ->orderByDesc('updated_at')->orderBy('id'),
        };
    }

    /** A row of the patient's list; a family member's booking says whose it is. */
    private function patientAppointmentRow(Appointment $appointment, array $ownIds): array
    {
        return $this->formatAppointmentItem($appointment) + [
            'for_member' => in_array((int) $appointment->patient_id, $ownIds, true) ? null : $appointment->patient?->name,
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
                'doctor' => fn ($q) => $q->with(['certificates', 'awards']),
                'service' => fn ($q) => $q->with('category'),
                'payments' => fn ($q) => $q->latest(),
                'videoCall',
                'review',
            ])
            ->find($id);

        if (! $appointment) {
            return $this->error(404, __('الموعد المحدد غير موجود.'));
        }

        if ($actingUser && ! $this->canViewAppointment($appointment, $actingUser)) {
            return $this->error(403, __('غير مصرح لك بالاطلاع على تفاصيل هذا الموعد.'));
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم جلب تفاصيل الموعد والكشف بنجاح.'),
            'data' => $this->formatComprehensiveAppointmentDetails($appointment, $actingUser),
        ];
    }

    /**
     * Check if actingUser is allowed to view appointment details.
     */
    public function canViewAppointment(Appointment $appointment, $actingUser): bool
    {
        if (! $actingUser) {
            return true;
        }

        if ($actingUser instanceof ClinicStaff) {
            return (int) $appointment->clinic_id === (int) $actingUser->clinic_id;
        }

        if ($actingUser instanceof Patient) {
            return \App\Support\Family\FamilyAccess::canActOnAppointment($actingUser, $appointment);
        }

        if ($actingUser instanceof PatientGlobalProfile) {
            $linked = Patient::withoutGlobalScopes()
                ->where('global_profile_id', $actingUser->id)
                ->pluck('id')
                ->map(fn ($pid) => (int) $pid)
                ->toArray();

            return in_array((int) $appointment->patient_id, $linked, true);
        }

        if ($actingUser instanceof \App\Models\User) {
            return true;
        }

        return false;
    }

    public function canViewStaffPaymentStatus(Appointment $appointment, ClinicStaff $staff): bool
    {
        if (! $staff->is_active || (int) $appointment->clinic_id !== (int) $staff->clinic_id) {
            return false;
        }

        if ($staff->isDoctor()) {
            return (int) $appointment->clinic_staff_id === (int) $staff->id;
        }

        return ($staff->hasPermission('view_payments') || $staff->hasPermission('manage_billing'))
            && $staff->branches()->where('branches.clinic_id', $staff->clinic_id)
                ->whereKey($appointment->branch_id)->exists();
    }

    /**
     * Format comprehensive appointment and examination details with all possible attributes.
     */
    public function formatComprehensiveAppointmentDetails(Appointment $appointment, $actingUser = null): array
    {
        $statusMap = [
            'pending' => ['label' => __('قيد الانتظار والتأكيد'), 'icon' => 'hourglass_top', 'badge' => 'bg-amber-500/10 text-amber-600 border-amber-500/20', 'color' => '#d97706'],
            'confirmed' => ['label' => __('مؤكد ومعتمد'), 'icon' => 'check_circle', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20', 'color' => '#059669'],
            'rescheduled' => ['label' => __('تم تعديل الموعد'), 'icon' => 'update', 'badge' => 'bg-sky-500/10 text-sky-600 border-sky-500/20', 'color' => '#0284c7'],
            'completed' => ['label' => __('مكتمل ومنتهي'), 'icon' => 'task_alt', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20', 'color' => '#10b981'],
            'cancelled' => ['label' => __('ملغي'), 'icon' => 'cancel', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20', 'color' => '#e11d48'],
            'rejected' => ['label' => __('مرفوض'), 'icon' => 'block', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20', 'color' => '#e11d48'],
            'no_show' => ['label' => __('لم يحضر (غياب)'), 'icon' => 'person_off', 'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20', 'color' => '#6b7280'],
        ];

        $statusMeta = $statusMap[$appointment->status] ?? [
            'label' => $appointment->status,
            'icon' => 'info',
            'badge' => 'bg-slate-500/10 text-slate-600 border-slate-500/20',
            'color' => '#64748b',
        ];

        $paymentStatusMap = [
            'unpaid' => __('غير مدفوع'),
            'pending' => __('قيد انتظار السداد'),
            'paid' => __('تم الدفع بالكامل'),
            'partial_paid' => __('مدفوع جزئياً'),
            'refunded' => __('مسترد بالكامل'),
            'partially_refunded' => __('مسترد جزئياً'),
        ];

        $paymentMethodMap = [
            'cash' => __('الدفع نقداً في مقر العيادة'),
            'online_paymob' => __('دفع إلكتروني (بطاقة بنكية / محفظة)'),
            'card' => __('بطاقة ائتمانية / بنكية'),
            'paymob_card' => __('بطاقة عبر Paymob'),
            'paymob_wallet' => __('محفظة إلكترونية عبر Paymob'),
            'paymob_cash' => __('دفع نقدي عبر Paymob'),
            'vodafone_cash' => __('محفظة إلكترونية'),
            self::PAYMENT_METHOD_NOT_CHOSEN => __('لم يتم اختيار طريقة الدفع بعد'),
            'free_followup' => __('استشارة متابعة مجانية'),
            'free_service' => __('خدمة مجانية'),
        ];

        // Dates & Times
        $dateObj = $appointment->appointment_date ? Carbon::parse($appointment->appointment_date) : null;
        $dateYmd = $dateObj ? $dateObj->format('Y-m-d') : null;
        $formattedArabicDate = $dateObj ? $dateObj->locale('ar')->translatedFormat('l d F Y') : null;
        $dayNameAr = $dateObj ? $dateObj->locale('ar')->translatedFormat('l') : null;
        $dayNameEn = $dateObj ? $dateObj->format('l') : null;

        $startTimeRaw = $appointment->start_time;
        $endTimeRaw = $appointment->end_time;
        $startTimeFormatted = $startTimeRaw ? str_replace(['AM', 'PM'], [__('ص'), __('م')], date('h:i A', strtotime($startTimeRaw))) : null;
        $endTimeFormatted = $endTimeRaw ? str_replace(['AM', 'PM'], [__('ص'), __('م')], date('h:i A', strtotime($endTimeRaw))) : null;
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
        $qrCodeUrl = \App\Support\BookingQr::svgDataUri($appointment);

        // Service & Consultation details (تفاصيل الكشف والخدمة)
        $service = $appointment->service;
        $category = $service?->category;
        $servicePrice = $service ? (float) $service->price : (float) ($appointment->paid_amount ?? 0.0);

        $instructionsList = [
            __('الحضور قبل الموعد المحدد بـ 15 دقيقة لإنهاء إجراءات الدخول وقياس العلامات الحيوية.'),
            __('إحضار كافة الفحوصات والتحاليل والتقارير الطبية السابقة ذات الصلة أو قائمة الأدوية الحالية.'),
            __('إبراز رمز QR المرفق أو كود الحجز لموظف الاستقبال عند الحضور لمقر العيادة.'),
            __('في حال الرغبة في إعادة جدولة الموعد أو إلغائه، يرجى القيام بذلك قبل الموعد بساعتين على الأقل.'),
        ];
        if ($service && ! empty($service->localized('instructions'))) {
            array_unshift($instructionsList, $service->localized('instructions'));
        }

        // Doctor details (الطبيب المعالج)
        $doctor = $appointment->doctor;
        $doctorSpecialty = $doctor?->localized('specialty')
            ?? $appointment->branch?->clinic?->specialty?->localized('name')
            ?? __('استشاري التخصص');

        $certificates = $doctor?->certificates ? $doctor->certificates->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->localized('name'),
            'institution' => $c->localized('institution'),
            'year' => $c->year,
        ])->values()->all() : [];

        $awards = $doctor?->awards ? $doctor->awards->map(fn ($a) => [
            'id' => $a->id,
            'title' => $a->localized('title'),
            'organization' => $a->localized('organization'),
            'year' => $a->year,
        ])->values()->all() : [];

        // Patient details (المريض)
        $patient = $appointment->patient;
        $genderLabel = match ($patient?->gender) {
            'male' => __('ذكر'),
            'female' => __('أنثى'),
            default => null,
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

        $paymentsList = $appointment->payments ? $appointment->payments->map(fn ($p) => [
            'id' => $p->id,
            'amount' => (float) $p->amount,
            'formatted_amount' => number_format((float) $p->amount, 2).__(' ج.م'),
            'currency' => $p->currency ?? 'EGP',
            'status' => $p->status,
            'payment_method' => $p->payment_method,
            'gateway_name' => $p->gateway_name,
            'transaction_id' => $p->transaction_id,
            'paid_at' => $p->paid_at?->toIso8601String(),
            'refunded_amount' => (float) ($p->refunded_amount ?? 0.0),
            'has_checkout_session' => (bool) ($p->checkout_url && $p->payment_token),
        ])->values()->all() : [];

        // Video Call details
        $videoCall = $appointment->videoCall;
        $hasVideoCall = (bool) $videoCall;

        // Review details
        $review = $appointment->review;

        // Available UI Actions
        $isStaff = $actingUser instanceof ClinicStaff;
        $canCancel = in_array($appointment->status, ['pending', 'confirmed', 'rescheduled'], true) && ! $isPast
            && ($isStaff || $this->patientMayChangeOnlineConsultation($appointment));
        $canReschedule = in_array($appointment->status, ['pending', 'confirmed'], true) && ! $isPast
            && ($isStaff || $this->patientMayChangeOnlineConsultation($appointment));
        $canPay = ($appointment->status === 'confirmed') && ($appointment->payment_status !== 'paid') && $this->isOnlinePaymentMethod($appointment->payment_method) && ! $isDeadlineExpired;
        $canReview = ($appointment->status === 'completed') && (! $review);
        $canConfirm = $isStaff && ($appointment->status === 'pending');
        $canReject = $isStaff && in_array($appointment->status, ['pending', 'confirmed'], true);
        $canComplete = $isStaff && in_array($appointment->status, ['confirmed', 'rescheduled'], true);
        $canNoShow = $isStaff && in_array($appointment->status, ['confirmed', 'rescheduled'], true);

        return [
            // 1. Basic & Identification Info
            'id' => $appointment->id,
            'booking_code' => $bookingCode,
            'barcode' => $bookingCode,
            'qr_code_url' => $qrCodeUrl,
            'clinic_id' => $appointment->clinic_id,
            'branch_id' => $appointment->branch_id,
            'patient_id' => $appointment->patient_id,
            'clinic_staff_id' => $appointment->clinic_staff_id,
            'doctor_id' => $appointment->clinic_staff_id,
            'service_id' => $appointment->service_id,

            // 2. Status & Lifecycle
            'status' => $appointment->status,
            'status_key' => $appointment->status,
            'status_label' => $statusMeta['label'],
            'status_badge' => $statusMeta['badge'],
            'badge_class' => $statusMeta['badge'],
            'badge_icon' => $statusMeta['icon'],
            'status_color' => $statusMeta['color'],
            'is_followup' => (bool) $appointment->is_followup,
            'is_past' => $isPast,
            'is_today' => $isToday,
            'notes' => $appointment->notes,
            'patient_notes' => $appointment->notes,
            'rejection_reason' => $appointment->rejection_reason,

            // 3. Timing & Schedule Details (المعاد والوقت)
            'appointment_date' => $dateYmd,
            'date' => $dateYmd,
            'date_formatted' => $formattedArabicDate,
            'day_name_ar' => $dayNameAr,
            'day_name_en' => $dayNameEn,
            'start_time' => $startTimeRaw,
            'end_time' => $endTimeRaw,
            'time_display' => $startTimeFormatted,
            'start_time_formatted' => $startTimeFormatted,
            'end_time_formatted' => $endTimeFormatted,
            'time_range' => $timeRange,
            'duration_minutes' => $durationMinutes,
            'remaining_time_human' => $remainingTimeHuman,

            // 4. Consultation & Service Details (تفاصيل الكشف والخدمة)
            'service' => [
                'id' => $service?->id ?? $appointment->service_id,
                'title' => $service?->localized('title') ?? __('كشف واستشارة طبية'),
                'name' => $service?->localized('title') ?? __('كشف واستشارة طبية'),
                'category_id' => $service?->category_id,
                'category_name' => $category?->localized('name') ?? $doctorSpecialty,
                'description' => $service?->localized('description'),
                'price' => $servicePrice,
                'formatted_price' => number_format($servicePrice, 2).__(' ج.م'),
                'estimated_duration' => $service?->localized('estimated_duration') ?? __(':duration_minutes دقيقة', ['duration_minutes' => $durationMinutes]),
                'instructions' => $service?->localized('instructions'),
                'is_active' => $service?->is_active ?? true,
            ],
            'service_name' => $service?->localized('title') ?? __('كشف واستشارة طبية'),
            'service_price' => $servicePrice,
            'formatted_service_price' => number_format($servicePrice, 2).__(' ج.م'),

            // 5. Doctor Details (الطبيب المعالج)
            'doctor' => [
                'id' => $doctor?->id ?? $appointment->clinic_staff_id,
                'name' => $doctor?->localized('name') ?? __('د. الطبيب المعالج'),
                'title' => $doctor?->localized('title') ?? __('طبيب استشاري'),
                'specialty' => $doctorSpecialty,
                'experience_years' => $doctor?->experience_years,
                'bio' => $doctor?->localized('bio'),
                'avatar_url' => $doctor?->avatar_url ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',
                'phone' => $doctor?->phone,
                'featured_certificate' => $doctor?->localized('featured_certificate'),
                'certificates' => $certificates,
                'awards' => $awards,
            ],
            'doctor_name' => $doctor?->localized('name') ?? __('د. الطبيب المعالج'),
            'doctor_title' => $doctor?->localized('title') ?? __('طبيب استشاري'),
            'doctor_specialty' => $doctorSpecialty,
            'doctor_avatar' => $doctor?->avatar_url ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',

            // 6. Patient Details (المريض)
            'patient' => [
                'id' => $patient?->id ?? $appointment->patient_id,
                'name' => $patient?->name ?? __('مريض العيادة'),
                'phone' => $patient?->phone,
                'email' => $patient?->email,
                'gender' => $patient?->gender,
                'gender_label' => $genderLabel,
                'age' => $patient?->age,
                'birth_date' => $patient?->birth_date?->format('Y-m-d'),
                'notes' => $patient?->notes,
            ],
            'patient_name' => $patient?->name ?? __('مريض العيادة'),
            'patient_phone' => $patient?->phone,

            // 7. Branch & Clinic / Location (الفرع والعيادة ومقر الكشف)
            'branch' => [
                'id' => $branch?->id ?? $appointment->branch_id,
                'name' => $branch?->localized('name') ?? __('فرع العيادة الرئيسي'),
                'address' => $branch?->localized('address') ?? __('مقر العيادة'),
                'phone' => $branch?->phone,
                'google_maps_url' => $branch?->google_maps_url ?? 'https://maps.google.com/?q='.urlencode(($branch?->localized('name') ?? '').' '.($branch?->localized('address') ?? '')),
                'latitude' => $branch?->latitude !== null ? (float) $branch->latitude : null,
                'longitude' => $branch?->longitude !== null ? (float) $branch->longitude : null,
            ],
            'branch_name' => $branch?->localized('name') ?? __('فرع العيادة الرئيسي'),
            'branch_address' => $branch?->localized('address') ?? __('مقر العيادة'),
            'branch_phone' => $branch?->phone,
            'map_url' => $branch?->google_maps_url ?? 'https://maps.google.com/?q='.urlencode(($branch?->localized('name') ?? '').' '.($branch?->localized('address') ?? '')),

            'clinic' => [
                'id' => $clinic?->id ?? $appointment->clinic_id,
                'name' => $clinic?->localized('name') ?? __('العيادة التخصصية'),
                'doctor_name' => $clinic?->localized('doctor_name'),
                'phone' => $clinic?->doctor_phone,
                'email' => $clinic?->doctor_email,
                'logo_url' => $clinic?->logo ? asset('storage/'.$clinic->logo) : null,
                'specialty' => $clinic?->specialty?->localized('name'),
                'primary_color' => $clinic?->primary_color ?? '#1e3a8a',
            ],
            'clinic_name' => $clinic?->localized('name') ?? __('العيادة التخصصية'),

            // 8. Payment & Financial Details (المدفوعات والمحاسبة والرسوم)
            'payment' => [
                'method' => $appointment->payment_method,
                'method_label' => $paymentMethodMap[$appointment->payment_method] ?? $appointment->payment_method,
                'status' => $appointment->payment_status,
                'status_label' => $paymentStatusMap[$appointment->payment_status] ?? $appointment->payment_status,
                'is_paid' => $isPaid,
                'total_price' => $servicePrice,
                'formatted_total_price' => number_format($servicePrice, 2).__(' ج.م'),
                'paid_amount' => $paidAmount,
                'formatted_paid_amount' => number_format($paidAmount, 2).__(' ج.م'),
                'deposit_amount' => $depositAmount,
                'remaining_amount' => $remainingAmount,
                'formatted_remaining_amount' => number_format($remainingAmount, 2).__(' ج.م'),
                'currency' => 'EGP',
                'currency_symbol' => __('ج.م'),
                'payment_deadline_at' => $appointment->payment_deadline_at?->toIso8601String(),
                'is_deadline_expired' => $isDeadlineExpired,
                'transactions' => $paymentsList,
            ],
            'payment_method' => $appointment->payment_method,
            'payment_method_label' => $paymentMethodMap[$appointment->payment_method] ?? $appointment->payment_method,
            'payment_status' => $appointment->payment_status,
            'payment_status_label' => $paymentStatusMap[$appointment->payment_status] ?? $appointment->payment_status,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'deposit_amount' => $depositAmount,

            // 9. Video Call Consultation (كشف أونلاين عبر مكالمة فيديو)
            'video_call' => $hasVideoCall ? [
                'is_video_call' => true,
                'id' => $videoCall->id,
                'room_id' => $videoCall->room_id,
                'status' => $videoCall->status,
                'call_status' => $videoCall->call_status,
                'starts_at' => $videoCall->starts_at?->toIso8601String(),
                // The patient's "enter the room" button shows from an hour before the consultation.
                'room_opens_at' => $this->videoRoomOpensAt($appointment)?->toIso8601String(),
                'ended_at' => $videoCall->ended_at?->toIso8601String(),
                'duration_minutes' => ($videoCall->started_at && $videoCall->ended_at)
                    ? (int) round($videoCall->ended_at->diffInMinutes($videoCall->started_at))
                    : null,
                'call_url' => $videoCall->room_id ? url('/mobile/telehealth/video-call/room/'.rawurlencode((string) $videoCall->room_id)) : null,
            ] : [
                'is_video_call' => false,
            ],

            // 10. Patient Review (تقييم الزيارة بعد اكتمالها)
            'review' => $review ? [
                'id' => $review->id,
                'rating' => (int) $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
            ] : null,

            // 11. Instructions & Guidelines (تعليمات وإرشادات التحضير للكشف)
            'instructions' => $instructionsList,
            'preparation_instructions' => $clinic?->appointmentSetting?->preparation_instructions ?? \Modules\Appointment\Models\ClinicAppointmentSetting::defaultPreparationInstructions(),

            // 12. Actions & UI Flags (الإجراءات المتاحة للمستخدم)
            'actions' => [
                'can_cancel' => $canCancel,
                'can_reschedule' => $canReschedule,
                'can_pay' => $canPay,
                'can_review' => $canReview,
                'can_confirm' => $canConfirm,
                'can_reject' => $canReject,
                'can_complete' => $canComplete,
                'can_no_show' => $canNoShow,
            ],

            // Timestamps
            'created_at' => $appointment->created_at?->toIso8601String(),
            'updated_at' => $appointment->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Format a single appointment for API output.
     */
    public function formatAppointmentItem(Appointment $appointment): array
    {
        $statusMap = [
            'pending' => ['label' => __('قيد المراجعة والتأكيد'), 'icon' => 'hourglass_top', 'badge' => 'bg-amber-500/10 text-amber-600 border-amber-500/20'],
            'confirmed' => ['label' => __('مؤكد'), 'icon' => 'check_circle', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
            'rescheduled' => ['label' => __('تم تعديل الموعد'), 'icon' => 'update', 'badge' => 'bg-sky-500/10 text-sky-600 border-sky-500/20'],
            'completed' => ['label' => __('مكتمل'), 'icon' => 'task_alt', 'badge' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20'],
            'cancelled' => ['label' => __('ملغي'), 'icon' => 'cancel', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20'],
            'rejected' => ['label' => __('مرفوض'), 'icon' => 'block', 'badge' => 'bg-rose-500/10 text-rose-600 border-rose-500/20'],
            'no_show' => ['label' => __('لم يحضر'), 'icon' => 'person_off', 'badge' => 'bg-gray-500/10 text-gray-600 border-gray-500/20'],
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

        if (! $isTimeSlotEnabled) {
            $queueNumber = $appointment->queue_number ? (int) $appointment->queue_number : null;
            if (! $queueNumber) {
                $queueNumber = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $appointment->clinic_id)
                    ->where('branch_id', $appointment->branch_id)
                    ->when($appointment->clinic_staff_id, fn ($q) => $q->where('clinic_staff_id', $appointment->clinic_staff_id))
                    ->where('appointment_date', \App\Support\DayValue::of($dateStr))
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
            $arrivalPolicyNotice = __('يرجى التواجد بالعيادة قبل موعد دورك بـ 3 حالات على الأقل لضمان عدم تأجيل كشفك.');
        }

        $videoCall = $appointment->videoCall;
        $isOnlineConsultation = ($appointment->consultation_type === 'video_call') || (bool) $videoCall;

        if ($appointment->consultation_type === 'video_call' && ! $videoCall) {
            try {
                $videoCall = app(\Modules\VideoCall\Services\VideoCallBookingService::class)->createForAppointment($appointment);
            } catch (\Throwable) {
            }
        }

        return [
            'id' => $appointment->id,
            'clinic_id' => $appointment->clinic_id,
            'branch_id' => $appointment->branch_id,
            'patient_id' => $appointment->patient_id,
            'clinic_staff_id' => $appointment->clinic_staff_id,
            'consultation_type' => $appointment->consultation_type ?? ($isOnlineConsultation ? 'video_call' : 'in_clinic'),
            'is_video_call' => $isOnlineConsultation,
            'booking_code' => $appointment->booking_code,
            'patient_name' => $appointment->patient?->name,
            'patient_phone' => $appointment->patient?->phone,
            'doctor_name' => $appointment->doctor?->localized('name') ?? __('غير محدد'),
            'doctor_specialty' => $appointment->doctor?->localized('title') ?: ($appointment->doctor?->localized('specialty') ?: ($appointment->branch?->clinic?->specialty?->localized('name') ?? __('غير محدد'))),
            'avatar' => $appointment->doctor?->avatar_url,
            'branch_name' => $isOnlineConsultation ? __('استشارة فيديو عن بُعد (عبر التطبيق)') : ($appointment->branch?->localized('name') ?? __('الفرع الرئيسي')),
            'service' => $appointment->service ? [
                'id' => $appointment->service->id,
                'title' => $appointment->service->localized('title'),
                'price' => $appointment->service->price,
                'is_active' => $appointment->service->is_active,
            ] : null,
            'service_id' => $appointment->service_id,
            'service_name' => $appointment->service?->localized('title'),
            'service_price' => $appointment->service?->price,
            'appointment_date' => $dateStr,
            'date' => $dateStr,
            'start_time' => $appointment->start_time,
            'end_time' => $appointment->end_time,
            'time_display' => $appointment->start_time ? str_replace(['AM', 'PM'], [__('ص'), __('م')], date('h:i A', strtotime($appointment->start_time))) : null,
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
            // What this booking actually costs the patient (after coupons), not the list price.
            'cost' => ((float) ($appointment->paid_amount ?? 0) + (float) ($appointment->remaining_amount ?? 0)) > 0
                ? (float) ($appointment->paid_amount ?? 0) + (float) ($appointment->remaining_amount ?? 0)
                : ($appointment->service?->price !== null ? (float) $appointment->service->price : null),
            'is_followup' => (bool) $appointment->is_followup,
            'payment_deadline_at' => $appointment->payment_deadline_at?->toIso8601String(),
            'notes' => $appointment->notes,
            'preparation_instructions' => $appointment->clinic?->appointmentSetting?->localized('preparation_instructions') ?? \Modules\Appointment\Models\ClinicAppointmentSetting::defaultPreparationInstructions(),
            'rejection_reason' => $appointment->rejection_reason,
            'queue_number' => $queueNumber,
            'queue_status' => $appointment->queue_status ?? 'waiting',
            'checked_in_at' => $appointment->checked_in_at?->toIso8601String(),
            'called_in_at' => $appointment->called_in_at?->toIso8601String(),
            'served_at' => $appointment->served_at?->toIso8601String(),
            'shift_start_time' => $shiftStartTime,
            'shift_start_display' => $shiftStartTime ? str_replace(['AM', 'PM'], [__('ص'), __('م')], date('h:i A', strtotime($shiftStartTime))) : null,
            'arrival_policy_notice' => $arrivalPolicyNotice,
            'video_call' => $videoCall ? [
                'is_video_call' => true,
                'id' => $videoCall->id,
                'room_id' => $videoCall->room_id,
                'status' => $videoCall->status,
                'call_status' => $videoCall->call_status,
                'call_url' => $videoCall->room_id
                    ? url('/mobile/telehealth/video-call/room/'.rawurlencode((string) $videoCall->room_id))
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
            if ($actingUser->staff_type !== 'doctor' && ! $actingUser->hasPermission('manage_appointments')) {
                return [null, null, $this->error(403, __('ليس لديك صلاحية لحجز وإدارة المواعيد.'))];
            }

            $clinicId = (int) $actingUser->clinic_id;
            $patientId = isset($data['patient_id']) ? (int) $data['patient_id'] : null;

            if (! $patientId && ! empty($data['patient_phone'])) {
                $patient = Patient::firstOrCreate(
                    ['clinic_id' => $clinicId, 'phone' => trim((string) $data['patient_phone'])],
                    ['name' => $data['patient_name'] ?? 'مريض بدون اسم', 'phone_verified_at' => now()]
                );
                $patientId = $patient->id;
            }

            if (! $patientId) {
                return [null, null, $this->error(422, __('يرجى تحديد المريض أو إدخال رقم هاتفه لإتمام الحجز.'))];
            }

            return [$clinicId, $patientId, null];
        }

        if ($actingUser instanceof Patient) {
            $clinicId = (int) ($data['clinic_id'] ?? $actingUser->clinic_id);
            $patientId = (int) $actingUser->id;

            // Booking for a family member: on the member's own clinic file.
            if (! empty($data['family_link_id'])) {
                $guardian = $actingUser->globalProfile;
                $link = $guardian ? app(\App\Services\Patient\FamilyMemberService::class)->ownedLink($guardian, (int) $data['family_link_id']) : null;
                if (! $link) {
                    return [null, null, $this->error(403, __('لا يمكنك الحجز لهذا الشخص.'))];
                }
                $memberFile = app(\App\Services\Patient\FamilyMemberService::class)->clinicFileFor($link->member, $clinicId);
                $patientId = (int) $memberFile->id;
            }

            return [$clinicId, $patientId, null];
        }

        if ($actingUser instanceof PatientGlobalProfile) {
            $branch = Branch::whereKey((int) ($data['branch_id'] ?? 0))
                ->where('status', 'active')
                ->first();
            if (! $branch) {
                return [null, null, $this->error(403, __('الفرع المحدد غير موجود أو غير متاح.'))];
            }

            $patient = Patient::where('global_profile_id', $actingUser->id)
                ->where('clinic_id', $branch->clinic_id)
                ->first();
            if (! $patient) {
                return [null, null, $this->error(403, __('يجب الانضمام إلى مساحة العيادة قبل إنشاء الحجز.'))];
            }

            return [(int) $branch->clinic_id, (int) $patient->id, null];
        }

        return [null, null, $this->error(401, __('يجب تسجيل الدخول بحساب مريض أو موظف قبل إنشاء الحجز.'))];
    }

    /**
     * Resolve clinic_staff_id for the booking.
     */
    private function resolveDoctor(array $data, $actingUser, int $clinicId): ?int
    {
        if (! empty($data['clinic_staff_id'])) {
            return (int) $data['clinic_staff_id'];
        }

        if ($actingUser instanceof ClinicStaff && strtolower($actingUser->staff_type) === 'doctor') {
            return (int) $actingUser->id;
        }

        $doctor = ClinicStaff::where('clinic_id', $clinicId)
            ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
            ->where('is_active', true)
            ->first()
            ?? ClinicStaff::where('clinic_id', $clinicId)
                ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
                ->first();

        return $doctor ? (int) $doctor->id : null;
    }

    /**
     * Find an appointment and verify the acting user is staff of the same clinic.
     * Returns Appointment on success, or error array on failure.
     */
    private function findForStaff(int $id, $actingUser): Appointment|array
    {
        if (! $actingUser instanceof ClinicStaff) {
            return $this->error(403, __('هذا الإجراء متاح للطاقم الطبي فقط.'));
        }

        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($id);

        if (! $appointment) {
            return $this->error(404, __('الموعد المحدد غير موجود.'));
        }

        if ((int) $appointment->clinic_id !== (int) $actingUser->clinic_id) {
            return $this->error(403, __('الموعد لا يتبع لعيادتك.'));
        }

        return $appointment;
    }

    /**
     * Check if actingUser (patient or staff) is allowed to act on the appointment.
     */
    public function canActOnAppointment(Appointment $appointment, $actingUser): bool
    {
        if ($actingUser instanceof ClinicStaff) {
            return (int) $appointment->clinic_id === (int) $actingUser->clinic_id;
        }

        if ($actingUser instanceof Patient) {
            return \App\Support\Family\FamilyAccess::canActOnAppointment($actingUser, $appointment);
        }

        if ($actingUser instanceof PatientGlobalProfile) {
            $linked = Patient::withoutGlobalScopes()
                ->where('global_profile_id', $actingUser->id)
                ->pluck('id')
                ->map(fn ($pid) => (int) $pid)
                ->toArray();

            return in_array((int) $appointment->patient_id, $linked, true);
        }

        return false;
    }

    /**
     * Validate that the requested slot is within working hours and not on a holiday.
     */
    /**
     * Online consultations have their own settings (clinic_video_settings); in-person visits
     * use the clinic's appointment settings. Whether the clinic approves a booking first:
     */
    protected function bookingNeedsApproval(int $clinicId, bool $isOnline, ?ClinicAppointmentSetting $setting = null): bool
    {
        if ($isOnline) {
            return DB::table('clinic_video_settings')->where('clinic_id', $clinicId)->value('booking_mode') === 'require_approval';
        }
        $setting ??= ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();

        return $setting ? (bool) $setting->requires_approval : false;
    }

    /** Hours the patient has to pay once the clinic approved (online: the online payment window). */
    protected function paymentTimeoutHours(int $clinicId, bool $isOnline, ?ClinicAppointmentSetting $setting = null): int
    {
        if ($isOnline) {
            $hours = (int) (DB::table('clinic_video_settings')->where('clinic_id', $clinicId)->value('payment_window_hours') ?? 0);
            if ($hours > 0) {
                return $hours;
            }
        }
        $setting ??= ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();

        return (int) ($setting?->payment_timeout_hours ?? 10);
    }

    /**
     * An online consultation time must be one the booking screen offers: a slot of the
     * doctor's online hours (video_calls_schedules) that has not passed. Returns the slot's
     * end time, since online slots may be 15, 30 or 60 minutes.
     *
     * @return array{available: bool, message: string, end_time?: string}
     */
    protected function validateOnlineSlotAvailability(int $clinicId, ?int $clinicStaffId, string $date, string $startTime): array
    {
        if ($date === Carbon::today()->format('Y-m-d') && $startTime < Carbon::now()->format('H:i:s')) {
            return ['available' => false, 'message' => __('لا يمكن حجز موعد في توقيت انقضى بالفعل اليوم.')];
        }

        $dayName = strtolower(date('l', strtotime($date)));
        $query = DB::table('video_calls_schedules')
            ->where('clinic_id', $clinicId)
            ->where('is_active', true);
        if ($clinicStaffId && (clone $query)->where('clinic_staff_id', $clinicStaffId)->exists()) {
            $query->where('clinic_staff_id', $clinicStaffId);
        }
        $shifts = $query->where('day_of_week', $dayName)->get();

        $start = Carbon::parse($date.' '.$startTime);
        foreach ($shifts as $shift) {
            $duration = (int) ($shift->slot_duration ?? 0);
            if ($duration <= 0) {
                $duration = (int) (DB::table('clinic_video_settings')->where('clinic_id', $clinicId)->value('duration_minutes') ?: 30);
            }
            $shiftStart = Carbon::parse($date.' '.$shift->start_time);
            $shiftEnd = Carbon::parse($date.' '.$shift->end_time);
            $end = $start->copy()->addMinutes($duration);
            $onGrid = $start->gte($shiftStart) && ((int) $shiftStart->diffInMinutes($start)) % $duration === 0;
            if ($onGrid && $end->lte($shiftEnd)) {
                return ['available' => true, 'message' => '', 'end_time' => $end->format('H:i:s')];
            }
        }

        return ['available' => false, 'message' => __('الوقت المختار ليس من مواعيد الاستشارات الأونلاين المتاحة.')];
    }

    protected function validateSlotAvailability(
        int $branchId,
        ?int $clinicStaffId,
        string $date,
        string $startTime,
        string $endTime
    ): array {
        // Reject booking past time slots on today's date
        // Compared by the minute: a walk-in at the current minute (the form fills in "now") is not in the past.
        if ($date === Carbon::today()->format('Y-m-d') && substr($startTime, 0, 5) < Carbon::now()->format('H:i')) {
            return ['available' => false, 'message' => __('لا يمكن حجز موعد في توقيت انقضى بالفعل اليوم.')];
        }

        // Check staff-specific exception first, then branch-level exception
        $exception = ScheduleException::where('branch_id', $branchId)
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('date', \App\Support\DayValue::of($date))
            ->first();

        $exception ??= ScheduleException::where('branch_id', $branchId)
            ->whereNull('clinic_staff_id')
            ->where('date', \App\Support\DayValue::of($date))
            ->first();

        if ($exception) {
            if ($exception->is_closed) {
                $reason = $exception->reason ? " ({$exception->reason})" : '';

                return ['available' => false, 'message' => __('الفرع أو الطبيب في إجازة في هذا التاريخ:reason.', ['reason' => $reason])];
            }

            if ($exception->start_time && $exception->end_time) {
                if ($startTime < $exception->start_time || $endTime > $exception->end_time) {
                    return ['available' => false, 'message' => __('الوقت المختار يقع خارج ساعات العمل الاستثنائية (:start_time - :end_time).', ['start_time' => $exception->start_time, 'end_time' => $exception->end_time])];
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
            return ['available' => false, 'message' => __('لا توجد ساعات عمل مجدولة في هذا اليوم (:day_name).', ['day_name' => $dayName])];
        }

        $inShift = $shifts->contains(fn ($s) => $startTime >= $s->start_time && $endTime <= $s->end_time);
        if (! $inShift) {
            return ['available' => false, 'message' => __('الوقت المختار لا يقع ضمن أي فترة عمل نشطة في هذا اليوم.')];
        }

        return ['available' => true, 'message' => ''];
    }

    /**
     * Find shift and its capacity for an appointment date/time.
     */
    public function findShiftForAppointment(int $branchId, ?int $clinicStaffId, string $date, string $startTime, string $endTime): ?array
    {
        // 1. Exception
        $exception = ScheduleException::where('branch_id', $branchId)
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('date', \App\Support\DayValue::of($date))
            ->first();

        $exception ??= ScheduleException::where('branch_id', $branchId)
            ->whereNull('clinic_staff_id')
            ->where('date', \App\Support\DayValue::of($date))
            ->first();

        if ($exception && ! $exception->is_closed) {
            return [
                'start_time' => $exception->start_time ?? $startTime,
                'end_time' => $exception->end_time ?? $endTime,
                'capacity' => $exception->capacity !== null ? (int) $exception->capacity : null,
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
        $matched = $shifts->first(fn ($s) => $startTime >= $s->start_time && $endTime <= $s->end_time);

        // Or any overlap with shift
        $matched ??= $shifts->first(fn ($s) => $startTime < $s->end_time && $endTime > $s->start_time);

        if ($matched) {
            return [
                'start_time' => $matched->start_time,
                'end_time' => $matched->end_time,
                'capacity' => $matched->capacity !== null ? (int) $matched->capacity : null,
            ];
        }

        return null;
    }

    /**
     * Initiate or re-fetch online payment for an approved appointment.
     */
    public function initiatePatientPayment(int $appointmentId, $actingUser, string $channel = 'card'): array
    {
        if (! $actingUser instanceof Patient) {
            return $this->error(403, __('الدفع الإلكتروني متاح للمريض صاحب الموعد فقط.'));
        }

        $allowedChannels = [
            'card',
            'wallet',
            'paymob_cash',
        ];

        if (! in_array($channel, $allowedChannels, true)) {
            return $this->error(422, __('وسيلة الدفع المحددة غير مدعومة.'));
        }

        $appointment = Appointment::with(['clinic', 'patient', 'service'])->find($appointmentId);
        if ($appointment && ! \App\Support\ClinicPaymentToggles::allows((int) $appointment->clinic_id, $channel)) {
            return $this->error(422, __('mobile.backend.booking.online_payment_unavailable'));
        }
        if (! $appointment) {
            return $this->error(404, __('الموعد غير موجود.'));
        }

        // Check ownership, including linked workspace patient records.
        if (! $this->canActOnAppointment($appointment, $actingUser)) {
            return $this->error(403, __('غير مصرح لك بسداد هذا الموعد.'));
        }

        if (! $appointment->clinic_staff_id) {
            return $this->error(422, __('لا يمكن بدء الدفع قبل ربط الموعد بطبيب لديه حساب Paymob مستقل.'));
        }

        if ($appointment->payment_status === 'paid') {
            return $this->error(400, __('هذا الموعد تم سداده مسبقاً.'));
        }

        // This booking only: a patient whose payment deadline passed cannot start paying for it.
        $this->cancelExpiredPaymentAppointments((int) $appointment->clinic_id, (int) $appointment->id);
        $appointment->refresh();

        if (in_array($appointment->status, ['rejected', 'cancelled'], true)) {
            return $this->error(400, __('لا يمكن سداد موعد ملغي أو مرفوض.').($appointment->rejection_reason ? ' ('.$appointment->rejection_reason.')' : ''));
        }

        // A paid booking moved to a pricier service owes only the difference
        // (remaining_amount), paid the same way as the original booking.
        $isBalancePayment = $appointment->payment_status === 'partial_paid'
            && (float) ($appointment->remaining_amount ?? 0) > 0
            && (float) ($appointment->paid_amount ?? 0) > 0;
        if ($isBalancePayment && ! $this->isOnlinePaymentMethod($appointment->payment_method)) {
            return $this->error(422, __('mobile.backend.reschedule.difference_cash_only'));
        }

        // Check approval requirement
        $setting = ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
        if (! $isBalancePayment && $this->bookingNeedsApproval((int) $appointment->clinic_id, (string) $appointment->consultation_type === 'video_call', $setting)) {
            // Must have been approved by staff (payment_status pending or payment_deadline_at set)
            if ($appointment->status === 'pending' && $appointment->payment_deadline_at === null && $appointment->payment_status === 'unpaid') {
                return $this->error(400, __('طلب الحجز لا يزال قيد المراجعة والموافقة من قِبل إدارة العيادة. سيتم تفعيل السداد فور الموافقة.'));
            }
        }

        // Check deadline (the original booking's deadline does not apply to a later difference)
        if (! $isBalancePayment && $appointment->payment_deadline_at && Carbon::now()->greaterThan($appointment->payment_deadline_at)) {
            return $this->error(422, __('انتهت مهلة السداد المحددة لهذا الحجز.'));
        }

        $clinic = Clinic::find($appointment->clinic_id);
        if (! $clinic || ! $clinic->hasOnlinePaymentsEnabled()) {
            return $this->error(422, __('الدفع الإلكتروني غير متاح لهذه العيادة.'));
        }

        if ($isBalancePayment) {
            $amount = round((float) $appointment->remaining_amount, 2);
        } else {
            $quotedAmount = $appointment->deposit_amount ?? $this->bookingPrice($appointment);
            if ($quotedAmount === null) {
                return $this->error(422, __('لا توجد قيمة سداد مسجلة لهذا الحجز.'));
            }

            $grossAmount = (float) $quotedAmount;
            $amount = max(0, round($grossAmount - min($grossAmount, (float) ($appointment->coupon_discount ?? 0)), 2));
        }
        if ($amount <= 0) {
            return $this->error(422, __('قيمة الحجز بعد الخصم صفر؛ أكّد الحجز دون بدء جلسة دفع إلكتروني.'));
        }
        $paymentMethodType = match ($channel) {
            'wallet' => 'wallet',
            'paymob_cash' => 'cash',
            default => 'card',
        };
        $paymentGatewayName = $this->gatewayNameForPaymentMethod($channel);

        // Serialize payment-session creation per appointment. The provider
        // call is outside a DB transaction, but no second request can create a
        // second gateway order while the first one is in flight.
        $paymentLock = Cache::lock(
            'appointment-payment-init:'.(int) $appointment->clinic_id.':'.(int) $appointment->id,
            60
        );

        if (! $paymentLock->get()) {
            return $this->error(409, __('يوجد طلب دفع مماثل قيد المعالجة. يرجى الانتظار ثم إعادة المحاولة.'));
        }

        try {
            $paymentManager = app(PaymentManager::class);
            $paymentDoctor = $appointment->clinic_staff_id
                ? ClinicStaff::whereKey($appointment->clinic_staff_id)
                    ->where('clinic_id', $appointment->clinic_id)
                    ->where('staff_type', 'doctor')
                    ->where('is_active', true)
                    ->first()
                : null;
            if (! $paymentDoctor) {
                return $this->error(422, __('الطبيب المرتبط بالموعد غير متاح لإعداد الدفع.'));
            }
            $gateway = $paymentManager->forDoctor($paymentDoctor, $paymentGatewayName);
            $paymentCurrency = $paymentManager->currencyFor($clinic, $paymentDoctor, $paymentGatewayName);

            // Persist and bind one durable attempt before contacting Paymob.
            // An unresolved pending attempt is never replaced with a second order.
            $doctorGateway = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $appointment->clinic_id)
                ->where('clinic_staff_id', $paymentDoctor->id)
                ->where('gateway_name', 'paymob')
                ->first();
            $currentMode = $gateway instanceof PaymobGateway ? $gateway->resolveMode() : null;
            $currentFingerprint = $gateway instanceof PaymobGateway
                ? $gateway->doctorCheckoutFingerprint($channel)
                : null;

            $existingPayment = Payment::withoutGlobalScopes()
                ->where('clinic_id', $appointment->clinic_id)
                ->where('appointment_id', $appointment->id)
                ->where('gateway_name', 'paymob')
                ->where('status', 'pending')
                ->orderByDesc('id')
                ->first();

            if ($existingPayment) {
                $metadata = is_array($existingPayment->gateway_response) ? $existingPayment->gateway_response : [];
                $savedMode = $metadata['gateway_mode'] ?? null;
                $savedEnv = $metadata['environment'] ?? null;
                $savedFingerprint = $metadata['doctor_checkout_fingerprint'] ?? null;

                if (! is_string($savedMode) || $savedMode === '' || ! is_string($savedEnv) || $savedEnv === '') {
                    return $this->error(409, __('جلسة الدفع السابقة غير موثقة ببيانات اعتماد بيئية صالحة. لا يمكن إعادة استخدامها لدواعي الأمان.'));
                }
                if ($savedMode !== $currentMode || $savedEnv !== app()->environment()) {
                    return $this->error(409, __('جلسة الدفع السابقة أُنشئت في بيئة أو وضع مختلف عن الإعداد الحالي. تم إيقاف استرجاع الرابط لدواعي الأمان.'));
                }

                $attemptIsBound = is_string($existingPayment->attempt_reference)
                    && $existingPayment->attempt_reference !== ''
                    && (int) $existingPayment->doctor_gateway_id === (int) ($doctorGateway?->id ?? 0)
                    && is_string($savedFingerprint)
                    && is_string($currentFingerprint)
                    && hash_equals($currentFingerprint, $savedFingerprint)
                    && $savedMode === $currentMode
                    && $savedEnv === app()->environment()
                    && (int) $existingPayment->attempt_amount_minor_units === (int) round($amount * 100)
                    && (int) $existingPayment->attempt_integration_id === (int) ($metadata['integration_id'] ?? 0)
                    && $existingPayment->currency === $paymentCurrency
                    && $existingPayment->payment_method === $channel;

                if (! $attemptIsBound) {
                    return $this->error(409, __('محاولة الدفع السابقة غير مطابقة لإعدادات الطبيب أو قيمة الحجز الحالية.'));
                }

                if (! $existingPayment->checkout_url
                    || ! $existingPayment->payment_token
                    || ! $existingPayment->attempt_expires_at
                    || Carbon::now()->greaterThanOrEqualTo($existingPayment->attempt_expires_at)) {
                    $recoveryStatus = $gateway instanceof PaymobGateway
                        ? $this->reconcileUnknownPaymobAttempt(
                            $gateway,
                            $existingPayment,
                            $appointment,
                            $currentFingerprint,
                            $paymentCurrency,
                        )
                        : 'unresolved';

                    $message = match ($recoveryStatus) {
                        'processed', 'duplicate_ignored' => __('أكدت Paymob إتمام السداد. حدّث حالة الحجز قبل متابعة الدفع.'),
                        'failed' => __('أكدت Paymob فشل المحاولة السابقة. حدّث الصفحة ثم أعد المحاولة.'),
                        'amount_mismatch', 'currency_mismatch', 'attempt_mismatch', 'out_of_order' => __('تعذر مطابقة نتيجة Paymob مع محاولة السداد المحفوظة. أوقِفنا إعادة المحاولة لحين المراجعة.'),
                        default => __('حالة محاولة الدفع السابقة قيد التحقق. لن نبدأ محاولة أخرى حتى تكتمل مراجعتها.'),
                    };

                    return $this->error(409, $message);
                }

                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => __('تم استرجاع رابط السداد الحالي بنجاح.'),
                    'data' => [
                        'appointment_id' => $appointment->id,
                        'booking_code' => $appointment->booking_code,
                        'amount' => (float) $existingPayment->amount,
                        'currency' => $existingPayment->currency,
                        'channel' => $channel,
                        'redirect_url' => $existingPayment->checkout_url,
                        'payment_token' => $existingPayment->payment_token,
                        'deadline_at' => $existingPayment->attempt_expires_at->toIso8601String(),
                        'is_live' => false,
                        'is_sandbox_mock' => false,
                        'is_sandbox' => true,
                        'gateway_mode' => $savedMode,
                    ],
                ];
            }

            if (! ($gateway instanceof PaymobGateway) || $currentMode === null) {
                return $this->error(502, __('وضع بوابة Paymob غير محدد أو غير صالح. يرجى مراجعة إعدادات البوابة.'));
            }
            if ($currentMode !== 'sandbox_test') {
                return $this->error(502, __('وضع Paymob الحالي غير مسموح لمسار دفع الأطباء في إصدار Android.'));
            }
            if (! $doctorGateway?->isSandboxVerified() || $currentFingerprint === null) {
                return $this->error(422, __('بيانات Paymob الموثقة لهذا الطبيب غير متاحة حالياً.'));
            }

            $gatewaySettings = $doctorGateway->extra_settings ?? [];
            $integrationId = match ($channel) {
                'wallet' => $gatewaySettings['sandbox_integration_id_wallet'] ?? null,
                'paymob_cash' => $gatewaySettings['sandbox_integration_id_cash'] ?? null,
                default => $gatewaySettings['sandbox_integration_id_card'] ?? null,
            };
            if (! is_string($integrationId) || ! ctype_digit($integrationId)) {
                return $this->error(422, __('معرّف تكامل Paymob غير صالح لهذا الطبيب.'));
            }

            $timeoutHours = $this->paymentTimeoutHours((int) $appointment->clinic_id, (string) $appointment->consultation_type === 'video_call', $setting);
            $deadline = $isBalancePayment
                ? Carbon::now()->addHours($timeoutHours)
                : ($appointment->payment_deadline_at ?? Carbon::now()->addHours($timeoutHours));
            $attemptExpiresAt = Carbon::now()->addHour();
            if ($deadline->lessThan($attemptExpiresAt)) {
                $attemptExpiresAt = $deadline;
            }
            if (Carbon::now()->greaterThanOrEqualTo($attemptExpiresAt)) {
                return $this->error(422, __('انتهت مهلة السداد المحددة لهذا الحجز.'));
            }

            $attemptReference = (string) Str::uuid();
            $attemptMetadata = [
                'gateway_mode' => $currentMode,
                'environment' => app()->environment(),
                'doctor_id' => (int) $paymentDoctor->id,
                'doctor_gateway_id' => (int) $doctorGateway->id,
                'doctor_checkout_fingerprint' => $currentFingerprint,
                'integration_id' => $integrationId,
                'merchant_order_id' => $attemptReference,
                'initiation_state' => 'initiating',
                'purpose' => $isBalancePayment ? 'balance' : 'booking',
                'created_at' => Carbon::now()->toIso8601String(),
                'is_live' => false,
                'is_sandbox' => true,
                'is_sandbox_mock' => false,
            ];

            try {
                $paymentAttempt = DB::transaction(fn () => Payment::forceCreate([
                    'clinic_id' => $appointment->clinic_id,
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'amount' => $amount,
                    'currency' => $paymentCurrency,
                    'payment_method' => $channel,
                    'gateway_name' => 'paymob',
                    'idempotency_token' => $attemptReference,
                    'attempt_reference' => $attemptReference,
                    'doctor_gateway_id' => $doctorGateway->id,
                    'credential_generation' => $currentFingerprint,
                    'attempt_integration_id' => $integrationId,
                    'attempt_amount_minor_units' => (int) round($amount * 100),
                    'attempt_expires_at' => $attemptExpiresAt,
                    'status' => 'pending',
                    'gateway_response' => $attemptMetadata,
                ]));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Payment attempt could not be persisted before provider initiation.', [
                    'exception' => get_class($e),
                    'appointment_id' => $appointment->id,
                    'clinic_id' => $appointment->clinic_id,
                ]);

                return $this->error(503, __('تعذر حفظ محاولة السداد بأمان. لم يتم إرسال طلب إلى بوابة الدفع.'));
            }

            $payload = new PaymentPayload(
                amount: $amount,
                currency: $paymentCurrency,
                orderId: $attemptReference,
                clinicId: (int) $appointment->clinic_id,
                patientId: (int) $appointment->patient_id,
                appointmentId: (int) $appointment->id,
                customerName: $appointment->patient?->name ?? '',
                customerEmail: $appointment->patient?->email,
                customerPhone: $appointment->patient?->phone ?? '',
                paymentMethodType: $paymentMethodType,
            );

            $paymentResponse = $gateway->initiatePayment($payload);

            if (! $paymentResponse->isSuccess) {
                $outcomeUnknown = (bool) ($paymentResponse->rawData['initiation_outcome_unknown'] ?? false);
                $attemptMetadata['initiation_state'] = $outcomeUnknown ? 'unknown' : 'failed';
                $paymentAttempt->forceFill([
                    'status' => $outcomeUnknown ? 'pending' : 'failed',
                    'gateway_response' => $attemptMetadata,
                ])->save();

                return $this->error(
                    $outcomeUnknown ? 503 : 502,
                    $outcomeUnknown
                        ? __('نتحقق من حالة محاولة السداد الحالية؛ لن نبدأ محاولة مكررة.')
                        : ($paymentResponse->message ?: __('تعذر إنشاء جلسة الدفع الإلكتروني. حاول مرة أخرى لاحقاً.'))
                );
            }

            $gatewayMode = (string) ($paymentResponse->rawData['mode'] ?? '');
            $responseFingerprint = $paymentResponse->rawData['doctor_checkout_fingerprint'] ?? null;
            if ($gatewayMode !== 'sandbox_test'
                || ! is_string($responseFingerprint)
                || ! hash_equals($currentFingerprint, $responseFingerprint)
                || (string) ($paymentResponse->rawData['integration_id'] ?? '') !== $integrationId) {
                $attemptMetadata['initiation_state'] = 'unknown';
                $paymentAttempt->forceFill(['gateway_response' => $attemptMetadata])->save();

                return $this->error(502, __('نتيجة إنشاء جلسة الدفع لا تطابق حساب الطبيب المحفوظ؛ تم إيقاف عرض رابط السداد.'));
            }

            try {
                DB::transaction(function () use (
                    $appointment,
                    $attemptReference,
                    $attemptMetadata,
                    $paymentAttempt,
                    $paymentResponse,
                    $attemptExpiresAt,
                    $isBalancePayment
                ) {
                    $persistedAttempt = Payment::withoutGlobalScopes()
                        ->whereKey($paymentAttempt->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    if ($persistedAttempt->attempt_reference !== $attemptReference
                        || $persistedAttempt->status !== 'pending'
                        || $persistedAttempt->paymob_order_id !== null) {
                        throw new \RuntimeException('Payment attempt changed before checkout finalization.');
                    }

                    $metadata = $attemptMetadata;
                    $metadata['initiation_state'] = 'ready';
                    $metadata['order_id'] = $paymentResponse->gatewayOrderId;
                    $metadata['payment_token'] = '[REDACTED]';

                    $persistedAttempt->fill([
                        'paymob_order_id' => $paymentResponse->gatewayOrderId,
                        'checkout_url' => $paymentResponse->redirectUrl,
                        'payment_token' => $paymentResponse->paymentToken,
                        'gateway_response' => $metadata,
                    ])->save();

                    // A balance payment leaves the booking partly paid until it lands;
                    // only a first payment puts the booking in "pending".
                    if (! $isBalancePayment) {
                        $appointment->update([
                            'payment_method' => 'online_paymob',
                            'payment_status' => 'pending',
                            'paid_amount' => (float) ($appointment->paid_amount ?? 0.0),
                            'payment_deadline_at' => $appointment->payment_deadline_at ?? $attemptExpiresAt,
                        ]);
                    }
                });
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Payment session persistence failed after gateway initiation.', [
                    'exception' => get_class($e),
                    'appointment_id' => $appointment->id,
                    'clinic_id' => $appointment->clinic_id,
                ]);

                return $this->error(503, __('جلسة السداد أُنشئت لدى البوابة لكن تعذر حفظ نتيجتها محلياً. لن نبدأ محاولة أخرى حتى تتم المراجعة.'));
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => __('تم إنشاء جلسة الدفع الإلكترونية بنجاح.'),
                'data' => [
                    'appointment_id' => $appointment->id,
                    'booking_code' => $appointment->booking_code,
                    'amount' => $amount,
                    'currency' => $paymentCurrency,
                    'channel' => $paymentMethodType,
                    'redirect_url' => $paymentResponse->redirectUrl,
                    'payment_token' => $paymentResponse->paymentToken,
                    'deadline_at' => $attemptExpiresAt->toIso8601String(),
                    'is_live' => false,
                    'is_sandbox_mock' => false,
                    'is_sandbox' => true,
                    'gateway_mode' => $gatewayMode,
                ],
            ];
        } finally {
            $paymentLock->release();
        }
    }

    /**
     * Recover a Paymob initiation whose response was lost, using the exact stable
     * merchant reference and the same verified doctor account. The caller holds
     * the per-appointment initiation lock.
     */
    private function reconcileUnknownPaymobAttempt(
        PaymobGateway $gateway,
        Payment $attempt,
        Appointment $appointment,
        string $expectedFingerprint,
        string $expectedCurrency,
    ): string {
        $merchantOrderId = $attempt->attempt_reference;
        if (! is_string($merchantOrderId) || $merchantOrderId === '') {
            return 'unresolved';
        }

        $payload = $gateway->inquireTransactionByMerchantOrderId($merchantOrderId);
        if (! is_array($payload)) {
            return 'unresolved';
        }

        $data = $payload['obj'] ?? $payload;
        $order = is_array($data) && is_array($data['order'] ?? null) ? $data['order'] : [];
        $returnedMerchantOrderId = $order['merchant_order_id'] ?? ($data['merchant_order_id'] ?? null);
        $result = $gateway->parseWebhookPayload($payload);
        $savedMetadata = is_array($attempt->gateway_response) ? $attempt->gateway_response : [];

        if (! is_string($returnedMerchantOrderId)
            || ! hash_equals($merchantOrderId, $returnedMerchantOrderId)
            || ! $result->hasValidPaymobIdentity()
            || ! is_string($result->gatewayOrderId)
            || ! ctype_digit($result->gatewayOrderId)
            || ! is_string($result->transactionId)
            || ! ctype_digit($result->transactionId)) {
            return $this->recordAttemptInquiryResult(
                $attempt,
                $result,
                $payload,
                'attempt_mismatch',
                'Paymob inquiry did not return a complete transaction bound to the stored merchant reference.',
            );
        }

        $expectedIntegrationId = (string) ($attempt->attempt_integration_id ?? '');
        if ($expectedIntegrationId === ''
            || ! ctype_digit($expectedIntegrationId)
            || ! is_string($result->integrationId)
            || ! hash_equals($expectedIntegrationId, $result->integrationId)
            || (string) ($savedMetadata['integration_id'] ?? '') !== $expectedIntegrationId) {
            return $this->recordAttemptInquiryResult(
                $attempt,
                $result,
                $payload,
                'integration_mismatch',
                'Paymob inquiry integration does not match the stored doctor attempt.',
            );
        }

        $expectedMinorUnits = (int) ($attempt->attempt_amount_minor_units ?? 0);
        if ($expectedMinorUnits <= 0
            || PaymentStateMachine::amountToMinorUnits($attempt->amount) !== $expectedMinorUnits
            || $result->amountCents !== $expectedMinorUnits) {
            return $this->recordAttemptInquiryResult(
                $attempt,
                $result,
                $payload,
                'amount_mismatch',
                'Paymob inquiry amount does not match the stored appointment quote.',
            );
        }

        $expectedCurrency = strtoupper(trim($expectedCurrency));
        if ($expectedCurrency === ''
            || strtoupper((string) $attempt->currency) !== $expectedCurrency
            || strtoupper((string) $result->currency) !== $expectedCurrency) {
            return $this->recordAttemptInquiryResult(
                $attempt,
                $result,
                $payload,
                'currency_mismatch',
                'Paymob inquiry currency does not match the stored appointment quote.',
            );
        }

        $sanitizedPayload = PaymentWebhookLog::sanitizePayload($payload);
        try {
            $status = DB::transaction(function () use (
                $attempt,
                $appointment,
                $result,
                $sanitizedPayload,
                $merchantOrderId,
                $expectedFingerprint,
                $expectedIntegrationId
            ): string {
                $lockedPayment = Payment::withoutGlobalScopes()
                    ->whereKey($attempt->id)
                    ->where('clinic_id', $appointment->clinic_id)
                    ->lockForUpdate()
                    ->first();
                $lockedAppointment = Appointment::withoutGlobalScopes()
                    ->whereKey($appointment->id)
                    ->where('clinic_id', $appointment->clinic_id)
                    ->where('clinic_staff_id', $appointment->clinic_staff_id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedPayment || ! $lockedAppointment
                    || $lockedPayment->status !== PaymentStateMachine::STATUS_PENDING
                    || $lockedPayment->attempt_reference !== $merchantOrderId
                    || (int) $lockedPayment->doctor_gateway_id !== (int) $attempt->doctor_gateway_id
                    || ! is_string($lockedPayment->credential_generation)
                    || ! hash_equals($expectedFingerprint, $lockedPayment->credential_generation)
                    || (string) $lockedPayment->attempt_integration_id !== $expectedIntegrationId
                    || (int) $lockedAppointment->clinic_staff_id !== (int) ($attempt->gateway_response['doctor_id'] ?? 0)
                    || (int) $lockedAppointment->patient_id !== (int) $lockedPayment->patient_id
                    || ($lockedPayment->paymob_order_id !== null
                        && (string) $lockedPayment->paymob_order_id !== $result->gatewayOrderId)
                    || ($lockedPayment->transaction_id !== null
                        && (string) $lockedPayment->transaction_id !== $result->transactionId)) {
                    return 'attempt_mismatch';
                }

                $metadata = is_array($lockedPayment->gateway_response) ? $lockedPayment->gateway_response : [];
                $metadata['last_inquiry'] = $sanitizedPayload;
                $metadata['last_inquiry_at'] = Carbon::now()->toIso8601String();

                if ($result->isSettlementEligible()) {
                    $lockedPayment->paymob_order_id = $result->gatewayOrderId;
                    $lockedPayment->save();
                    $settlementStatus = PaymentStateMachine::settleCapturedPaymob(
                        $lockedPayment,
                        $lockedAppointment,
                        $result,
                        $sanitizedPayload,
                        'last_inquiry',
                    );

                    if ($settlementStatus === 'processed') {
                        $metadata = is_array($lockedPayment->gateway_response) ? $lockedPayment->gateway_response : $metadata;
                        $metadata['initiation_state'] = 'reconciled_paid';
                        $lockedPayment->gateway_response = $metadata;
                        $lockedPayment->save();
                    } elseif ($settlementStatus === 'out_of_order') {
                        $metadata['initiation_state'] = 'out_of_order_capture';
                        $lockedPayment->fill([
                            'paymob_order_id' => $result->gatewayOrderId,
                            'transaction_id' => $result->transactionId,
                            'gateway_response' => $metadata,
                        ])->save();
                    }

                    return $settlementStatus;
                }

                if ($result->isDefinitiveFailure()) {
                    $metadata['initiation_state'] = 'reconciled_failed';
                    $lockedPayment->fill([
                        'paymob_order_id' => $result->gatewayOrderId,
                        'transaction_id' => $result->transactionId,
                        'status' => PaymentStateMachine::STATUS_FAILED,
                        'gateway_response' => $metadata,
                    ])->save();

                    return 'failed';
                }

                $metadata['initiation_state'] = 'awaiting_provider';
                $lockedPayment->fill([
                    'paymob_order_id' => $result->gatewayOrderId,
                    'transaction_id' => $result->transactionId,
                    'gateway_response' => $metadata,
                ])->save();

                return 'pending';
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Paymob attempt inquiry could not be committed; the attempt remains unresolved.', [
                'exception' => get_class($e),
                'appointment_id' => $appointment->id,
                'clinic_id' => $appointment->clinic_id,
            ]);

            return 'unresolved';
        }

        $this->recordAttemptInquiryResult($attempt, $result, $payload, $status);

        if ($status === 'processed') {
            try {
                \App\Jobs\FulfillAppointmentPaymentJob::dispatch((int) $attempt->id, (int) $attempt->clinic_id);
                $this->pushNotification?->notifyPaidAppointment($appointment->fresh());
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Payment inquiry fulfillment dispatch failed.', [
                    'exception' => get_class($e),
                ]);
            }
        }

        return $status;
    }

    private function recordAttemptInquiryResult(
        Payment $attempt,
        WebhookResult $result,
        array $payload,
        string $status,
        ?string $errorMessage = null,
    ): string {
        try {
            PaymentWebhookLog::record(
                clinicId: (int) $attempt->clinic_id,
                gatewayName: 'paymob',
                eventType: 'TRANSACTION_INQUIRY',
                status: $status,
                transactionId: $result->transactionId,
                orderId: $result->gatewayOrderId,
                amount: $result->amount,
                currency: $result->currency,
                payload: $payload,
                errorMessage: $errorMessage,
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Payment inquiry audit record failed.', [
                'exception' => get_class($e),
            ]);
        }

        return $status;
    }

    /**
     * إلغاء المواعيد الإلكترونية التي تجاوزت مهلة السداد المحددة دون دفع،
     * وتحديث سبب الرفض/الإلغاء وتحرير الموعد لمرضى آخرين.
     */
    /**
     * Whether the clinic still has to approve this request before the patient may pay.
     */
    /**
     * An online consultation the patient pays by a transfer outside the app (InstaPay, a
     * wallet): it waits for the clinic to confirm the money arrived.
     */
    /**
     * When the patient may enter an online consultation's room: one hour before its time.
     */
    public function videoRoomOpensAt(Appointment $appointment): ?Carbon
    {
        if (! $appointment->appointment_date || ! $appointment->start_time) {
            return null;
        }
        $date = $appointment->appointment_date instanceof \DateTimeInterface
            ? $appointment->appointment_date->format('Y-m-d')
            : substr((string) $appointment->appointment_date, 0, 10);

        try {
            return Carbon::parse($date.' '.substr((string) $appointment->start_time, 0, 8))->subHour();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * The days before an online consultation up to which the patient may move or cancel it
     * (the clinic's online settings; 0 = any time before it).
     */
    public function onlineChangeWindowDays(int $clinicId): int
    {
        if (! class_exists(\Modules\VideoCall\Models\ClinicVideoSetting::class)) {
            return 0;
        }
        $days = \Modules\VideoCall\Models\ClinicVideoSetting::where('clinic_id', $clinicId)->value('change_window_days');

        return max(0, (int) ($days ?? 1));
    }

    /**
     * May the patient still move or cancel this booking themself? Always true for a clinic
     * visit (its own rules apply) and for an online consultation not yet confirmed or paid.
     */
    public function patientMayChangeOnlineConsultation(Appointment $appointment): bool
    {
        if ((string) $appointment->consultation_type !== 'video_call') {
            return true;
        }
        $isCommitted = in_array($appointment->status, ['confirmed', 'rescheduled'], true)
            || in_array($appointment->payment_status, ['paid', 'partial_paid'], true);
        if (! $isCommitted) {
            return true;
        }
        $startsAt = $this->videoRoomOpensAt($appointment)?->addHour();
        if (! $startsAt) {
            return true;
        }

        return Carbon::now()->lt($startsAt->subDays($this->onlineChangeWindowDays((int) $appointment->clinic_id)));
    }

    public function onlineChangeWindowClosedMessage(Appointment $appointment): string
    {
        $days = $this->onlineChangeWindowDays((int) $appointment->clinic_id);

        return $days > 0
            ? __('لا يمكن تغيير أو إلغاء الاستشارة الأونلاين قبل موعدها بأقل من :days يوم. تواصل مع العيادة.', ['days' => $days])
            : __('لا يمكن تغيير أو إلغاء استشارة بدأ موعدها. تواصل مع العيادة.');
    }

    /**
     * A patient's move of this online consultation waits for the clinic when the clinic's
     * online bookings need its approval, and the booking was already confirmed or paid.
     */
    public function onlineMoveNeedsApproval(Appointment $appointment): bool
    {
        if ((string) $appointment->consultation_type !== 'video_call' || ! class_exists(\Modules\VideoCall\Models\ClinicVideoSetting::class)) {
            return false;
        }
        if (! in_array($appointment->status, ['confirmed', 'rescheduled'], true)) {
            return false;
        }

        return \Modules\VideoCall\Models\ClinicVideoSetting::where('clinic_id', $appointment->clinic_id)
            ->value('booking_mode') === 'require_approval';
    }

    /** The clinic approves the patient's move: the booking is confirmed at its new time. */
    private function approveMoveRequest(Appointment $appointment, $actingUser): array
    {
        DB::transaction(function () use ($appointment, $actingUser) {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending' || ! $locked->reschedule_requested_at) {
                return;
            }
            $locked->update([
                'status' => 'rescheduled',
                'reschedule_requested_at' => null,
                'previous_appointment_date' => null,
                'previous_start_time' => null,
                'previous_end_time' => null,
            ]);
            $this->recordTransition($locked, 'pending', 'rescheduled', $actingUser, 'appointment.move_approved');
            if (class_exists(\Modules\VideoCall\Models\VideoCall::class) && $this->hasTableCached('video_calls')) {
                \Modules\VideoCall\Models\VideoCall::where('appointment_id', $locked->id)
                    ->where('call_status', 'pending_approval')
                    ->update(['call_status' => 'confirmed']);
            }
        });
        DB::afterCommit(function () use ($appointment) {
            try {
                $this->pushNotification->notifyAppointmentConfirmed($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']));
            } catch (\Throwable) {
            }
        });

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تمت الموافقة على تغيير الميعاد.'),
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    /**
     * The clinic declines the patient's move: the booking goes back to its old time. If that
     * time was taken meanwhile, the booking is cancelled the way the clinic cancels (refunded).
     */
    private function declineMoveRequest(Appointment $appointment, $actingUser, ?string $reason): array
    {
        $restored = DB::transaction(function () use ($appointment, $actingUser) {
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending' || ! $locked->reschedule_requested_at || ! $locked->previous_appointment_date) {
                return false;
            }
            $date = $locked->previous_appointment_date instanceof \DateTimeInterface
                ? $locked->previous_appointment_date->format('Y-m-d')
                : substr((string) $locked->previous_appointment_date, 0, 10);
            $start = (string) $locked->previous_start_time;
            $end = (string) $locked->previous_end_time;

            $taken = $this->applyDateFilter(Appointment::where('id', '!=', $locked->id), 'appointment_date', $date)
                ->where('clinic_id', $locked->clinic_id)
                ->where('clinic_staff_id', $locked->clinic_staff_id)
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->where('start_time', '<', $end)
                ->where('end_time', '>', $start)
                ->lockForUpdate()
                ->exists();
            if ($taken) {
                return false;
            }

            $locked->update([
                'appointment_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
                'status' => 'confirmed',
                'reschedule_requested_at' => null,
                'previous_appointment_date' => null,
                'previous_start_time' => null,
                'previous_end_time' => null,
                'attendance_reminder_24h_sent_at' => null,
                'attendance_reminder_2h_sent_at' => null,
            ]);
            $this->recordTransition($locked, 'pending', 'confirmed', $actingUser, 'appointment.move_declined');
            if (class_exists(\Modules\VideoCall\Models\VideoCall::class) && $this->hasTableCached('video_calls')) {
                \Modules\VideoCall\Models\VideoCall::where('appointment_id', $locked->id)->update([
                    'call_date' => $date,
                    'start_time' => $start,
                    'end_time' => $end,
                    'call_status' => 'confirmed',
                ]);
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('slot_reservations')) {
                DB::table('slot_reservations')->where('appointment_id', $locked->id)->update([
                    'appointment_date' => $date, 'start_time' => $start, 'updated_at' => now(),
                ]);
            }

            return true;
        });

        if (! $restored) {
            return $this->cancelAppointment((int) $appointment->id, $actingUser, $reason ?: __('تعذر تغيير الميعاد ولم يعد الميعاد القديم متاحاً.'));
        }

        DB::afterCommit(function () use ($appointment, $reason) {
            try {
                $this->pushNotification->notifyMoveDeclined($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']), $reason);
            } catch (\Throwable) {
            }
        });

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم رفض تغيير الميعاد ورجع الحجز لميعاده القديم.'),
            'data' => $this->formatAppointmentItem($appointment->fresh(['branch', 'doctor', 'patient'])),
        ];
    }

    public function isAwaitingOfflineTransfer(Appointment $appointment): bool
    {
        return $appointment->status === 'pending'
            && (string) $appointment->consultation_type === 'video_call'
            && $appointment->payment_method === 'cash'
            && ! $appointment->reschedule_requested_at
            && $appointment->payment_status !== 'paid';
    }

    /**
     * Where a pending booking stands: awaiting the clinic's approval, approved and held for the
     * patient's payment, or (online) waiting for the clinic to confirm a transfer. Null when
     * the booking is not pending.
     */
    public function pendingStage(Appointment $appointment): ?string
    {
        if ($appointment->status !== 'pending') {
            return null;
        }
        if ($appointment->reschedule_requested_at) {
            return 'awaiting_move';
        }
        if ($this->isAwaitingOfflineTransfer($appointment)) {
            return 'awaiting_transfer';
        }

        return $this->isAwaitingClinicApproval($appointment) ? 'awaiting_approval' : 'awaiting_payment';
    }

    /**
     * The patient will pay an online consultation by a transfer outside the app. The booking
     * stays held (no payment timer) until the clinic confirms the money arrived or declines it.
     */
    public function chooseOfflineTransfer(Appointment $appointment): void
    {
        if ($appointment->status !== 'pending' || (string) $appointment->consultation_type !== 'video_call') {
            return;
        }
        $appointment->update([
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'payment_deadline_at' => null,
        ]);
        $this->recordTransition($appointment, 'pending', 'pending', null, 'appointment.offline_transfer_chosen');
    }

    public function isAwaitingClinicApproval(Appointment $appointment): bool
    {
        return $appointment->status === 'pending'
            && $appointment->payment_status === 'unpaid'
            && $appointment->payment_deadline_at === null
            && $appointment->payment_method === self::PAYMENT_METHOD_NOT_CHOSEN;
    }

    /**
     * The patient chose cash, or a coupon covered the whole fee: the booking is now real.
     * Tell the clinic team and send the patient their confirmation.
     */
    /**
     * The deposit the clinic takes online up front (its deposit setting, on the
     * full service price), or null when an online payment takes the whole price.
     */
    /**
     * The follow-up fee this patient pays on that date, or null when the booking is not a follow-up
     * (no visit with this doctor completed within the clinic's follow-up window).
     */
    public function followupFeeFor(int $clinicId, int $patientId, ?int $clinicStaffId, string $date): ?float
    {
        $setting = ClinicAppointmentSetting::withoutGlobalScopes()->where('clinic_id', $clinicId)->first();
        $window = $setting ? (int) ($setting->followup_window_days ?? 14) : 14;
        if ($window <= 0 || $patientId <= 0) {
            return null;
        }

        $eligible = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('status', 'completed')
            ->where('appointment_date', '<=', \App\Support\DayValue::of($date))
            ->where('appointment_date', '>=', Carbon::parse($date)->subDays($window)->format('Y-m-d'))
            ->exists();

        return $eligible ? ($setting ? (float) ($setting->followup_fee ?? 0.0) : 0.0) : null;
    }

    /**
     * What this booking costs before coupons: the follow-up fee for a follow-up, the clinic's
     * online consultation fee for an online consultation (as priced when it was booked),
     * otherwise the service price.
     */
    public function bookingPrice(Appointment $appointment): float
    {
        if ($appointment->is_followup && (string) $appointment->consultation_type !== 'video_call') {
            $setting = ClinicAppointmentSetting::withoutGlobalScopes()->where('clinic_id', $appointment->clinic_id)->first();

            return $setting ? (float) ($setting->followup_fee ?? 0.0) : 0.0;
        }

        if ((string) $appointment->consultation_type === 'video_call') {
            $videoFee = (float) (DB::table('clinic_video_settings')->where('clinic_id', $appointment->clinic_id)->value('consultation_fee') ?? 0);
            if ($videoFee > 0) {
                return $videoFee;
            }
        }

        return (float) ($appointment->service?->price ?? 0.0);
    }

    public function onlineDepositAmount(int $clinicId, float $price): ?float
    {
        if ($price <= 0) {
            return null;
        }
        $setting = ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        $type = $setting?->deposit_type instanceof \Modules\Appointment\Enums\DepositType
            ? $setting->deposit_type->value
            : (string) ($setting?->deposit_type ?? 'none');
        $value = (float) ($setting?->deposit_amount ?? 0);

        $deposit = match (true) {
            $type === 'fixed' && $value > 0 => min($value, $price),
            $type === 'percentage' && $value > 0 => round(($value / 100) * $price, 2),
            default => null,
        };

        return ($deposit !== null && $deposit < $price) ? $deposit : null;
    }

    public function confirmBookingAfterPaymentChoice(Appointment $appointment, string $method, bool $fullyCovered): void
    {
        $fromStatus = $appointment->status;
        if ($fromStatus !== 'pending') {
            return;
        }

        $appointment->update([
            'status' => 'confirmed',
            'payment_method' => $method,
            'payment_status' => $fullyCovered ? 'paid' : 'unpaid',
            'payment_deadline_at' => null,
        ]);
        $appointment->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);
        $this->recordTransition($appointment, $fromStatus, 'confirmed', null, 'appointment.payment_method_chosen');

        try {
            $this->pushNotification->notifyPaidAppointment($appointment->fresh(['branch', 'doctor', 'patient', 'clinic']));
        } catch (\Throwable) {
        }
    }

    public function cancelExpiredPaymentAppointments(?int $clinicId = null, ?int $appointmentId = null): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('appointments', 'payment_method')) {
            return 0;
        }

        $now = Carbon::now();
        $expiredAppointments = Appointment::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->when($appointmentId, fn ($q) => $q->whereKey($appointmentId))
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($query) {
                $query->whereIn('payment_method', ['online_paymob', 'card', 'wallet', 'paymob_card', 'paymob_wallet', 'paymob_cash', self::PAYMENT_METHOD_NOT_CHOSEN])
                    ->orWhere('payment_method', 'like', 'moyasar_%');
            })
            ->where('payment_status', 'pending')
            ->whereNotNull('payment_deadline_at')
            ->where('payment_deadline_at', '<', $now)
            ->get();

        $count = 0;
        foreach ($expiredAppointments as $apt) {
            // The patient picked a time but never chose how to pay: free the slot quietly.
            // Not counted as an unpaid booking (no "مهلة السداد" reason).
            if ($apt->payment_method === self::PAYMENT_METHOD_NOT_CHOSEN) {
                $apt->update([
                    'status' => 'cancelled',
                    'payment_status' => 'unpaid',
                    'cancellation_reason' => 'تم إلغاء الحجز تلقائياً لعدم اختيار طريقة الدفع خلال المهلة.',
                ]);
                $this->releaseReservation($apt);
                $this->recordTransition($apt, 'pending', 'cancelled', null, 'payment.method_not_chosen');
                $count++;

                continue;
            }

            // A patient can pay while our callback is lost (wrong callback URL, outage).
            // Ask Paymob first so a charged patient never loses their booking.
            if (! $this->paymobAllowsExpiryCancellation($apt)) {
                continue;
            }

            $setting = ClinicAppointmentSetting::where('clinic_id', $apt->clinic_id)->first();
            $hours = (int) ($setting?->payment_timeout_hours ?? 10);

            // Stored, and matched later by its "مهلة السداد" wording, so it stays in Arabic.
            $reason = "تم إلغاء الحجز لتجاوز مهلة السداد المحددة ({$hours} ساعات) دون إتمام عملية الدفع. يرجى مراجعة المواعيد المتاحة لإعادة الحجز.";

            $apt->update([
                'status' => 'rejected',
                'payment_status' => 'unpaid',
                'rejection_reason' => $reason,
            ]);
            $this->releaseReservation($apt);
            $this->recordTransition($apt, 'pending', 'rejected', null, 'payment.expired');

            try {
                $this->pushNotification->notifyAppointmentRejected(
                    $apt->fresh(['branch', 'doctor', 'patient', 'clinic']),
                    $reason
                );
            } catch (\Throwable) {
            }

            $count++;
        }

        return $count;
    }

    /**
     * Decide whether an expired online booking may be cancelled. Every pending Paymob
     * attempt is checked with Paymob first: a captured payment settles the booking, a
     * definite failure (or no attempt at all) allows the cancellation, and anything
     * unclear keeps the booking for a short grace period.
     */
    private function paymobAllowsExpiryCancellation(Appointment $appointment): bool
    {
        $attempts = Payment::withoutGlobalScopes()
            ->where('clinic_id', $appointment->clinic_id)
            ->where('appointment_id', $appointment->id)
            ->where('gateway_name', 'paymob')
            ->where('status', PaymentStateMachine::STATUS_PENDING)
            ->whereNotNull('attempt_reference')
            ->orderByDesc('id')
            ->get();

        if ($attempts->isEmpty()) {
            return true;
        }

        // Same lock as payment initiation, so a patient paying right now isn't raced.
        $lock = Cache::lock('appointment-payment-init:'.(int) $appointment->clinic_id.':'.(int) $appointment->id, 60);
        if (! $lock->get()) {
            return false;
        }

        try {
            $doctor = $appointment->clinic_staff_id
                ? ClinicStaff::withoutGlobalScopes()
                    ->whereKey($appointment->clinic_staff_id)
                    ->where('clinic_id', $appointment->clinic_id)
                    ->where('staff_type', 'doctor')
                    ->first()
                : null;

            foreach ($attempts as $attempt) {
                $outcome = 'unresolved';
                $inquiryDue = Cache::add(
                    'payment-expiry-inquiry:'.(int) $attempt->clinic_id.':'.(int) $attempt->id,
                    true,
                    self::PAYMENT_EXPIRY_INQUIRY_INTERVAL_SECONDS
                );

                try {
                    $gateway = $doctor && $inquiryDue
                        ? app(PaymentManager::class)->forDoctor($doctor, $this->gatewayNameForPaymentMethod((string) $attempt->payment_method))
                        : null;
                    $fingerprint = $gateway instanceof PaymobGateway
                        ? $gateway->doctorCheckoutFingerprint((string) $attempt->payment_method)
                        : null;

                    if ($gateway instanceof PaymobGateway && is_string($fingerprint) && $fingerprint !== '') {
                        $outcome = $this->reconcileUnknownPaymobAttempt(
                            $gateway,
                            $attempt,
                            $appointment,
                            $fingerprint,
                            (string) $attempt->currency,
                        );
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Paymob check before payment-expiry cancellation failed.', [
                        'exception' => get_class($e),
                        'appointment_id' => $appointment->id,
                        'clinic_id' => $appointment->clinic_id,
                    ]);
                }

                if ($outcome === 'failed') {
                    continue;
                }

                if (in_array($outcome, ['processed', 'duplicate_ignored'], true)) {
                    return false;
                }

                // No clear answer (Paymob unreachable, no transaction yet, or a mismatch to
                // review). Hold the slot for a short grace period; after that cancel as
                // before. A capture that arrives later is kept for financial review.
                $graceEnds = $appointment->payment_deadline_at?->copy()->addMinutes(self::PAYMENT_EXPIRY_UNRESOLVED_GRACE_MINUTES);
                if ($inquiryDue) {
                    \Illuminate\Support\Facades\Log::warning('Paymob outcome unclear for an expired booking.', [
                        'appointment_id' => $appointment->id,
                        'clinic_id' => $appointment->clinic_id,
                        'payment_id' => $attempt->id,
                        'outcome' => $outcome,
                        'cancelling' => ! ($graceEnds && Carbon::now()->lessThan($graceEnds)),
                    ]);
                }

                if ($graceEnds && Carbon::now()->lessThan($graceEnds)) {
                    return false;
                }
            }

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * إرسال تنبيهات للمرضى قبل انتهاء مهلة سداد الحجز بساعتين.
     */
    public function sendPaymentDeadlineReminders(?int $clinicId = null): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('appointments', 'payment_method')) {
            return 0;
        }

        $now = Carbon::now();
        $twoHoursFromNow = Carbon::now()->addHours(2);

        $pendingAppointments = Appointment::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($query) {
                $query->whereIn('payment_method', ['online_paymob', 'card', 'wallet', 'paymob_card', 'paymob_wallet', 'paymob_cash'])
                    ->orWhere('payment_method', 'like', 'moyasar_%');
            })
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
                // notifyPaymentDeadlineReminder() also saves the in-app card.
            } catch (\Throwable) {
            }

            $count++;
        }

        return $count;
    }

    /**
     * Send smart attendance reminders for upcoming confirmed appointments.
     * Dispatches 24-hour ahead and 2-hour ahead reminders to reduce no-show rate.
     */
    public function sendUpcomingAppointmentReminders(?int $clinicId = null): array
    {
        $now = Carbon::now();
        $tomorrowDate = Carbon::today()->addDay()->format('Y-m-d');
        $todayDate = Carbon::today()->format('Y-m-d');

        $sent24hCount = 0;
        $sent2hCount = 0;

        // 1. 24-Hours Ahead Reminder (For appointments tomorrow)
        if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'attendance_reminder_24h_sent_at')) {
            $appointmentsTomorrow = Appointment::withoutGlobalScopes()
                ->with(['branch', 'doctor', 'patient', 'clinic'])
                ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                ->where('status', 'confirmed')
                ->where('appointment_date', $tomorrowDate)
                ->whereNull('attendance_reminder_24h_sent_at')
                ->get();

            foreach ($appointmentsTomorrow as $apt) {
                $apt->update(['attendance_reminder_24h_sent_at' => $now]);

                try {
                    $this->pushNotification->notifyUpcomingAppointmentReminder($apt, 24);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('[AttendanceReminder] 24h push failed:', ['id' => $apt->id, 'error' => $e->getMessage()]);
                }

                $sent24hCount++;
            }
        }

        // 2. 2-Hours Ahead Reminder (For appointments today within 45 to 180 minutes)
        if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'attendance_reminder_2h_sent_at')) {
            $maxTimeStr = $now->copy()->addMinutes(180)->format('H:i:s');
            $minTimeStr = $now->copy()->addMinutes(45)->format('H:i:s');

            $appointmentsToday = Appointment::withoutGlobalScopes()
                ->with(['branch', 'doctor', 'patient', 'clinic'])
                ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                ->where('status', 'confirmed')
                ->where('appointment_date', $todayDate)
                ->when(
                    $maxTimeStr >= $minTimeStr,
                    fn ($q) => $q->whereBetween('start_time', [$minTimeStr, $maxTimeStr]),
                    fn ($q) => $q->where('start_time', '>=', $minTimeStr),
                )
                ->whereNull('attendance_reminder_2h_sent_at')
                // Online consultations get their same-day reminder in the morning (below).
                ->where(fn ($q) => $q->whereNull('consultation_type')->orWhere('consultation_type', '!=', 'video_call'))
                ->get();

            // An online consultation's same-day reminder goes out in the morning (from 8 am),
            // or right away for one booked later that day, as long as its time hasn't passed.
            if ($now->hour >= 8) {
                $onlineToday = Appointment::withoutGlobalScopes()
                    ->with(['branch', 'doctor', 'patient', 'clinic'])
                    ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                    ->where('status', 'confirmed')
                    ->where('consultation_type', 'video_call')
                    ->where('appointment_date', $todayDate)
                    ->where('start_time', '>', $now->format('H:i:s'))
                    ->whereNull('attendance_reminder_2h_sent_at')
                    ->get();
                $appointmentsToday = $appointmentsToday->concat($onlineToday);
            }

            foreach ($appointmentsToday as $apt) {
                $apt->update(['attendance_reminder_2h_sent_at' => $now]);

                try {
                    $this->pushNotification->notifyUpcomingAppointmentReminder($apt, 2);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('[AttendanceReminder] 2h push failed:', ['id' => $apt->id, 'error' => $e->getMessage()]);
                }

                $sent2hCount++;
            }
        }

        return [
            'reminders_24h_sent' => $sent24hCount,
            'reminders_2h_sent' => $sent2hCount,
            'total_sent' => $sent24hCount + $sent2hCount,
        ];
    }

    /**
     * Patient confirms they will attend the scheduled appointment.
     */
    public function confirmPatientAttendance(int $appointmentId, $actingUser): array
    {
        $appointment = Appointment::with(['branch', 'doctor', 'patient'])->find($appointmentId);

        if (! $appointment) {
            return $this->error(404, __('الموعد المحدد غير موجود.'));
        }

        if (! $this->canActOnAppointment($appointment, $actingUser)) {
            return $this->error(403, __('غير مصرح لك بتأكيد حضور هذا الموعد.'));
        }

        if (in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
            return $this->error(400, __('لا يمكن تأكيد الحضور لموعد بهذه الحالة.'));
        }

        $now = Carbon::now();
        if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'confirmed_by_patient_at')) {
            $appointment->update([
                'confirmed_by_patient_at' => $now,
            ]);
        }

        $this->recordTransition($appointment, $appointment->status, $appointment->status, $actingUser, 'patient.confirmed_attendance');

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم تأكيد حضورك لموعد الكشف بنجاح، نتطلع لزيارتكم الكريمة!'),
            'data' => [
                'appointment_id' => $appointment->id,
                'confirmed_by_patient_at' => $now->toDateTimeString(),
            ],
        ];
    }

    /**
     * Aggregate cancellation statistics and reasons for clinic analytics and reports.
     */
    public function getCancellationAnalytics(?int $clinicId = null, ?string $from = null, ?string $to = null): array
    {
        $query = Appointment::withoutGlobalScopes()
            ->where('status', 'cancelled')
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId));

        if ($from) {
            $query->where('appointment_date', '>=', \App\Support\DayValue::of($from));
        }
        if ($to) {
            $query->where('appointment_date', '<=', \App\Support\DayValue::of($to));
        }

        $totalCancelled = (clone $query)->count();

        $categories = [
            'emergency' => ['label' => __('ظرف طارئ غير متوقع'), 'count' => 0, 'percentage' => 0.0],
            'schedule_conflict' => ['label' => __('تعارض مواعيد ورغبة في تغيير التاريخ'), 'count' => 0, 'percentage' => 0.0],
            'health_improved' => ['label' => __('تحسن الحالة الصحية بفضل الله'), 'count' => 0, 'percentage' => 0.0],
            'financial' => ['label' => __('ظروف مادية أو تكلفة الكشف'), 'count' => 0, 'percentage' => 0.0],
            'distance_traffic' => ['label' => __('صعوبة في المواصلات أو بعد المسافة'), 'count' => 0, 'percentage' => 0.0],
            'other' => ['label' => __('أسباب أخرى'), 'count' => 0, 'percentage' => 0.0],
            'unspecified' => ['label' => __('غير محدد'), 'count' => 0, 'percentage' => 0.0],
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('appointments', 'cancellation_category')) {
            $counts = (clone $query)
                ->selectRaw('COALESCE(cancellation_category, "unspecified") as category, count(*) as total')
                ->groupBy('category')
                ->pluck('total', 'category')
                ->toArray();

            foreach ($counts as $cat => $count) {
                $key = array_key_exists($cat, $categories) ? $cat : 'other';
                $categories[$key]['count'] += (int) $count;
            }
        } else {
            $categories['unspecified']['count'] = $totalCancelled;
        }

        if ($totalCancelled > 0) {
            foreach ($categories as $catKey => &$data) {
                $data['percentage'] = round(($data['count'] / $totalCancelled) * 100, 1);
            }
            unset($data);
        }

        $recentCancellations = (clone $query)
            ->with(['patient', 'doctor', 'branch'])
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(function ($apt) {
                return [
                    'id' => $apt->id,
                    'booking_code' => $apt->booking_code,
                    'patient_name' => $apt->patient?->name ?? __('مريض'),
                    'doctor_name' => $apt->doctor?->name ?? __('طبيب العيادة'),
                    'appointment_date' => is_string($apt->appointment_date) ? $apt->appointment_date : $apt->appointment_date?->format('Y-m-d'),
                    'cancellation_category' => $apt->cancellation_category ?? 'unspecified',
                    'cancellation_reason' => $apt->cancellation_reason ?? $apt->rejection_reason ?? __('تم الإلغاء'),
                    'cancelled_at' => $apt->cancelled_at ? $apt->cancelled_at->toDateTimeString() : $apt->updated_at?->toDateTimeString(),
                ];
            })
            ->toArray();

        return [
            'total_cancelled' => $totalCancelled,
            'categories' => $categories,
            'recent_cancellations' => $recentCancellations,
        ];
    }

    /**
     * Record an authoritative cash collection by same-clinic staff.
     * The amount is derived from the appointment and is never accepted from
     * the client. The operation is idempotent under a row lock.
     */
    public function markPaidCash(int $appointmentId, $actingUser): array
    {
        if (! $actingUser instanceof ClinicStaff) {
            return $this->error(403, __('هذا الإجراء متاح للطاقم الطبي فقط.'));
        }

        try {
            return DB::transaction(function () use ($appointmentId, $actingUser): array {
                $appointment = Appointment::withoutGlobalScopes()
                    ->with('service')
                    ->where('id', $appointmentId)
                    ->where('clinic_id', $actingUser->clinic_id)
                    ->lockForUpdate()
                    ->first();

                if (! $appointment) {
                    return $this->error(404, __('الموعد المحدد غير موجود.'));
                }

                // A finished visit can still be paid at reception (the patient pays on the way out);
                // a cancelled, rejected or no-show booking cannot.
                if (in_array($appointment->status, ['cancelled', 'rejected', 'no_show'], true)) {
                    return $this->error(409, __('لا يمكن تحصيل موعد مغلق أو ملغى.'));
                }

                $existing = Payment::withoutGlobalScopes()
                    ->where('clinic_id', $appointment->clinic_id)
                    ->where('appointment_id', $appointment->id)
                    ->where('gateway_name', 'cash')
                    ->where('status', 'paid')
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                if ($existing) {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'message' => __('تم تسجيل التحصيل النقدي مسبقاً.'),
                        'data' => $appointment->fresh(['service']),
                    ];
                }

                $recordedPaidAmount = (float) ($appointment->paid_amount ?? 0.0);
                $isPreviouslySettled = in_array($appointment->payment_status, ['paid', 'partial_paid'], true);
                $paidAmount = $isPreviouslySettled ? $recordedPaidAmount : 0.0;
                // What the patient owes: the follow-up fee or service price, less any coupon.
                $totalAmount = max(0.0, $this->bookingPrice($appointment) - (float) ($appointment->coupon_discount ?? 0));
                $remainingAmount = $appointment->remaining_amount !== null
                    ? (float) $appointment->remaining_amount
                    : max(0.0, $totalAmount - $paidAmount);
                $amountDue = $remainingAmount > 0.0
                    ? $remainingAmount
                    : ($isPreviouslySettled ? max(0.0, $totalAmount - $paidAmount) : $totalAmount);

                if ($amountDue <= 0.0 && $appointment->payment_status === 'paid') {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'message' => __('الموعد مسدد بالفعل.'),
                        'data' => $appointment->fresh(['service']),
                    ];
                }

                if ($amountDue <= 0.0) {
                    return $this->error(422, __('لا يوجد مبلغ مستحق للتحصيل.'));
                }

                // A deposit already paid online keeps its online method, so a later cancellation
                // still refunds that deposit through Paymob; only an all-cash booking becomes cash.
                $appointment->update([
                    'payment_status' => 'paid',
                    'payment_method' => $paidAmount > 0.0 ? $appointment->payment_method : 'cash',
                    'paid_amount' => round($paidAmount + $amountDue, 2),
                    'remaining_amount' => 0.0,
                    'payment_deadline_at' => null,
                ]);

                Payment::create([
                    'clinic_id' => $appointment->clinic_id,
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'amount' => round($amountDue, 2),
                    'currency' => 'EGP',
                    'payment_method' => 'cash',
                    'gateway_name' => 'cash',
                    'status' => 'paid',
                    'paid_at' => now(),
                    'collected_by' => $actingUser->id,
                ]);

                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => __('تم تسجيل التحصيل نقداً بنجاح.'),
                    'data' => $appointment->fresh(['service']),
                ];
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Cash collection failed', [
                'appointment_id' => $appointmentId,
                'clinic_id' => $actingUser->clinic_id,
                'exception' => get_class($e),
            ]);

            return $this->error(500, __('تعذر تسجيل التحصيل النقدي.'));
        }
    }

    /**
     * Refund an appointment payment (via Paymob gateway for online cards or cash at the clinic).
     */
    public function refundAppointment(int $appointmentId, $actingUser, ?string $refundType = 'gateway', ?string $reason = null): array
    {
        $preCheck = DB::transaction(function () use ($appointmentId, $actingUser) {
            $appointment = Appointment::with(['branch', 'doctor', 'patient'])
                ->whereKey($appointmentId)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return ['error' => $this->error(404, __('الموعد المحدد غير موجود.'))];
            }

            if (! $actingUser instanceof ClinicStaff || (int) $appointment->clinic_id !== (int) $actingUser->clinic_id) {
                return ['error' => $this->error(403, __('الموعد لا يتبع لعيادتك أو هذا الإجراء متاح للطاقم الطبي فقط.'))];
            }

            if ($appointment->status === 'completed') {
                return ['error' => $this->error(422, __('لا يمكن إلغاء أو استرداد موعد مكتمل بالفعل.'))];
            }

            if ($appointment->payment_status === 'refunded') {
                return ['error' => $this->error(422, __('تم استرداد هذا الموعد مسبقاً.'))];
            }

            if (! in_array($appointment->payment_status, ['paid', 'partial_paid'], true)) {
                return ['error' => $this->error(400, __('لا يمكن استرداد موعد لم يتم سداده.'))];
            }

            $paidAmount = (float) $appointment->paid_amount;
            if ($paidAmount <= 0.0) {
                return ['error' => $this->error(400, __('المبلغ المسدد يساوي صفر.'))];
            }

            $isOnline = $this->isOnlinePaymentMethod($appointment->payment_method);
            $paymentId = null;

            if ($isOnline) {
                $payment = Payment::where('appointment_id', $appointment->id)
                    ->whereIn('status', ['paid', 'partially_refunded', \Modules\Payment\Services\PaymentStateMachine::STATUS_REFUND_VERIFYING])
                    ->whereNotNull('transaction_id')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $payment || empty($payment->transaction_id)) {
                    return ['error' => $this->error(422, __('تعذر العثور على رقم المعاملة البنكية للاسترداد عبر بوابة الدفع.'))];
                }

                $paymentId = (int) $payment->id;
            }

            return [
                'error' => null,
                'appointment_id' => (int) $appointment->id,
                'clinic_id' => (int) $appointment->clinic_id,
                'payment_method' => $appointment->payment_method,
                'paid_amount' => $paidAmount,
                'is_online' => $isOnline,
                'payment_id' => $paymentId,
            ];
        });

        if ($preCheck['error'] !== null) {
            return $preCheck['error'];
        }

        $isOnline = (bool) $preCheck['is_online'];
        $paidAmount = (float) $preCheck['paid_amount'];

        if ($isOnline) {
            $refundResult = $this->refundOnlinePayments(
                Appointment::findOrFail((int) $preCheck['appointment_id']),
                $paidAmount,
                $reason ?: __('تم استرداد المبلغ وإلغاء الموعد.'),
                'appointment_refund',
                $actingUser instanceof \Illuminate\Database\Eloquent\Model ? $actingUser : null
            );

            if (! ($refundResult['success'] ?? false)) {
                return $this->error(
                    (int) ($refundResult['status_code'] ?? 422),
                    $refundResult['message'] ?? __('فشلت عملية الاسترداد عبر بوابة الدفع.')
                );
            }
        }
        $cashToReturn = $isOnline ? (float) ($refundResult['cash_to_return'] ?? 0) : 0.0;

        return DB::transaction(function () use ($appointmentId, $actingUser, $reason, $isOnline, $paidAmount, $cashToReturn) {
            $appointment = Appointment::with(['branch', 'doctor', 'patient'])
                ->whereKey($appointmentId)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                return $this->error(404, __('الموعد المحدد غير موجود.'));
            }

            $fromStatus = $appointment->status;
            $appointment->update([
                'payment_status' => 'refunded',
                'status' => 'cancelled',
                'rejection_reason' => $reason ?: __('تم استرداد المبلغ وإلغاء الموعد.'),
            ]);
            $this->releaseReservation($appointment);
            $this->recordTransition($appointment, $fromStatus, 'cancelled', $actingUser, $reason ?: 'appointment.refunded');

            $methodLabel = $isOnline
                ? __('عبر بوابة الدفع مباشرة إلى بطاقة المريض البنكية')
                : __('نقداً في العيادة');

            return [
                'success' => true,
                'status_code' => 200,
                'message' => $cashToReturn > 0
                    ? __('تم استرداد :online ج.م عبر بوابة الدفع وإلغاء الموعد، والباقي :cash ج.م يترد للمريض نقداً من الاستقبال.', ['online' => round($paidAmount - $cashToReturn, 2), 'cash' => $cashToReturn])
                    : __('تم استرداد المبلغ (:paid_amount ج.م) :method_label بنجاح وإلغاء الموعد.', ['paid_amount' => $paidAmount, 'method_label' => $methodLabel]),
                'data' => [
                    'appointment_id' => $appointment->id,
                    'refunded_amount' => $paidAmount,
                    'refund_type' => $isOnline ? 'gateway' : 'cash',
                    'cash_to_return' => $cashToReturn,
                    'payment_method' => $appointment->payment_method,
                ],
            ];
        });
    }

    /**
     * Request an online refund via the two-phase persistent refund service.
     *
     * @return array{success: bool, outcome_unknown?: bool, message?: string}
     */
    /**
     * Money back when the clinic cancels a paid booking (a whole day cancelled, or an
     * emergency closure): online payments are refunded through the gateway, cash is
     * left to the front desk. Returns the new payment status and a note for the reason.
     *
     * @return array{0: string|null, 1: string}
     */
    public function refundForClinicCancellation(Appointment $appointment, string $reason): array
    {
        if (! in_array($appointment->payment_status, ['paid', 'partial_paid'], true) || (float) $appointment->paid_amount <= 0) {
            return [$appointment->payment_status, ''];
        }
        if (! $this->isOnlinePaymentMethod($appointment->payment_method)) {
            return [$appointment->payment_status, ' يجب رد المبلغ نقداً من استقبال العيادة.'];
        }

        $refundResult = $this->attemptOnlineRefund($appointment, (float) $appointment->paid_amount, $reason);

        if ($refundResult['success'] && (float) ($refundResult['cash_to_return'] ?? 0) > 0) {
            return ['refunded', ' تم رد '.$refundResult['online_refunded'].' ج.م إلكترونياً، والباقي '.$refundResult['cash_to_return'].' ج.م يترد نقداً من استقبال العيادة.'];
        }

        return $refundResult['success']
            ? ['refunded', ' تم رد المبلغ المسدد إلكترونياً.']
            : [$appointment->payment_status, ' تعذر رد المبلغ إلكترونياً وسيتم مراجعته من إدارة العيادة.'];
    }

    private function attemptOnlineRefund(Appointment $appointment, float $amount, string $reason): array
    {
        if ($amount <= 0) {
            return ['success' => false, 'message' => __('لا يوجد مبلغ صالح للاسترداد.')];
        }

        return $this->refundOnlinePayments($appointment, $amount, $reason, 'appointment_cancel_reject');
    }

    /**
     * Refund up to $amount across every captured online payment of the booking,
     * newest first. A booking moved to a pricier service has two: the original
     * payment and the difference, and each can only refund its own amount.
     *
     * @return array{success: bool, outcome_unknown?: bool, message?: string}
     */
    private function refundOnlinePayments(Appointment $appointment, float $amount, string $reason, string $contextType, ?\Illuminate\Database\Eloquent\Model $initiatedBy = null): array
    {
        $payments = Payment::where('appointment_id', $appointment->id)
            ->whereIn('status', ['paid', 'completed', 'success', 'partially_refunded', \Modules\Payment\Services\PaymentStateMachine::STATUS_REFUND_VERIFYING])
            ->whereNotNull('transaction_id')
            ->orderByDesc('id')
            ->get();

        if ($payments->isEmpty()) {
            return ['success' => false, 'message' => __('لا توجد معاملة إلكترونية قابلة للاسترداد.')];
        }

        // Only what was paid online goes back through the gateway. A booking paid partly online
        // and partly in cash at the desk: the cash part is returned by the front desk.
        $onlineRefundable = round((float) $payments->sum(fn ($p) => max(0, (float) $p->amount - (float) ($p->refunded_amount ?? 0))), 2);
        $cashLeft = round(max(0, $amount - $onlineRefundable), 2);
        $left = round(min($amount, $onlineRefundable), 2);
        foreach ($payments as $payment) {
            if ($left <= 0) {
                break;
            }

            $refundable = round((float) $payment->amount - (float) ($payment->refunded_amount ?? 0), 2);
            $part = min($left, $refundable);
            if ($part <= 0) {
                continue;
            }

            $result = app(\Modules\Payment\Services\PaymobRefundService::class)->executeRefund(
                paymentId: (int) $payment->id,
                clinicId: (int) $appointment->clinic_id,
                amount: $part,
                reason: $reason,
                contextType: $contextType,
                initiatedBy: $initiatedBy,
                requireAppointment: true
            );

            if (! ($result['success'] ?? false)) {
                return [
                    'success' => false,
                    'outcome_unknown' => $result['outcome_unknown'] ?? false,
                    'status_code' => $result['status_code'] ?? 422,
                    'message' => $result['message'] ?? __('تعذر الاتصال ببوابة الدفع لتنفيذ الاسترداد.'),
                ];
            }

            $left = round($left - $part, 2);
        }

        return $left <= 0
            ? ['success' => true, 'online_refunded' => round(min($amount, $onlineRefundable), 2), 'cash_to_return' => $cashLeft]
            : ['success' => false, 'message' => __('تعذر استرداد كامل المبلغ؛ سيتم مراجعته من إدارة العيادة.')];
    }

    /**
     * Safely retrieve ClinicAppointmentSetting if table exists.
     */
    public function getClinicAppointmentSetting(?int $clinicId): ?ClinicAppointmentSetting
    {
        if (! $clinicId || ! \App\Support\TableCheck::exists('clinic_appointment_settings')) {
            return null;
        }

        try {
            return ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function isOnlinePaymentMethod(?string $method): bool
    {
        return in_array($method, ['online_paymob', 'card', 'wallet', 'paymob_card', 'paymob_wallet', 'paymob_cash'], true);
    }

    private function paymobChannelForMethod(?string $method): ?string
    {
        return match ($method) {
            'wallet', 'paymob_wallet' => 'wallet',
            'paymob_cash' => 'paymob_cash',
            'online_paymob', 'card', 'paymob_card' => 'card',
            default => null,
        };
    }

    private function gatewayNameForPaymentMethod(?string $method): string
    {
        return 'paymob';
    }

    /**
     * Build a standard error response array.
     */
    private function error(int $code, string $message, ?string $errorCode = null): array
    {
        return ['success' => false, 'status_code' => $code, 'error_code' => $errorCode ?: match ($code) {
            401 => 'AUTHENTICATION_REQUIRED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND', 409 => 'CONFLICT', 422 => 'VALIDATION_ERROR', default => 'REQUEST_FAILED',
        }, 'message' => $message, 'errors' => []];
    }

    /**
     * Per-process schema capability caches (keyed by connection + table) to avoid
     * querying information_schema while holding booking locks/transactions.
     *
     * @var array<string, bool>
     */
    private static array $schemaTableCache = [];

    /**
     * @var array<string, array<int, string>>
     */
    private static array $schemaColumnListingCache = [];

    public static function resetSchemaCache(): void
    {
        self::$schemaTableCache = [];
        self::$schemaColumnListingCache = [];
    }

    private function hasTableCached(string $table, ?string $connection = null): bool
    {
        $connName = $connection ?? (string) DB::getDefaultConnection();
        $key = $connName.':'.$table;

        if (! array_key_exists($key, self::$schemaTableCache)) {
            self::$schemaTableCache[$key] = \Illuminate\Support\Facades\Schema::connection($connection)->hasTable($table);
        }

        return self::$schemaTableCache[$key];
    }

    /**
     * @return array<int, string>
     */
    private function getColumnListingCached(string $table, ?string $connection = null): array
    {
        $connName = $connection ?? (string) DB::getDefaultConnection();
        $key = $connName.':'.$table;

        if (! array_key_exists($key, self::$schemaColumnListingCache)) {
            self::$schemaColumnListingCache[$key] = \Illuminate\Support\Facades\Schema::connection($connection)->getColumnListing($table);
        }

        return self::$schemaColumnListingCache[$key];
    }

    private function hasColumnCached(string $table, string $column, ?string $connection = null): bool
    {
        return in_array($column, $this->getColumnListingCached($table, $connection), true);
    }

    /**
     * Apply an index-friendly date equality filter on a DATE column.
     * Uses direct equality on MySQL/Postgres so B-tree indexes are used instead of
     * wrapping the column in DATE(...). On SQLite (tests), matches both Y-m-d and
     * Y-m-d 00:00:00 stored by Eloquent date casts.
     *
     * @template TQuery of \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private function applyDateFilter($query, string $column, string $date)
    {
        if ($query->getConnection()->getDriverName() === 'sqlite') {
            return $query->whereIn($column, [$date, $date.' 00:00:00']);
        }

        return $query->where($column, $date);
    }

    /**
     * Detect database deadlock, lock wait timeout, or slot reservation unique-key conflict.
     */
    private function isBookingConflictException(\Throwable $e): bool
    {
        if (! ($e instanceof \Illuminate\Database\QueryException)) {
            return false;
        }

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode() ?? '');
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $message = strtolower($e->getMessage());

        // MySQL/MariaDB Deadlock (1213), Lock wait timeout (1205), SQLSTATE 40001
        if ($sqlState === '40001' || in_array($driverCode, [1213, 1205], true)) {
            return true;
        }

        if (str_contains($message, 'deadlock') || str_contains($message, 'lock wait timeout') || str_contains($message, 'database is locked')) {
            return true;
        }

        // Unique constraint violation on slot_reservations
        if (($sqlState === '23000' || $driverCode === 1062) && str_contains($message, 'slot_reservations')) {
            return true;
        }

        return false;
    }

    private function releaseReservation(Appointment $appointment): void
    {
        if (! $this->hasTableCached('slot_reservations')) {
            return;
        }
        DB::table('slot_reservations')->where('appointment_id', $appointment->id)->delete();
    }

    private function recordTransition(Appointment $appointment, ?string $from, string $to, $actor, ?string $reason = null, ?array $oldSlot = null, ?array $newSlot = null): void
    {
        if (! $this->hasTableCached('appointment_histories')) {
            return;
        }
        try {
            AppointmentHistory::withoutGlobalScopes()->create([
                'clinic_id' => $appointment->clinic_id,
                'appointment_id' => $appointment->id,
                'from_status' => $from,
                'to_status' => $to,
                'actor_type' => $actor ? get_class($actor) : null,
                'actor_id' => $actor?->id,
                'reason' => $reason,
                'old_slot' => $oldSlot,
                'new_slot' => $newSlot,
            ]);
            app(ActivityLogService::class)->log((int) $appointment->clinic_id, $reason ?: 'appointment.status_transition', $reason ?: 'Appointment status changed', $appointment, $actor ? get_class($actor) : null, $actor?->id, 'passed', ['from_status' => $from, 'to_status' => $to]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
