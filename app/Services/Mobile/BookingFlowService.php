<?php

namespace App\Services\Mobile;

use App\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff; // App\Models\ClinicStaff extends it; app sign-ins come back as this class
use App\Models\Patient;
use Carbon\Carbon;

class BookingFlowService
{
    private function resolveBookingClinic(): ?\App\Models\Clinic
    {
        $actor = auth('patient')->user() ?? request()->user();
        $clinicId = $actor?->clinic_id
            ?? session('active_clinic_id')
            ?? request()->query('clinic_id')
            ?? request()->cookie('active_clinic_id');

        if (! $clinicId && is_numeric(request()->query('doctor_id'))) {
            // Public doctor links carry no clinic yet; the doctor ID identifies it.
            $clinicId = \App\Models\ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->whereKey((int) request()->query('doctor_id'))
                ->where('staff_type', 'doctor')
                ->value('clinic_id');
        }

        $clinic = $clinicId
            ? \App\Models\Clinic::whereKey($clinicId)->where('status', 'active')->first()
            : null;

        // IdentifyTenant only reads the cookie/header, so a clinic picked from the
        // session or query string becomes this request's tenant here. An already
        // resolved tenant is left alone.
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        if ($clinic && $tenantManager->getEffectiveTenantId() === null && ! $tenantManager->isCentralBypass()) {
            $tenantManager->setTenant($clinic);
        }

        return $clinic;
    }

    /**
     * Get Doctor Certificates, Awards & Qualifications Data
     */
    public function getDoctorCertificatesData(): array
    {
        $clinic = $this->resolveBookingClinic();
        $doctor = $clinic
            ? \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->where('staff_type', 'doctor')->first()
            : null;
        $degrees = $doctor && \App\Support\TableCheck::exists('doctor_certificates')
            ? $doctor->certificates()->orderByDesc('year')->get()->map(fn ($certificate) => [
                'title' => $certificate->localized('name'),
                'institution' => $certificate->localized('institution'),
                'year' => $certificate->year,
                'icon' => 'school',
                'color' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
            ])->values()->all()
            : [];
        $awards = $doctor && \App\Support\TableCheck::exists('doctor_awards')
            ? $doctor->awards()->orderByDesc('year')->get()->map(fn ($award) => [
                'title' => $award->localized('title'),
                'giver' => $award->localized('organization'),
                'year' => $award->year,
            ])->values()->all()
            : [];

        $memberships = [];
        $localizedMemberships = $doctor?->localized('memberships');
        if (is_array($localizedMemberships)) {
            $memberships = array_values(array_filter(array_map(
                static fn ($membership): string => is_string($membership) ? trim($membership) : '',
                $localizedMemberships
            )));
        } elseif (is_string($localizedMemberships) && trim($localizedMemberships) !== '') {
            $memberships = array_values(array_filter(array_map('trim', preg_split('/[\r\n,،]+/u', $localizedMemberships))));
        }

        return [
            'clinic_id' => $clinic?->id,
            'clinic_name' => $clinic?->localized('name'),
            'doctor_name' => $doctor?->localized('name'),
            'doctor_title' => $doctor?->localized('title') ?: $doctor?->localized('specialty'),
            'avatar' => $doctor?->avatar_url,
            'experience_years' => $doctor?->experience_years,
            'featured_certificate' => $doctor?->localized('featured_certificate'),
            'bio' => $doctor?->localized('bio'),
            'memberships' => $memberships,
            'degrees' => $degrees,
            'awards' => $awards,
        ];
    }

    /**
     * Get Doctor Stories & Video Tips
     */
    public function getDoctorStoriesData(): array
    {
        $clinic = $this->resolveBookingClinic();
        $doctor = $clinic
            ? \App\Models\ClinicStaff::where('clinic_id', $clinic->id)->where('staff_type', 'doctor')->first()
            : null;
        $patient = auth('patient')->user();
        $stories = $clinic && \App\Support\TableCheck::exists('stories')
            ? \Modules\ClinicVideo\Models\Story::query()->active()
                ->where('clinic_id', $clinic->id)
                ->withPatientInteractions($patient?->id)
                ->orderByDesc('uploaded_at')
                ->limit(30)
                ->get()
                ->map(fn ($story) => [
                    'id' => $story->id,
                    'title' => $story->localized('title') ?: __('mobile.backend.booking.clinic_video_default'),
                    'video_url' => $story->video_url,
                    'media_type' => $story->media_type,
                    'duration' => gmdate('i:s', (int) $story->duration_seconds),
                    'views' => (int) $story->views_count,
                    'likes' => (int) $story->likes_count,
                    'uploaded_at' => $story->uploaded_at?->translatedFormat('d F Y - h:i A'),
                ])->values()->all()
            : [];

        return [
            'clinic_name' => $clinic?->localized('name'),
            'clinic_id' => $clinic?->id,
            'doctor_name' => $doctor?->localized('name'),
            'doctor_title' => $doctor?->localized('title') ?: $doctor?->localized('specialty'),
            'doctor_avatar' => $doctor?->avatar_url,
            'stories' => $stories,
        ];
    }

