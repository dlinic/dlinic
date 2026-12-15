<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Payment\Services\PaymobService;
use Modules\Notification\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Modules\VideoCall\Models\VideoCall;
use Modules\Appointment\Models\Appointment;

class VideoCallBookingService
{
    public function __construct(
        protected VideoCallScheduleService $scheduleService,
        protected ClinicVideoSettingsService $settingsService,
        protected WebRtcSignalingService $signalingService,
        protected PaymobService $paymobService,
        protected PushNotificationService $pushNotification
    ) {}

    /**
     * Calculate 3-hour payment deadline based on approval time (12 PM - 12 AM rule).
     *
     * Rule:
     * - If approved between 12:00 PM and 11:59:59 PM:
     *   Deadline = Approval Time + 3 hours
     * - If approved between 12:00 AM (midnight) and 11:59:59 AM:
     *   Timer waits until 12:00 PM noon of that day, then starts 3 hours (Deadline = 3:00 PM).
     */
    public function calculatePaymentDeadline(?Carbon $approvedAt = null): Carbon
    {
        $approvedAt = $approvedAt ? $approvedAt->copy() : Carbon::now();
        $hour = (int) $approvedAt->format('H');

        if ($hour >= 12) {
            return $approvedAt->addHours(3);
        } else {
            return $approvedAt->setHour(15)->setMinute(0)->setSecond(0);
        }
    }

    /**
     * Generate a unique, secure Room ID and Call Token for WebRTC.
     */
    public function generateRoomCredentials(): array
    {
        return [
            'room_id'    => 'room_' . Str::lower(Str::random(12)),
            'call_token' => Str::random(32),
        ];
    }

    public function createForAppointment(\Modules\Appointment\Models\Appointment $appointment, string $bookedByType = 'patient', ?int $bookedById = null): ?VideoCall
    {
        if ((string) $appointment->consultation_type !== 'video_call' || !$appointment->clinic_staff_id || !$appointment->patient_id) {
            return null;
        }

        $existing = VideoCall::where('appointment_id', $appointment->id)->first();
        if ($existing) {
            return $existing;
        }

        $settings = $this->settingsService->getSettings((int) $appointment->clinic_id);
        $callStatus = $appointment->status === 'pending'
            ? 'pending_approval'
            : (in_array((string) $appointment->payment_method, ['online_paymob', 'card', 'wallet'], true) && $appointment->payment_status !== 'paid'
                ? 'pending_payment'
                : 'confirmed');
        $creds = $this->generateRoomCredentials();

        return VideoCall::create([
            'appointment_id' => $appointment->id,
            'clinic_id' => $appointment->clinic_id,
            'clinic_staff_id' => $appointment->clinic_staff_id,
            'patient_id' => $appointment->patient_id,
            'patient_name' => $appointment->patient?->name,
            'patient_phone' => $appointment->patient?->phone,
            'booked_by_type' => $bookedByType,
            'booked_by_id' => $bookedById ?? $appointment->patient_id,
            'call_date' => $appointment->appointment_date,
            'start_time' => $appointment->start_time,
            'end_time' => $appointment->end_time,
            'room_id' => $creds['room_id'],
            'call_token' => $creds['call_token'],
            'status' => 'scheduled',
            'call_status' => $callStatus,
            'payment_status' => $appointment->payment_status === 'paid' ? 'paid' : 'unpaid',
            'refund_status' => 'none',
            'paid_amount' => (float) ($appointment->paid_amount ?? $settings->consultation_fee ?? 0),
        ]);
    }

    /**
     * 1. Patient requests a video call booking.
     */
    public function requestBooking(Patient $patient, array $data): array
    {
        $clinicId = (int) ($patient->clinic_id ?? $data['clinic_id'] ?? tenant_id() ?? 0);

        // Two patients tapping the same time at once: only one gets it.
        return $this->underClinicLock($clinicId, fn () => $this->requestBookingLocked($patient, $data));
    }