    /**
     * Get Booking Payment Screen Data
     */
    public function getBookingPaymentData(?int $clinicId = null, ?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if (! $appointment) {
            return [
                'appointment_id' => null,
                'booking_code' => null,
                'appointment' => [
                    'doctor_name' => __('mobile.backend.booking.no_appointment_selected'),
                    'service' => __('mobile.backend.booking.no_service_selected'),
                    'date' => __('mobile.backend.common.not_specified'),
                    'time' => '--',
                    'branch' => __('mobile.backend.common.not_specified'),
                ],
                'pricing' => [
                    'consultation_fee' => 0,
                    'discount' => 0,
                    'vat' => 0,
                    'total' => 0,
                ],
                'payment_methods' => [],
            ];
        }

        // Resolve real Clinic, Doctor, Service and Branch dynamically from DB
        $clinic = $appointment?->clinic
            ?? ($clinicId ? \App\Models\Clinic::whereKey($clinicId)->where('status', 'active')->first() : null);

        $activeClinicId = $clinic?->id;

        $doctor = $appointment?->doctor
            ?? ($activeClinicId ? ClinicStaff::where('clinic_id', $activeClinicId)->where('staff_type', 'doctor')->first() : null);

        $service = $appointment?->service
            ?? ($activeClinicId ? \App\Models\Service::where('clinic_id', $activeClinicId)->where('is_active', true)->first() : null);

        $branch = $appointment?->branch
            ?? ($activeClinicId ? \App\Models\Branch::where('clinic_id', $activeClinicId)->where('status', 'active')->first() : null);

        $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
        $paymentMethods = ($clinic && $doctor)
            ? $paymentManager->getAvailablePaymentMethods($clinic, $doctor)
            : ($clinic ? $paymentManager->getAvailablePaymentMethods($clinic) : []);

        $fee = $appointment
            ? app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment)
            : (float) ($service?->price ?? 0);
        $discount = 0;
        $total = $fee;

        if ($appointment) {
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '--';
            $timeLocalized = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], $time);

            return [
                'appointment_id' => $appointment->id,
                'booking_code' => $appointment->booking_code,
                'appointment' => [
                    'doctor_name' => $appointment->doctor?->localized('name') ?? $doctor?->localized('name') ?? $clinic?->localized('doctor_name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
                    'service' => $appointment->service?->localized('title')
                        ?? ((string) $appointment->consultation_type === 'video_call' ? __('mobile.booking.consultation_type.online_video_title') : null)
                        ?? $service?->localized('title') ?? __('mobile.backend.booking.consult_visit_default'),
                    'date' => $date,
                    'time' => $timeLocalized,
                    'branch' => ($appointment->branch?->localized('name') ?? $branch?->localized('name') ?? __('mobile.backend.common.clinic_branch_fallback')).($branch?->localized('address') ? ' - '.$branch->localized('address') : ''),
                ],
                'pricing' => [
                    'consultation_fee' => (int) $fee,
                    'discount' => (int) $discount,
                    'vat' => 0,
                    'total' => (int) $total,
                    // An online consultation takes no deposit.
                    'online_deposit' => (string) $appointment->consultation_type === 'video_call' ? null : app(\Modules\Appointment\Services\AppointmentService::class)
                        ->onlineDepositAmount((int) $appointment->clinic_id, (float) $fee),
                ],
                'is_online_consultation' => (string) $appointment->consultation_type === 'video_call',
                'payment_methods' => $paymentMethods,
                'coupons' => $clinic ? $clinic->coupons()->where('is_active', true)->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', now()->toDateString()))->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'))->get()->map(fn ($coupon) => ['code' => $coupon->code, 'discount_type' => $coupon->discount_type, 'discount_value' => (float) $coupon->discount_value])->all() : [],
            ];
        }

        return [];
    }

    /**
     * Get Booking Success Data
     */
    public function getBookingSuccessData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        $methodKey = $appointment?->payment_method ?? 'cash';
        $resolvedMethodLabel = match ($methodKey) {
            'cash' => __('mobile.backend.booking.pay_cash'),
            'paymob_card', 'card' => __('mobile.backend.booking.pay_card'),
            'paymob_wallet', 'wallet' => __('mobile.backend.booking.pay_wallet'),
            'paymob_instapay', 'instapay' => __('mobile.backend.booking.pay_instapay'),
            'paymob_kiosk', 'kiosk' => __('mobile.backend.booking.pay_kiosk'),
            'paymob_valu', 'valu' => __('mobile.backend.booking.pay_valu'),
            default => __('mobile.backend.booking.pay_cash'),
        };

        if ($appointment) {
            $resolvedMethodLabel = $this->paymentStatusLabel($appointment);
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeLocalized = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], $time);

            $docName = $appointment->doctor?->localized('name') ?? __('mobile.backend.common.clinic_doctor_fallback');
            $docSpecialty = $appointment->doctor?->localized('title') ?: ($appointment->doctor?->localized('specialty') ?: __('mobile.backend.common.medical_specialty_fallback'));
            $isOnline = (string) $appointment->consultation_type === 'video_call';
            $serviceTitle = $isOnline
                ? __('mobile.home.online_consultation')
                : ($appointment->service?->localized('title') ?? __('mobile.backend.common.medical_service_fallback'));
            $branchName = $appointment->branch?->localized('name') ?? __('mobile.backend.common.not_specified');
            $branchAddress = $appointment->branch?->localized('address');
            $branchDisplay = $isOnline ? __('mobile.home.online_place') : $branchName.' - '.$branchAddress;
            $feeFormatted = $this->formattedBookingFee($appointment);

            return [
                'appointment_id' => $appointment->id,
                'is_online' => $isOnline,
                'booking_id' => $code,
                'doctor_name' => $docName,
                'doctor_specialty' => $docSpecialty,
                'service' => $serviceTitle,
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeLocalized,
                'branch' => $branchDisplay,
                'branch_name' => $branchName,
                'branch_address' => $branchAddress,
                'amount_paid' => $feeFormatted,
                'payment_method' => $resolvedMethodLabel,
                'qr_code_sample' => \App\Support\BookingQr::svgDataUri($appointment),
                // Still waiting for the clinic to accept it: never call it confirmed.
                'awaiting_approval' => $appointment->status === 'pending',
                'awaiting_transfer' => app(\Modules\Appointment\Services\AppointmentService::class)->isAwaitingOfflineTransfer($appointment),
                'is_confirmed' => $appointment->status === 'confirmed',
            ];
        }

        return [
            'appointment_id' => null,
            'booking_id' => $bookingCode,
            'doctor_name' => __('mobile.backend.common.clinic_doctor_fallback'),
            'doctor_specialty' => __('mobile.backend.common.medical_specialty_fallback'),
            'service' => __('mobile.backend.common.medical_service_fallback'),
            'date' => __('mobile.backend.common.not_specified'),
            'raw_date' => null,
            'raw_time' => null,
            'time' => '--',
            'branch' => __('mobile.backend.common.not_specified'),
            'branch_name' => __('mobile.backend.common.not_specified'),
            'branch_address' => null,
            'amount_paid' => __('mobile.backend.common.not_available'),
            'payment_method' => $resolvedMethodLabel,
            'qr_code_sample' => null,
        ];
    }

    /**
     * Get Appointment Details & QR Code Data
     */
    /**
     * Booking fee text. paid_amount is stored as "0.00" for cash bookings (a truthy
     * string), so compare numbers: the fee is what was paid plus what is still due,
     * falling back to the service price.
     */
    /**
     * How the booking is paid, as the patient should read it: paid by card or
     * wallet, waiting for an online payment, or cash at the clinic.
     */
    private function paymentStatusLabel(object $appointment): string
    {
        $method = (string) ($appointment->payment_method ?? 'cash');
        $online = ['paymob_card', 'card', 'paymob', 'online_paymob', 'paymob_wallet', 'wallet'];
        $remaining = round((float) ($appointment->remaining_amount ?? 0), 2);

        if ($appointment->payment_status === 'partial_paid' && $remaining > 0) {
            return __($appointment->deposit_amount !== null ? 'mobile.backend.booking.deposit_paid' : 'mobile.backend.booking.partially_paid', [
                'amount' => number_format($remaining, 0).' '.__('mobile.common.egp'),
            ]);
        }

        if (in_array($appointment->payment_status, ['paid', 'partial_paid'], true)) {
            return match ($method) {
                'paymob_card', 'card', 'paymob', 'online_paymob' => __('mobile.backend.booking.pay_card'),
                'paymob_wallet', 'wallet' => __('mobile.backend.booking.pay_wallet'),
                'vodafone_cash' => __('mobile.backend.booking.pay_vodafone_cash'),
                'insta_pay', 'instapay', 'paymob_instapay' => __('mobile.backend.booking.pay_instapay'),
                'cash' => (string) ($appointment->consultation_type ?? '') === 'video_call'
                    ? __('mobile.backend.booking.paid_transfer')
                    : __('mobile.backend.booking.pay_cash'),
                default => __('mobile.backend.booking.paid_generic'),
            };
        }

        if ($appointment->payment_status === 'refunded') {
            return __('mobile.backend.booking.payment_refunded');
        }

        // Nothing was paid and the booking is off: no payment is awaited any more.
        if (in_array($appointment->status, ['cancelled', 'rejected'], true)) {
            return __('mobile.backend.booking.nothing_paid');
        }

        if (in_array($method, $online, true)) {
            return __('mobile.backend.booking.awaiting_online_payment');
        }

        return (string) ($appointment->consultation_type ?? '') === 'video_call'
            ? __('mobile.backend.booking.awaiting_transfer')
            : __('mobile.backend.booking.pay_cash');
    }

    /**
     * For a cancelled booking whose online payment went back to the patient:
     * how much was refunded, and that the bank may take a few days to show it.
     */
    private function refundedLine(object $appointment): ?string
    {
        if ($appointment->payment_status !== 'refunded') {
            return null;
        }

        $amount = (float) \Modules\Payment\Models\Payment::withoutGlobalScopes()
            ->where('clinic_id', $appointment->clinic_id)
            ->where('appointment_id', $appointment->id)
            ->sum('refunded_amount');

        if ($amount <= 0) {
            return null;
        }

        return __('mobile.booking.appointment_details.refund_done_online', [
            'amount' => __('mobile.backend.common.egp_amount', ['amount' => number_format($amount, 0)]),
        ]);
    }

    /**
     * Money still owed on a booking that was partly paid (a deposit, or a move
     * to a pricier service). It is paid the same way as the original payment.
     *
     * @return array{amount: float, label: string, online: bool}|null
     */
    private function balanceDue(object $appointment): ?array
    {
        if (in_array($appointment->status, ['cancelled', 'rejected', 'completed', 'no_show'], true)
            || $appointment->payment_status !== 'partial_paid'
            || (float) ($appointment->paid_amount ?? 0) <= 0) {
            return null;
        }

        $remaining = round((float) ($appointment->remaining_amount ?? 0), 2);
        if ($remaining <= 0) {
            return null;
        }

        $online = in_array((string) $appointment->payment_method, ['paymob_card', 'card', 'paymob', 'online_paymob', 'paymob_wallet', 'wallet'], true);

        // Same channel as the payment the patient already made (card or wallet).
        $lastMethod = $online
            ? (string) \Modules\Payment\Models\Payment::withoutGlobalScopes()
                ->where('clinic_id', $appointment->clinic_id)
                ->where('appointment_id', $appointment->id)
                ->where('status', 'paid')
                ->latest('id')
                ->value('payment_method')
            : '';

        $paid = round((float) $appointment->paid_amount, 2);
        $egp = fn (float $v): string => __('mobile.backend.common.egp_amount', ['amount' => number_format($v, 0)]);

        return [
            'amount' => $remaining,
            'label' => $egp($remaining),
            // "You paid a deposit of X out of Y" so the patient sees both sides.
            'paid_line' => __($appointment->deposit_amount !== null
                ? 'mobile.booking.appointment_details.balance_paid_deposit'
                : 'mobile.booking.appointment_details.balance_paid_part', [
                    'paid' => $egp($paid),
                    'total' => $egp($paid + $remaining),
                ]),
            'online' => $online,
            'method' => in_array($lastMethod, ['wallet', 'paymob_wallet'], true) ? 'paymob_wallet' : 'paymob_card',
        ];
    }

    private function formattedBookingFee(object $appointment): string
    {
        $fee = (float) ($appointment->paid_amount ?? 0) + (float) ($appointment->remaining_amount ?? 0);
        if ($fee <= 0 && $appointment instanceof \Modules\Appointment\Models\Appointment) {
            // Nothing paid yet: show what the patient will pay at the visit, after any coupon.
            $fee = max(0.0, app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment) - (float) ($appointment->coupon_discount ?? 0));
        }

        if ($fee > 0) {
            return __('mobile.backend.common.egp_amount', ['amount' => number_format($fee, 0)]);
        }

        // A free follow-up or free service is free, not "unavailable".
        $isFree = in_array($appointment->payment_method ?? null, ['free_followup', 'free_service'], true)
            || ($appointment instanceof \Modules\Appointment\Models\Appointment && $appointment->service_id);

        return $isFree ? __('mobile.backend.common.free') : __('mobile.backend.common.not_available');
    }

    /**
     * The clinic's own preparation instructions (doctor dashboard → appointment settings).
     *
     * @return list<string>
     */
    private function clinicPreparationInstructions(int $clinicId): array
    {
        if ($clinicId <= 0) {
            return [];
        }

        try {
            $raw = \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $clinicId)
                ->first()?->localized('preparation_instructions');
        } catch (\Throwable) {
            return [];
        }

        if (is_string($raw)) {
            return collect(preg_split('/\R/u', $raw) ?: [])
                ->map(fn ($line) => trim((string) $line))
                ->filter()
                ->values()
                ->all();
        }

        if (is_array($raw)) {
            return collect($raw['items'] ?? $raw)
                ->filter(fn ($item) => is_string($item) && trim($item) !== '')
                ->map(fn ($item) => trim($item))
                ->values()
                ->all();
        }

        return [];
    }

    public function getAppointmentDetailsData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeLocalized = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], $time);

            // Capacity clinics see patients in turn during a shift, so show the shift and the queue number, not one exact time.
            $bookingSetting = \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first();
            $isShiftBooking = $bookingSetting && ! $bookingSetting->is_time_slot_enabled;
            $timeLabel = __('mobile.booking.appointment_details.scheduled_time');
            if ($isShiftBooking && $appointment->branch_id && $appointment->start_time) {
                $shift = app(\Modules\Appointment\Services\AppointmentService::class)->findShiftForAppointment(
                    (int) $appointment->branch_id,
                    $appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null,
                    $date,
                    (string) $appointment->start_time,
                    (string) ($appointment->end_time ?: $appointment->start_time)
                );
                if ($shift) {
                    $fmt = fn ($t) => str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], date('h:i A', strtotime((string) $t)));
                    $timeLocalized = $fmt($shift['start_time']).' - '.$fmt($shift['end_time']);
                    $timeLabel = __('mobile.booking.appointment_details.shift_period');
                }
            }
            $queueNumber = $isShiftBooking && $appointment->queue_number ? (int) $appointment->queue_number : null;

            $statusKey = $appointment->status ?? 'confirmed';
            $statusLabels = [
                'confirmed' => __('mobile.backend.booking.status_confirmed'),
                'pending' => __('mobile.backend.booking.status_pending'),
                'rescheduled' => __('mobile.backend.booking.status_rescheduled'),
                'completed' => __('mobile.backend.booking.status_completed'),
                'cancelled' => __('mobile.backend.booking.status_cancelled'),
                'rejected' => __('mobile.backend.booking.status_rejected'),
            ];

            $paymentMethodLabel = $this->paymentStatusLabel($appointment);

            // An online consultation has no service, branch or arrival notes, and the clinic's
            // online change window decides whether the patient may still move or cancel it.
            $isOnline = (string) $appointment->consultation_type === 'video_call';
            $appointmentService = app(\Modules\Appointment\Services\AppointmentService::class);
            $mayChange = ! $isOnline || $appointmentService->patientMayChangeOnlineConsultation($appointment);

            $docAvatar = $appointment->doctor?->avatar_url;
            $docName = $appointment->doctor?->localized('name') ?? __('mobile.backend.common.clinic_doctor_fallback');
            $docSpecialty = $appointment->doctor?->localized('title') ?: ($appointment->doctor?->localized('specialty') ?: __('mobile.backend.common.medical_specialty_fallback'));
            $serviceTitle = $isOnline
                ? __('mobile.home.online_consultation')
                : ($appointment->service?->localized('title') ?? __('mobile.backend.common.medical_service_fallback'));
            $branchName = $appointment->branch?->localized('name') ?? __('mobile.backend.common.not_specified');
            $branchAddress = $appointment->branch?->localized('address');
            $branchPhone = $appointment->branch?->phone;
            $feeFormatted = $this->formattedBookingFee($appointment);

            return [
                'id' => $appointment->id,
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'status' => $statusLabels[$statusKey] ?? __('mobile.backend.booking.status_confirmed'),
                'status_key' => $statusKey,
                'doctor_name' => $docName,
                'doctor_specialty' => $docSpecialty,
                'avatar' => $docAvatar,
                'patient_name' => $appointment->patient?->name,
                'patient_phone' => $appointment->patient?->phone,
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeLocalized,
                'time_label' => $timeLabel,
                'queue_number' => $queueNumber,
                'branch' => $branchName.' ('.$branchAddress.')',
                'branch_name' => $branchName,
                'branch_address' => $branchAddress,
                'branch_phone' => $branchPhone,
                'map_url' => $appointment->branch?->google_maps_url ?: ('https://www.google.com/maps/search/?api=1&query='.urlencode($branchName.' '.$branchAddress)),
                'service' => $serviceTitle,
                'fee' => $feeFormatted,
                'paid_status' => $paymentMethodLabel,
                'notes' => $appointment->notes,
                'instructions' => $isOnline
                    ? [__('mobile.booking.guidelines_card.online_room_opens'), __('mobile.booking.guidelines_card.online_device_ready')]
                    : $this->clinicPreparationInstructions((int) $appointment->clinic_id),
                'is_online' => $isOnline,
                'can_change' => $mayChange,
                'change_closed_message' => $mayChange ? null : $appointmentService->onlineChangeWindowClosedMessage($appointment),
                'qr_code' => \App\Support\BookingQr::svgDataUri($appointment),
                'is_confirmed_by_patient' => (bool) $appointment->confirmed_by_patient_at,
                'confirmed_by_patient_at' => $appointment->confirmed_by_patient_at?->format('Y-m-d H:i'),
                'cancellation_refund' => app(\Modules\Appointment\Services\AppointmentService::class)
                    ->patientCancellationRefundPreview($appointment),
                'refunded_line' => $this->refundedLine($appointment),
                'balance_due' => $this->balanceDue($appointment),
                'video_call' => $appointment->videoCall ? [
                    'is_video_call' => true,
                    'id' => $appointment->videoCall->id,
                    'room_id' => $appointment->videoCall->room_id,
                    'status' => $appointment->videoCall->status,
                    'call_status' => $appointment->videoCall->call_status,
                    'room_opens_at' => app(\Modules\Appointment\Services\AppointmentService::class)->videoRoomOpensAt($appointment)?->toIso8601String(),
                    'call_url' => $appointment->videoCall->room_id
                        ? url('/mobile/telehealth/video-call/room/'.rawurlencode((string) $appointment->videoCall->room_id))
                        : null,
                ] : ['is_video_call' => false],
            ];
        }

        return [
            'id' => null,
            'appointment_id' => null,
            'booking_id' => $bookingCode,
            'status' => __('mobile.backend.booking.no_appointment_selected'),
            'status_key' => 'unknown',
            'doctor_name' => __('mobile.backend.common.clinic_doctor_fallback'),
            'doctor_specialty' => __('mobile.backend.common.medical_specialty_fallback'),
            'avatar' => null,
            'patient_name' => null,
            'patient_phone' => null,
            'date' => __('mobile.backend.common.not_specified'),
            'raw_date' => null,
            'raw_time' => null,
            'time' => '--',
            'branch' => __('mobile.backend.common.not_specified'),
            'branch_name' => __('mobile.backend.common.not_specified'),
            'branch_address' => null,
            'branch_phone' => null,
            'map_url' => null,
            'service' => __('mobile.backend.common.medical_service_fallback'),
            'fee' => __('mobile.backend.common.not_available'),
            'paid_status' => __('mobile.backend.booking.no_confirmed_payment'),
            'notes' => null,
            'instructions' => [],
            'qr_code' => null,
        ];
    }

    /**
     * Get Realtime Queue Tracker Data
     */
    public function getQueueTrackerData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $docName = $appointment->doctor?->localized('name') ?? __('mobile.backend.common.clinic_doctor_fallback');
            $room = $appointment->branch?->localized('name')
                ? __('mobile.backend.booking.clinic_room_prefix', [
                    'title' => $appointment->service?->localized('title') ?: __('mobile.backend.booking.exam_default'),
                    'branch' => $appointment->branch->localized('name'),
                ])
                : __('mobile.backend.common.not_specified');

            if (in_array($appointment->status, ['cancelled', 'rejected'])) {
                return [
                    'id' => $appointment->id,
                    'appointment_id' => $appointment->id,
                    'booking_id' => $appointment->booking_code,
                    'doctor_name' => $docName,
                    'current_turn' => 0,
                    'my_turn' => 0,
                    'remaining_patients' => 0,
                    'estimated_wait_time' => __('mobile.backend.booking.appointment_cancelled'),
                    'clinic_room' => $room,
                    'doctor_status' => __('mobile.backend.booking.cancelled_by_request'),
                    'is_cancelled' => true,
                    'recent_history' => [],
                ];
            }

            $dateStr = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');

            $clinicStaffId = $appointment->clinic_staff_id;
            $branchId = $appointment->branch_id;
            $clinicId = $appointment->clinic_id;

            $apptDate = Carbon::parse($dateStr);
            $isToday = $apptDate->isToday();
            $isFuture = $apptDate->isFuture() && ! $isToday;

            $dateFormattedLocalized = $apptDate->locale(app()->getLocale())->translatedFormat('l d F Y');
            $timeFormatted = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '';
            $timeFormattedLocalized = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], $timeFormatted);

            // Compute patient turn number reliably
            $myTurn = $appointment->queue_number ? (int) $appointment->queue_number : null;
            if (! $myTurn) {
                $position = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branchId)
                    ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                    ->where('appointment_date', $dateStr)
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->where(function ($q) use ($appointment) {
                        $q->where('start_time', '<', $appointment->start_time)
                            ->orWhere(function ($q2) use ($appointment) {
                                $q2->where('start_time', '=', $appointment->start_time)
                                    ->where('id', '<=', $appointment->id);
                            });
                    })
                    ->count();

                $myTurn = max(1, $position);
                if (! $appointment->queue_number) {
                    $appointment->queue_number = $myTurn;
                    $appointment->saveQuietly();
                }
            }

            $currentServing = null;
            if ($isToday) {
                $currentServing = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branchId)
                    ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                    ->where('appointment_date', $dateStr)
                    ->where('queue_status', 'in_consultation')
                    ->orderBy('queue_number')
                    ->first();
            }

            $currentTurn = $currentServing?->queue_number ? (int) $currentServing->queue_number : null;

            if ($isFuture) {
                $currentTurnDisplay = __('mobile.backend.booking.queue_activates_visit_day');
                $currentTurnSubtitle = __('mobile.backend.booking.when_doctor_starts');
                $remainingPatients = 0;
                $remainingLabel = __('mobile.backend.booking.according_to_booking');
                $estimatedWaitTime = $timeFormattedLocalized
                    ? __('mobile.backend.booking.on_visit_day', ['time' => $timeFormattedLocalized])
                    : __('mobile.backend.booking.based_on_booking_time');
                $doctorStatus = __('mobile.backend.booking.queue_confirmed_for_day', [
                    'date' => $dateFormattedLocalized,
                    'time_part' => $timeFormattedLocalized ? __('mobile.backend.booking.at_time', ['time' => $timeFormattedLocalized]) : '',
                ]);
            } elseif ($isToday) {
                if ($currentTurn) {
                    $currentTurnDisplay = '#'.$currentTurn;
                    $currentTurnSubtitle = __('mobile.backend.booking.in_exam_now');
                    $doctorStatus = __('mobile.backend.booking.doctor_receiving_cases');
                } else {
                    $currentTurnDisplay = __('mobile.backend.booking.waiting');
                    $currentTurnSubtitle = __('mobile.backend.booking.waiting_exam_start');
                    $doctorStatus = __('mobile.backend.booking.waiting_doctor_start');
                }

                $ahead = $myTurn
                    ? Appointment::withoutGlobalScopes()
                        ->with('service:id,estimated_duration')
                        ->where('clinic_id', $clinicId)
                        ->where('branch_id', $branchId)
                        ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                        ->where('appointment_date', $dateStr)
                        ->whereNotNull('queue_number')
                        ->where('queue_number', '<', $myTurn)
                        ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                        ->get(['id', 'service_id'])
                    : collect();
                $remainingPatients = $ahead->count();
                // Each patient ahead takes as long as their service usually takes (15 minutes when not set).
                $waitMinutes = (int) $ahead->sum(fn ($a) => max(5, (int) ($a->service?->estimated_duration ?: 15)));

                if ($currentTurn && $myTurn && $currentTurn === $myTurn) {
                    $remainingLabel = __('mobile.booking.turn_arrived_title');
                    $estimatedWaitTime = __('mobile.backend.booking.almost_your_turn');
                } elseif ($remainingPatients === 0) {
                    $remainingLabel = __('mobile.backend.booking.you_are_next');
                    $estimatedWaitTime = __('mobile.backend.booking.almost_your_turn');
                } else {
                    $remainingLabel = match ($remainingPatients) {
                        1 => __('mobile.backend.booking.one_patient_ahead'),
                        2 => __('mobile.backend.booking.two_patients_ahead'),
                        default => __('mobile.backend.booking.many_patients_ahead', ['count' => $remainingPatients]),
                    };
                    $estimatedWaitTime = __('mobile.backend.booking.approx_minutes', ['minutes' => $waitMinutes]);
                }
            } else {
                $currentTurnDisplay = __('mobile.backend.booking.past_appointment');
                $currentTurnSubtitle = __('mobile.backend.booking.clinic_session_ended');
                $remainingPatients = 0;
                $remainingLabel = __('mobile.backend.booking.past_appointment');
                $estimatedWaitTime = __('mobile.backend.booking.appointment_time_ended');
                $doctorStatus = __('mobile.backend.booking.today_appointments_ended');
            }

            // Recent history
            $recentHistory = [];
            if ($isToday) {
                $recentHistory = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branchId)
                    ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                    ->where('appointment_date', $dateStr)
                    ->whereIn('queue_status', ['in_consultation', 'completed'])
                    ->orderByRaw('called_in_at IS NULL')->orderByDesc('called_in_at')->orderByDesc('id')
                    ->limit(3)
                    ->get()
                    ->map(function ($item) {
                        return [
                            'turn' => (int) ($item->queue_number ?: $item->id),
                            'status' => $item->queue_status === 'in_consultation' ? __('mobile.backend.booking.inside_exam_room') : __('mobile.backend.booking.completed_and_left'),
                            'time' => $item->called_in_at ? date('h:i A', strtotime($item->called_in_at)) : __('mobile.backend.booking.time_not_recorded'),
                        ];
                    })->all();
            }

            return [
                'id' => $appointment->id,
                'appointment_id' => $appointment->id,
                'booking_id' => $appointment->booking_code,
                'doctor_name' => $docName,
                'current_turn' => $currentTurn,
                'current_turn_display' => $currentTurnDisplay,
                'current_turn_subtitle' => $currentTurnSubtitle,
                'my_turn' => $myTurn,
                'remaining_patients' => $remainingPatients,
                'remaining_label' => $remainingLabel,
                'estimated_wait_time' => $estimatedWaitTime,
                'clinic_phone' => $appointment->branch?->phone ?: $appointment->clinic?->phone,
                'clinic_room' => $room,
                'doctor_status' => $doctorStatus,
                'recent_history' => $recentHistory,
                'is_today' => $isToday,
                'is_future' => $isFuture,
                'appointment_date_formatted' => $dateFormattedLocalized,
                'appointment_time_formatted' => $timeFormattedLocalized,
            ];
        }

        return [
            'id' => null,
            'appointment_id' => null,
            'booking_id' => $bookingCode,
            'doctor_name' => __('mobile.backend.common.not_specified'),
            'current_turn' => 0,
            'my_turn' => 0,
            'remaining_patients' => 0,
            'estimated_wait_time' => __('mobile.backend.booking.no_account_appointment'),
            'clinic_room' => __('mobile.backend.common.not_specified'),
            'doctor_status' => __('mobile.backend.booking.login_to_view_queue'),
            'recent_history' => [],
        ];
    }

    /**
     * Get Smart Waitlist Data
     */
    public function getWaitlistData(?int $clinicId = null): array
    {
        $patient = auth('patient')->user();
        // A patient's clinical workspace comes from their account, never the query/session selector.
        $targetClinicId = $patient?->clinic_id ?? $clinicId ?? session('active_clinic_id');

        if ($patient) {
            $waitlistEntry = \App\Models\AppointmentWaitlist::withoutGlobalScopes()
                ->where('patient_id', $patient->id)
                ->when($targetClinicId, fn ($q) => $q->where('clinic_id', $targetClinicId))
                ->whereIn('status', ['pending', 'notified'])
                ->latest()
                ->first();

            if ($waitlistEntry) {
                $position = \App\Models\AppointmentWaitlist::withoutGlobalScopes()
                    ->where('clinic_id', $waitlistEntry->clinic_id)
                    ->when($waitlistEntry->doctor_id, fn ($q) => $q->where('doctor_id', $waitlistEntry->doctor_id))
                    ->whereDate('preferred_date', $waitlistEntry->preferred_date->toDateString())
                    ->where('status', 'pending')
                    ->where('id', '<=', $waitlistEntry->id)
                    ->count();

                $doctor = $waitlistEntry->doctor;
                $clinic = $waitlistEntry->clinic;

                return [
                    'registered' => true,
                    'waitlist_id' => $waitlistEntry->id,
                    'doctor_name' => $doctor?->localized('name') ?? $clinic?->localized('doctor_name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
                    'requested_date' => $waitlistEntry->preferred_date->translatedFormat('l d F Y'),
                    'waitlist_position' => max(1, $position),
                    'status' => $waitlistEntry->status === 'notified' ? __('mobile.backend.booking.vacant_slot_found') : __('mobile.backend.booking.on_smart_waitlist'),
                    'alert_policy' => __('mobile.backend.booking.waitlist_notify_policy'),
                ];
            }
        }

        $clinic = $targetClinicId ? \App\Models\Clinic::find($targetClinicId) : \App\Models\Clinic::first();
        $doctors = $clinic ? $clinic->staff()->where('staff_type', 'doctor')->get(['id', 'name', 'name_en']) : collect();
        $services = $clinic ? $clinic->services()->where('is_active', true)->get(['id', 'title', 'title_en', 'price']) : collect();

        return [
            'registered' => false,
            'waitlist_id' => null,
            'clinic_id' => $clinic?->id,
            'doctor_name' => $clinic?->localized('doctor_name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
            'requested_date' => null,
            'waitlist_position' => null,
            'status' => __('mobile.backend.booking.not_on_waitlist'),
            'alert_policy' => __('mobile.backend.booking.waitlist_register_policy'),
            'doctors' => $doctors,
            'services' => $services,
        ];
    }

    /**
     * Get Reschedule & Cancel Data
     */
    public function getRescheduleCancelData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeLocalized = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], $time);

            return [
                'appointment' => [
                    'id' => $code,
                    'raw_id' => $appointment->id,
                    'doctor_name' => $appointment->doctor?->localized('name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
                    'service' => $appointment->service?->localized('title') ?? __('mobile.backend.common.medical_service_fallback'),
                    'date' => $date,
                    'time' => $timeLocalized,
                    'branch' => $appointment->branch?->localized('name') ?? __('mobile.backend.common.not_specified'),
                    'branch_id' => $appointment->branch_id,
                ],
                // Nothing paid yet (cash or not chosen): there is nothing to refund.
                'policy' => (float) ($appointment->paid_amount ?? 0) <= 0
                    ? __('mobile.booking.reschedule_comp.unpaid_policy')
                    : \Modules\Appointment\Models\ClinicAppointmentSetting::refundPolicyText(
                        \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $appointment->clinic_id)->first()
                    ),
            ];
        }

        return [
            'appointment' => [
                'id' => $bookingCode,
                'raw_id' => null,
                'doctor_name' => __('mobile.backend.common.clinic_doctor_fallback'),
                'service' => __('mobile.backend.common.medical_service_fallback'),
                'date' => __('mobile.backend.common.not_specified'),
                'time' => '--',
                'branch' => __('mobile.backend.common.not_specified'),
                'branch_id' => null,
            ],
            'policy' => null,
        ];
    }

    /**
     * Resolve Appointment with Eager Loaded Relations
     */
    public function resolveAppointment(?string $bookingCode = null, ?int $appointmentId = null): ?Appointment
    {
        try {
            $relations = ['branch', 'doctor', 'clinic', 'patient', 'service', 'videoCall'];
            $actor = $this->authenticatedActor();

            $sessionAptId = request()->hasSession() ? session('last_booked_appointment_id') : null;
            $sessionCode = request()->hasSession() ? session('last_booking_code') : null;
            $isSessionOwner = ($appointmentId && (int) $sessionAptId === (int) $appointmentId)
                || ($bookingCode && $sessionCode === $bookingCode);

            // Reject unauthenticated requests without session ownership
            if (! $actor && ! $isSessionOwner) {
                return null;
            }

            if ($appointmentId) {
                $apt = Appointment::withoutGlobalScopes()->with($relations)->find($appointmentId);
                if ($apt && ($isSessionOwner || ($actor && $this->canViewAppointment($apt, $actor)))) {
                    return $apt;
                }
            }

            if ($bookingCode) {
                if (is_numeric($bookingCode)) {
                    $apt = Appointment::withoutGlobalScopes()->with($relations)->find((int) $bookingCode);
                    if ($apt && ($isSessionOwner || ($actor && $this->canViewAppointment($apt, $actor)))) {
                        return $apt;
                    }
                }

                if (preg_match('/APT-\d{4}-(\d+)/', $bookingCode, $m)) {
                    $apt = Appointment::withoutGlobalScopes()->with($relations)->find((int) $m[1]);
                    if ($apt && ($isSessionOwner || ($actor && $this->canViewAppointment($apt, $actor)))) {
                        return $apt;
                    }
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function authenticatedActor(): mixed
    {
        return auth('patient')->user()
            ?? auth('staff')->user()
            ?? request()->user()
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request())
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolveStaff(request());
    }

    private function canViewAppointment(Appointment $appointment, mixed $actor): bool
    {
        if ($actor instanceof ClinicStaff) {
            return (int) $appointment->clinic_id === (int) $actor->clinic_id;
        }

        if ($actor instanceof Patient || $actor instanceof \Modules\Patient\Models\Patient) {
            // Authorize by patient identity only. patients.phone is unique per
            // clinic, so a phone match across rows can only ever be a different
            // clinic's patient (phone cloning), never a legitimate owner. The
            // same-person cross-clinic case is covered by global profile links.
            return \App\Support\Family\FamilyAccess::canActOnAppointment($actor, $appointment);
        }

        return false;
    }
}