    private function requestBookingLocked(Patient $patient, array $data): array
    {
        $clinicId = (int) ($patient->clinic_id ?? $data['clinic_id'] ?? tenant_id() ?? 0);
        $clinicStaffId = isset($data['clinic_staff_id']) ? (int) $data['clinic_staff_id'] : null;
        $appointment = Appointment::with('patient')
            ->whereKey((int) $data['appointment_id'])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patient->id)
            ->first();

        if (!$appointment || !$appointment->clinic_staff_id) {
            return ['success' => false, 'message' => __('الموعد غير موجود أو غير مرتبط بهذا المريض والطبيب.'), 'status_code' => 422];
        }

        if (VideoCall::where('appointment_id', $appointment->id)->exists()) {
            return ['success' => false, 'message' => __('يوجد حجز فيديو مرتبط بهذا الموعد بالفعل.'), 'status_code' => 409];
        }

        $clinicStaffId = (int) $appointment->clinic_staff_id;

        if (!$clinicStaffId) {
            $doctor = ClinicStaff::where('clinic_id', $clinicId)
                ->whereRaw('LOWER(staff_type) = ?', ['doctor'])
                ->first();
            $clinicStaffId = $doctor?->id;
        }

        $date = is_string($appointment->appointment_date) ? $appointment->appointment_date : $appointment->appointment_date->format('Y-m-d');
        $startTime = (string) $appointment->start_time;
        $endTime = (string) $appointment->end_time;

        // Check feature enabled for clinic
        if (!$this->settingsService->isFeatureEnabled($clinicId)) {
            return [
                'success'     => false,
                'message'     => __('ميزة مكالمات الفيديو غير مفعلة في باقة هذه العيادة حالياً.'),
                'status_code' => 403,
            ];
        }

        // Lock & check slot availability (excluding this appointment)
        if (!$this->scheduleService->isSlotAvailable($clinicId, $clinicStaffId, $date, $startTime, $endTime, (int) $appointment->id)) {
            return [
                'success'     => false,
                'message'     => __('الموعد المختار غير متاح أو محجوز حالياً.'),
                'status_code' => 422,
            ];
        }

        $settings = $this->settingsService->getSettings($clinicId);
        $isAutoConfirm = ($settings->booking_mode === 'auto_confirm');

        $initialStatus = $isAutoConfirm ? 'pending_payment' : 'pending_approval';
        $deadline      = $isAutoConfirm ? $this->calculatePaymentDeadline(Carbon::now()) : null;
        $creds         = $this->generateRoomCredentials();

        $videoCall = VideoCall::create([
            'appointment_id' => $appointment->id,
            'clinic_id'           => $clinicId,
            'clinic_staff_id'     => $clinicStaffId,
            'patient_id'          => $patient->id,
            'patient_name'        => $patient->name,
            'patient_phone'       => $patient->phone,
            'booked_by_type'      => 'patient',
            'booked_by_id'        => $patient->id,
            'call_date'           => $date,
            'start_time'          => $startTime,
            'end_time'            => $endTime,
            'room_id'             => $creds['room_id'],
            'call_token'          => $creds['call_token'],
            'status'              => 'scheduled',
            'call_status'         => $initialStatus,
            'payment_status'      => 'unpaid',
            'refund_status'       => 'none',
            'paid_amount'         => $settings->consultation_fee,
            'payment_deadline_at' => $deadline,
        ]);

        if ($isAutoConfirm) {
            $this->pushNotification->notifyVideoCallApproved($videoCall);
        } else {
            $this->pushNotification->notifyVideoCallRequested($videoCall);
        }

        return [
            'success'     => true,
            'message'     => $isAutoConfirm
                ? __('تم حجز الموعد وتأكيده مبدئياً. يرجى إتمام السداد لتفعيل مكالمة الفيديو.')
                : __('تم إرسال طلب الحجز بنجاح وهو بانتظار موافقة الطبيب/العيادة.'),
            'status_code' => 201,
            'data'        => $videoCall,
        ];
    }

    /**
     * 2. Doctor / Staff approves a pending request.
     */
    public function approveBooking(int $videoCallId, ClinicStaff $actingStaff): array
    {
        $videoCall = VideoCall::where('id', $videoCallId)
            ->where('clinic_id', $actingStaff->clinic_id)
            ->first();

        if (!$videoCall) {
            return ['success' => false, 'message' => __('طلب المكالمة غير موجود.'), 'status_code' => 404];
        }

        if ($videoCall->call_status !== 'pending_approval') {
            return ['success' => false, 'message' => __('لا يمكن قبول هذا الطلب لأنه ليس في حالة قيد الموافقة.'), 'status_code' => 422];
        }

        $deadline = $this->calculatePaymentDeadline(Carbon::now());

        $videoCall->update([
            'call_status'         => 'pending_payment',
            'payment_deadline_at' => $deadline,
        ]);

        $this->pushNotification->notifyVideoCallApproved($videoCall);

        return [
            'success'     => true,
            'message'     => __('تمت الموافقة على طلب الحجز وتحديد مهلة السداد للمريض (3 ساعات).'),
            'status_code' => 200,
            'data'        => $videoCall,
        ];
    }

    /**
     * 3. Doctor / Staff rejects a request with reason.
     */
    public function rejectBooking(int $videoCallId, ClinicStaff $actingStaff, string $rejectionReason): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($videoCallId, $actingStaff, $rejectionReason) {
            $videoCall = VideoCall::where('id', $videoCallId)
                ->where('clinic_id', $actingStaff->clinic_id)
                ->lockForUpdate()
                ->first();

            if (!$videoCall) {
                return ['success' => false, 'message' => __('طلب المكالمة غير موجود.'), 'status_code' => 404];
            }

            if (in_array((string) $videoCall->call_status, ['completed', 'cancelled', 'rejected'], true)
                || $videoCall->ended_at !== null) {
                return ['success' => false, 'message' => __('لا يمكن رفض موعد مكتمل أو ملغي بالفعل.'), 'status_code' => 422];
            }

            if (empty(trim($rejectionReason))) {
                return ['success' => false, 'message' => __('يجب توضيح سبب رفض الموعد للمريض.'), 'status_code' => 422];
            }

            $videoCall->update([
                'call_status'      => 'rejected',
                'rejection_reason' => $rejectionReason,
            ]);

            if ($videoCall->appointment_id) {
                $appointment = $videoCall->appointment ?? Appointment::find($videoCall->appointment_id);
                if ($appointment && ! in_array((string) $appointment->status, ['completed', 'rejected'], true)) {
                    $appointment->update(['status' => 'rejected']);
                }
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($videoCall, $rejectionReason) {
                $this->pushNotification->notifyVideoCallRejected($videoCall, $rejectionReason);
            });

            return [
                'success'     => true,
                'message'     => __('تم رفض طلب الموعد وإبلاغ المريض بالسبب بنجاح.'),
                'status_code' => 200,
                'data'        => $videoCall,
            ];
        });
    }

    /**
     * 4. Doctor / Staff reschedules an appointment.
     */
    public function rescheduleByStaff(
        int $videoCallId,
        ClinicStaff $actingStaff,
        string $newDate,
        string $newStartTime,
        ?string $newEndTime = null
    ): array {
        return $this->underClinicLock((int) $actingStaff->clinic_id, function () use ($videoCallId, $actingStaff, $newDate, $newStartTime, $newEndTime) {
            $videoCall = VideoCall::where('id', $videoCallId)
                ->where('clinic_id', $actingStaff->clinic_id)
                ->lockForUpdate()
                ->first();

            if (!$videoCall) {
                return ['success' => false, 'message' => __('طلب المكالمة غير موجود.'), 'status_code' => 404];
            }

            if (in_array((string) $videoCall->call_status, ['completed', 'cancelled', 'rejected'], true)
                || in_array((string) $videoCall->status, ['ended', 'ongoing'], true)
                || $videoCall->ended_at !== null) {
                return ['success' => false, 'message' => __('لا يمكن إعادة جدولة مكالمة استشارة منتهية أو ملغاة.'), 'status_code' => 422];
            }

            $formattedStart = date('H:i:s', strtotime($newStartTime));
            $formattedEnd   = $newEndTime ? date('H:i:s', strtotime($newEndTime)) : date('H:i:s', strtotime($newStartTime . ' +30 minutes'));

            if (!$this->scheduleService->isSlotAvailable($videoCall->clinic_id, $videoCall->clinic_staff_id, $newDate, $formattedStart, $formattedEnd, $videoCall->appointment_id ? (int) $videoCall->appointment_id : null)) {
                return ['success' => false, 'message' => __('الموعد المقترح الجديد غير متاح أو به تعارض.'), 'status_code' => 422];
            }

            $videoCall->update([
                'call_status'               => 'rescheduled',
                'rescheduled_to_date'       => $newDate,
                'rescheduled_to_start_time' => $formattedStart,
                'rescheduled_to_end_time'   => $formattedEnd,
                'rescheduled_by'            => 'staff',
            ]);

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($videoCall) {
                $this->pushNotification->notifyVideoCallRescheduled($videoCall);
            });

            return [
                'success'     => true,
                'message'     => __('تم اقتراح موعد بديل وإشعار المريض للرد عليه.'),
                'status_code' => 200,
                'data'        => $videoCall,
            ];
        });
    }

    /**
     * 5. Patient responds to rescheduled appointment.
     */
    public function respondToReschedule(int $videoCallId, Patient $patient, string $responseAction): array
    {
        if (! in_array($responseAction, ['accept', 'reject'], true)) {
            return ['success' => false, 'message' => __('إجراء غير معروف.'), 'status_code' => 422];
        }

        $clinicId = (int) (VideoCall::whereKey($videoCallId)->where('patient_id', $patient->id)->value('clinic_id') ?? 0);
        $notify = null;

        $result = $this->underClinicLock($clinicId, function () use ($videoCallId, $patient, $responseAction, &$notify) {
            $videoCall = VideoCall::where('id', $videoCallId)
                ->where('patient_id', $patient->id)
                ->lockForUpdate()
                ->first();

            if (!$videoCall || $videoCall->call_status !== 'rescheduled') {
                return ['success' => false, 'message' => __('لا يوجد طلب إعادة جدولة معلق لهذا الموعد.'), 'status_code' => 422];
            }

            $appointment = $videoCall->appointment_id
                ? Appointment::whereKey($videoCall->appointment_id)->lockForUpdate()->first()
                : null;

            if ($responseAction === 'accept') {
                $newDate = $videoCall->rescheduled_to_date instanceof \DateTimeInterface
                    ? $videoCall->rescheduled_to_date->format('Y-m-d')
                    : (string) $videoCall->rescheduled_to_date;
                $newStart = (string) $videoCall->rescheduled_to_start_time;
                $newEnd = (string) $videoCall->rescheduled_to_end_time;

                // The proposed time may have been taken since the clinic suggested it.
                if (! $this->scheduleService->isSlotAvailable((int) $videoCall->clinic_id, $videoCall->clinic_staff_id ? (int) $videoCall->clinic_staff_id : null, $newDate, $newStart, $newEnd, $appointment?->id)) {
                    return ['success' => false, 'message' => __('الموعد المقترح لم يعد متاحاً، برجاء التواصل مع العيادة لاختيار موعد آخر.'), 'status_code' => 409];
                }

                $videoCall->update([
                    'call_date'                 => $newDate,
                    'start_time'                => $newStart,
                    'end_time'                  => $newEnd,
                    'call_status'               => $videoCall->payment_status === 'paid' ? 'confirmed' : 'pending_payment',
                    'rescheduled_to_date'       => null,
                    'rescheduled_to_start_time' => null,
                    'rescheduled_to_end_time'   => null,
                    'rescheduled_by'            => null,
                ]);

                // The booking behind the call moves with it (and keeps its hold on the new time).
                if ($appointment && ! in_array((string) $appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true)) {
                    $appointment->update([
                        'appointment_date' => $newDate,
                        'start_time' => $newStart,
                        'end_time' => $newEnd,
                    ]);
                    if (\App\Support\TableCheck::exists('slot_reservations') && $appointment->clinic_staff_id) {
                        \Illuminate\Support\Facades\DB::table('slot_reservations')->where('appointment_id', $appointment->id)->delete();
                        $inserted = \Illuminate\Support\Facades\DB::table('slot_reservations')->insertOrIgnore([
                            'clinic_id' => $appointment->clinic_id, 'branch_id' => $appointment->branch_id,
                            'clinic_staff_id' => $appointment->clinic_staff_id, 'appointment_date' => $newDate,
                            'start_time' => date('H:i:s', strtotime($newStart)), 'appointment_id' => $appointment->id,
                            'state' => 'booked', 'created_at' => now(), 'updated_at' => now(),
                        ]);
                        if ((int) $inserted !== 1) {
                            throw new \Modules\Appointment\Exceptions\SlotReservationConflictException();
                        }
                    }
                }

                return ['success' => true, 'message' => __('تم قبول الموعد الجديد بنجاح.'), 'data' => $videoCall];
            }

            $hasRefund = ($videoCall->payment_status === 'paid');
            $videoCall->update([
                'call_status'         => 'cancelled',
                'cancellation_reason' => 'رفض المريض الموعد البديل المقترح من العيادة',
                'refund_status'       => $hasRefund ? 'pending' : 'none',
            ]);

            // The booking behind the call is cancelled too, and its time is freed.
            if ($appointment && ! in_array((string) $appointment->status, ['completed', 'cancelled', 'rejected'], true)) {
                $appointment->update([
                    'status' => 'cancelled',
                    'rejection_reason' => 'رفض المريض الموعد البديل المقترح من العيادة',
                ]);
                if (\App\Support\TableCheck::exists('slot_reservations')) {
                    \Illuminate\Support\Facades\DB::table('slot_reservations')->where('appointment_id', $appointment->id)->delete();
                }
            }

            $notify = [$videoCall, $hasRefund];

            return [
                'success' => true,
                'message' => $hasRefund
                    ? __('تم إلغاء الموعد وتسجيل طلب استرداد المبلغ المدفوع كمعلق.')
                    : __('تم إلغاء الموعد بنجاح.'),
                'data' => $videoCall,
            ];
        });

        if ($notify) {
            [$cancelledCall, $hasRefund] = $notify;
            $this->pushNotification->notifyVideoCallCancelled($cancelledCall, 'تم إلغاء الموعد بناءً على طلبك بعد تعذر التوافق على موعد بديل.', $hasRefund);
        }

        return $result;
    }

    /**
     * Video bookings of one clinic are written one at a time: two people taking the same time
     * at once cannot both get it. Returns a "try again" answer when the clinic is busy.
     */
    private function underClinicLock(int $clinicId, callable $work): array
    {
        try {
            return \Illuminate\Support\Facades\Cache::lock('video-call-booking:'.$clinicId, 15)
                ->block(5, fn () => \Illuminate\Support\Facades\DB::transaction($work));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return ['success' => false, 'message' => __('يوجد حجز آخر قيد التسجيل الآن، برجاء المحاولة بعد لحظات.'), 'status_code' => 409];
        } catch (\Modules\Appointment\Exceptions\SlotReservationConflictException) {
            return ['success' => false, 'message' => __('الموعد المقترح لم يعد متاحاً، برجاء التواصل مع العيادة لاختيار موعد آخر.'), 'status_code' => 409];
        }
    }

    /**
     * 6. Doctor / Staff directly books a video call for a patient (existing or new) with WebRTC room.
     */
    public function bookByStaff(ClinicStaff $actingStaff, array $data): array
    {
        return $this->underClinicLock((int) $actingStaff->clinic_id, fn () => $this->bookByStaffLocked($actingStaff, $data));
    }

    private function bookByStaffLocked(ClinicStaff $actingStaff, array $data): array
    {
        $clinicId = (int) $actingStaff->clinic_id;
        $doctorId = ($actingStaff->staff_type === 'doctor') ? $actingStaff->id : ($data['clinic_staff_id'] ?? null);

        if (!$doctorId) {
            $doctor = ClinicStaff::where('clinic_id', $clinicId)->whereRaw('LOWER(staff_type) = ?', ['doctor'])->first();
            $doctorId = $doctor?->id;
        }

        $appointment = Appointment::with('patient')
            ->whereKey((int) $data['appointment_id'])
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$appointment || !$appointment->patient_id || !$appointment->clinic_staff_id) {
            return ['success' => false, 'message' => __('الموعد المحدد غير موجود أو غير مكتمل.'), 'status_code' => 422];
        }

        if ((int) $appointment->clinic_staff_id !== (int) $doctorId) {
            return ['success' => false, 'message' => __('الطبيب المحدد لا يطابق طبيب الموعد.'), 'status_code' => 422];
        }

        if (VideoCall::where('appointment_id', $appointment->id)->exists()) {
            return ['success' => false, 'message' => __('يوجد حجز فيديو مرتبط بهذا الموعد بالفعل.'), 'status_code' => 409];
        }

        $patient = $appointment->patient;
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date->format('Y-m-d');
        $startTime = (string) $appointment->start_time;
        $endTime = (string) $appointment->end_time;
        $patientName = $patient?->name ?? __('مريض العيادة');
        $patientPhone = $patient?->phone ?? '';
        $creds = $this->generateRoomCredentials();

        $videoCall = VideoCall::create([
            'appointment_id' => $appointment->id,
            'clinic_id' => $clinicId,
            'clinic_staff_id' => $doctorId,
            'patient_id' => $patient->id,
            'patient_name' => $patientName,
            'patient_phone' => $patientPhone,
            'booked_by_type' => 'staff',
            'booked_by_id' => $actingStaff->id,
            'call_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room_id' => $creds['room_id'],
            'call_token' => $creds['call_token'],
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'payment_status' => 'paid',
            'refund_status' => 'none',
        ]);

        $this->pushNotification->notifyVideoCallConfirmed($videoCall);

        return [
            'success' => true,
            'message' => __('تم إنشاء مكالمة الفيديو وربطها بالموعد بنجاح.'),
            'status_code' => 201,
            'data' => $videoCall->fresh(),
        ];
    }

    /**
     * 7. Handle Payment Success (Paymob).
     */
    public function handlePaymentSuccess(int $videoCallId, string $paymentRef, float $amount): array
    {
        $videoCall = VideoCall::find($videoCallId);
        if (!$videoCall) {
            return ['success' => false, 'message' => __('الموعد غير موجود.')];
        }

        $videoCall->update([
            'call_status'       => 'confirmed',
            'payment_status'    => 'paid',
            'payment_reference' => $paymentRef,
            'paid_amount'       => $amount,
        ]);

        $this->pushNotification->notifyVideoCallConfirmed($videoCall);

        return [
            'success' => true,
            'message' => __('تم تسجيل الدفع وتأكيد الحجز بنجاح.'),
            'data'    => $videoCall->fresh(),
        ];
    }

    /**
     * 8. Cancel booking with refund tracking.
     */
    public function cancelBooking(int $videoCallId, string $cancelledByType, int $cancelledById, string $reason): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($videoCallId, $reason, $cancelledByType, $cancelledById) {
            $videoCall = VideoCall::where('id', $videoCallId)->lockForUpdate()->first();
            if (!$videoCall) {
                return ['success' => false, 'message' => __('الموعد غير موجود.'), 'status_code' => 404];
            }

            // Only the call's own patient (or their guardian), or this clinic's staff allowed to
            // handle bookings, may cancel it. Anyone else is told it does not exist.
            $linkedAppointment = $videoCall->appointment_id
                ? Appointment::withoutGlobalScopes()->find($videoCall->appointment_id)
                : null;
            if (! $this->mayCancel($videoCall, $linkedAppointment, $cancelledByType, $cancelledById)) {
                return ['success' => false, 'message' => __('الموعد غير موجود.'), 'status_code' => 404];
            }
            if ($cancelledByType === 'patient' && $linkedAppointment
                && ! app(\Modules\Appointment\Services\AppointmentService::class)->patientMayChangeOnlineConsultation($linkedAppointment)) {
                return [
                    'success' => false,
                    'message' => app(\Modules\Appointment\Services\AppointmentService::class)->onlineChangeWindowClosedMessage($linkedAppointment),
                    'status_code' => 422,
                ];
            }

            if (in_array((string) $videoCall->call_status, ['completed', 'cancelled', 'rejected'], true)
                || in_array((string) $videoCall->status, ['ended', 'ongoing'], true)
                || $videoCall->ended_at !== null) {
                return [
                    'success' => false,
                    'message' => __('لا يمكن إلغاء مكالمة استشارة مكتملة أو جارية أو ملغاة بالفعل.'),
                    'status_code' => 422,
                ];
            }

            $hasPaid = ($videoCall->payment_status === 'paid');

            $videoCall->update([
                'call_status'         => 'cancelled',
                'cancellation_reason' => $reason,
                'refund_status'       => $hasPaid ? 'pending' : 'none',
            ]);

            if ($videoCall->appointment_id) {
                $appointment = $videoCall->appointment ?? Appointment::find($videoCall->appointment_id);
                if ($appointment && ! in_array((string) $appointment->status, ['completed', 'cancelled'], true)) {
                    $appointment->update(['status' => 'cancelled']);
                }
            }

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($videoCall, $reason, $hasPaid) {
                $this->pushNotification->notifyVideoCallCancelled($videoCall, $reason, $hasPaid);
            });

            return [
                'success'     => true,
                'message'     => $hasPaid ? __('تم إلغاء الموعد وتحديد حالة استرداد المبلغ كمعلقة (Pending Refund).') : __('تم إلغاء الموعد بنجاح.'),
                'status_code' => 200,
                'data'        => $videoCall,
            ];
        });
    }

    /**
     * Whether this patient or staff member may cancel the call: the patient it is for (or the
     * guardian who books for them), or a staff member of its clinic who handles bookings or calls.
     */
    private function mayCancel(VideoCall $videoCall, ?Appointment $appointment, string $actorType, int $actorId): bool
    {
        if ($actorType === 'staff') {
            $staff = ClinicStaff::withoutGlobalScopes()->find($actorId);

            return $staff
                && (int) $staff->clinic_id === (int) $videoCall->clinic_id
                && ($staff->staff_type === 'doctor'
                    || $staff->hasPermission('manage_appointments')
                    || $staff->hasPermission('join_video_calls'));
        }

        if ((int) $videoCall->patient_id === $actorId) {
            return true;
        }

        $patient = Patient::withoutGlobalScopes()->find($actorId);

        return $patient && $appointment
            && \App\Support\Family\FamilyAccess::canActOnAppointment($patient, $appointment);
    }
}
