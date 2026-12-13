<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\Booking\BookingFlowQueryRequest;
use App\Http\Resources\Mobile\MobilePaymentConfirmationResource;
use App\Http\Resources\Mobile\MobilePaymobInitiationResource;
use App\Services\Mobile\BookingFlowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingFlowController extends Controller
{
    use SerializesMobileApiPayload;

    public function __construct(
        protected BookingFlowService $bookingFlowService
    ) {}

    public function doctorCertificates(): View
    {
        $data = $this->bookingFlowService->getDoctorCertificatesData();

        return view('mobile.booking.doctor-certificates', compact('data'));
    }

    public function doctorStories(): View
    {
        $data = $this->bookingFlowService->getDoctorStoriesData();

        return view('mobile.booking.doctor-stories', compact('data'));
    }

    public function payment(BookingFlowQueryRequest $request): View|\Illuminate\Http\RedirectResponse
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');

        $appointment = $this->bookingFlowService->resolveAppointment($code, $id ? (int) $id : null);
        if (! $appointment && ($code !== null || $id !== null)) {
            abort(404, __('mobile.backend.booking.appointment_not_found'));
        }
        if (! $appointment) {
            return redirect()->route('mobile.appointments')->with('warning', __('mobile.backend.booking.choose_appointment_to_pay'));
        }
        if ($appointment && $appointment->payment_status === 'paid') {
            return redirect()->route('mobile.booking.success', [
                'booking_code' => $appointment->booking_code,
                'appointment_id' => $appointment->id,
            ]);
        }

        // Approval clinics: the patient chooses how to pay only after the clinic approves.
        if (app(\Modules\Appointment\Services\AppointmentService::class)->isAwaitingClinicApproval($appointment)) {
            return redirect()->route('mobile.booking.appointment-details', [
                'booking_code' => $appointment->booking_code,
                'appointment_id' => $appointment->id,
            ]);
        }

        $data = $this->bookingFlowService->getBookingPaymentData(null, $code, $id ? (int) $id : null);

        return view('mobile.booking.payment', compact('data'));
    }

    public function success(BookingFlowQueryRequest $request): View
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $appointment = $this->bookingFlowService->resolveAppointment($code, $id ? (int) $id : null);
        if (! $appointment && ($code !== null || $id !== null)) {
            abort(404, __('mobile.backend.booking.no_booking_for_page'));
        }

        $data = $this->bookingFlowService->getBookingSuccessData($code, $id);

        return view('mobile.booking.success', compact('data'));
    }

    /**
     * Confirm appointment payment method (e.g. cash on arrival) and persist to database.
     */
    public function confirmPaymentMethod(Request $request): JsonResponse
    {
        $code = $request->input('booking_code') ?? $request->input('code');
        $id = $request->integer('appointment_id');
        $method = (string) $request->input('payment_method', 'cash');
        $method = match ($method) {
            'card' => 'paymob_card',
            'wallet' => 'paymob_wallet',
            'paymob_cash', 'cash_paymob' => 'paymob_cash',
            default => $method,
        };

        if (! in_array($method, ['cash', 'paymob_wallet', 'paymob_card', 'paymob_cash'], true)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.invalid_payment_method')], 422);
        }

        $appointment = $this->bookingFlowService->resolveAppointment($code, $id > 0 ? $id : null);
        if (! $appointment) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.appointment_not_found')], 404);
        }

        // Electronic payment methods must be configured on this exact doctor's Paymob account.
        $clinic = $appointment->clinic;
        if ($method === 'cash' && $clinic && ! collect(app(\Modules\Payment\Services\PaymentManager::class)
            ->getAvailablePaymentMethods($clinic, $appointment->doctor))->contains('id', 'cash')) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.cash_disabled')], 422);
        }
        if ($method !== 'cash') {
            $doctor = $appointment->doctor;
            $availableMethods = ($clinic && $doctor)
                ? app(\Modules\Payment\Services\PaymentManager::class)->getAvailablePaymentMethods($clinic, $doctor)
                : [];
            $requiredMethodId = match ($method) {
                'paymob_wallet' => 'wallet',
                'paymob_cash' => 'paymob_cash',
                default => 'card',
            };
            $isMethodAvailable = collect($availableMethods)->contains(fn (array $available) => ($available['id'] ?? null) === $requiredMethodId);

            if (! $isMethodAvailable) {
                return $this->mobileApiResponse([
                    'success' => false,
                    'message' => __('mobile.backend.booking.online_payment_unavailable'),
                ], 422);
            }
        }

        $bookingService = app(\Modules\Appointment\Services\AppointmentService::class);
        $notChosen = \Modules\Appointment\Services\AppointmentService::PAYMENT_METHOD_NOT_CHOSEN;
        if ($bookingService->isAwaitingClinicApproval($appointment)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.awaiting_clinic_approval')], 422);
        }
        $wasWaitingForChoice = $appointment->status === 'pending'
            && $appointment->payment_status === 'pending'
            && in_array($appointment->payment_method, [$notChosen, 'online_paymob', 'paymob_card', 'paymob_wallet', 'paymob_cash'], true);

        if ($appointment->payment_status !== 'paid') {
            try {
                $couponCode = trim((string) $request->input('coupon_code', ''));
                $couponService = app(\App\Services\Coupons\AppointmentCouponService::class);
                $couponService->apply($appointment, $couponCode !== '' ? $couponCode : null, $method === 'cash');
                $appointment->refresh();
                $bookingPrice = $this->priceBeforeCoupon($appointment);
                $finalTotal = max(0, round($bookingPrice - (float) ($appointment->coupon_discount ?? 0), 2));
                $fullyCovered = $method !== 'cash' && $finalTotal <= 0;
                if ($fullyCovered) {
                    $couponService->consume($appointment);
                    $appointment->paid_amount = 0;
                }

                // Online payments take only the clinic's deposit now; the rest is
                // owed on the booking. Cash takes no deposit.
                $deposit = ($method !== 'cash' && ! $fullyCovered && (string) $appointment->consultation_type !== 'video_call')
                    ? $bookingService->onlineDepositAmount((int) $appointment->clinic_id, (float) ($appointment->service?->price ?? 0))
                    : null;
                if ($deposit !== null) {
                    $payNow = max(0, round($deposit - min($deposit, (float) ($appointment->coupon_discount ?? 0)), 2));
                    $appointment->deposit_amount = $deposit;
                    $appointment->remaining_amount = max(0, round($finalTotal - $payNow, 2));
                } elseif ($appointment->deposit_amount !== null) {
                    $appointment->deposit_amount = null;
                    $appointment->remaining_amount = null;
                }

                $isOnlineConsultation = (string) $appointment->consultation_type === 'video_call';
                if ($isOnlineConsultation && $method === 'cash' && $finalTotal > 0 && $appointment->status === 'pending') {
                    // Online consultation paid by a transfer outside the app: held until the
                    // clinic confirms the money arrived.
                    $appointment->save();
                    $bookingService->chooseOfflineTransfer($appointment);
                } elseif ($wasWaitingForChoice && ($method === 'cash' || $fullyCovered)) {
                    // Cash (or nothing left to pay) makes the booking real now.
                    $bookingService->confirmBookingAfterPaymentChoice($appointment, $method, $fullyCovered);
                } else {
                    if ($fullyCovered) {
                        $appointment->status = 'confirmed';
                        $appointment->payment_status = 'paid';
                    }
                    // Card / wallet: stays pending until the payment goes through.
                    $appointment->payment_method = $method;
                    $appointment->save();
                }
                $appointment->refresh();
            } catch (\Illuminate\Validation\ValidationException $e) {
                return $this->mobileApiResponse(['success' => false, 'message' => $e->errors()['coupon_code'][0] ?? __('mobile.backend.booking.invalid_coupon')], 422);
            }
        }

        $bookingTotal = max(0, round($this->priceBeforeCoupon($appointment) - (float) ($appointment->coupon_discount ?? 0), 2));
        $payNowTotal = ($appointment->deposit_amount !== null && $appointment->payment_method !== 'cash')
            ? max(0, round((float) $appointment->deposit_amount - min((float) $appointment->deposit_amount, (float) ($appointment->coupon_discount ?? 0)), 2))
            : $bookingTotal;

        return $this->mobileApiResponse(new MobilePaymentConfirmationResource([
            'payment_method' => $appointment->payment_method,
            'total' => $payNowTotal,
            'coupon_discount' => (float) ($appointment->coupon_discount ?? 0),
            'message' => __('mobile.backend.booking.payment_method_confirmed'),
            'redirect_url' => route('mobile.booking.success', [
                'booking_code' => $appointment->booking_code,
                'appointment_id' => $appointment->id,
                'payment_method' => $appointment->payment_method,
            ]),
        ]));
    }

    /**
     * What the booking costs before a coupon. An online consultation has no service: its price
     * is the online fee from the clinic's online settings.
     */
    private function priceBeforeCoupon(\Modules\Appointment\Models\Appointment $appointment): float
    {
        if ((string) $appointment->consultation_type === 'video_call') {
            return app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment);
        }

        return (float) ($appointment->service?->price ?? 0);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_code' => ['nullable', 'string', 'max:80'],
            'appointment_id' => ['nullable', 'integer', 'min:1'],
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);
        $appointment = $this->bookingFlowService->resolveAppointment($validated['booking_code'] ?? null, isset($validated['appointment_id']) ? (int) $validated['appointment_id'] : null);
        if (! $appointment) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.appointment_not_found')], 404);
        }
        try {
            $quote = app(\App\Services\Coupons\AppointmentCouponService::class)->quote($appointment, $validated['coupon_code']);

            return $this->mobileApiResponse(['success' => true, 'data' => $quote]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->mobileApiResponse(['success' => false, 'message' => $e->errors()['coupon_code'][0] ?? __('mobile.backend.booking.invalid_coupon')], 422);
        }
    }

    public function appointmentDetails(BookingFlowQueryRequest $request): View
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $data = $this->bookingFlowService->getAppointmentDetailsData($code, $id);

        return view('mobile.booking.appointment-details', compact('data'));
    }

    public function queueTracker(BookingFlowQueryRequest $request): View|JsonResponse
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $data = $this->bookingFlowService->getQueueTrackerData($code, $id ? (int) $id : null);

        if ($request->wantsJson() || $request->has('ajax')) {
            return $this->mobileApiResponse([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('mobile.booking.queue-tracker', compact('data'));
    }

    public function waitlist(Request $request): View
    {
        $patient = auth('patient')->user();
        abort_unless($patient instanceof \App\Models\Patient, 401, __('mobile.backend.common.login_patient_required'));

        $data = $this->bookingFlowService->getWaitlistData((int) $patient->clinic_id);

        return view('mobile.booking.waitlist', compact('data'));
    }

    public function joinWaitlist(Request $request): \Illuminate\Http\RedirectResponse
    {
        $patient = auth('patient')->user();
        if (! $patient instanceof \App\Models\Patient) {
            return redirect()->route('mobile.login')->with('warning', __('mobile.backend.booking.login_for_waitlist'));
        }

        $clinicId = (int) $patient->clinic_id;
        abort_if($clinicId < 1, 422, __('mobile.backend.common.no_linked_clinic'));

        $validated = $request->validate([
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'doctor_id' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::exists('clinic_staff', 'id')
                    ->where('clinic_id', $clinicId)
                    ->where('staff_type', 'doctor')
                    ->where('is_active', true),
            ],
            'service_id' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::exists('services', 'id')
                    ->where('clinic_id', $clinicId)
                    ->where('is_active', true),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        \App\Models\AppointmentWaitlist::withoutGlobalScopes()->updateOrCreate(
            [
                'clinic_id' => $clinicId,
                'patient_id' => $patient->id,
                'status' => 'pending',
            ],
            [
                'doctor_id' => $validated['doctor_id'] ?? null,
                'service_id' => $validated['service_id'] ?? null,
                'preferred_date' => $validated['preferred_date'],
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->route('mobile.booking.waitlist')->with('success', __('mobile.backend.booking.waitlist_joined'));
    }

    public function cancelWaitlist(Request $request): \Illuminate\Http\RedirectResponse
    {
        $patient = auth('patient')->user();
        if (! $patient instanceof \App\Models\Patient) {
            return redirect()->route('mobile.login')->with('warning', __('mobile.backend.common.login_first'));
        }

        \App\Models\AppointmentWaitlist::withoutGlobalScopes()
            ->where('clinic_id', $patient->clinic_id)
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['pending', 'notified'])
            ->update(['status' => 'cancelled']);

        return redirect()->route('mobile.booking.waitlist')->with('info', __('mobile.backend.booking.waitlist_cancelled'));
    }

    public function rescheduleCancel(BookingFlowQueryRequest $request): View
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $data = $this->bookingFlowService->getRescheduleCancelData($code, $id);

        return view('mobile.booking.reschedule-cancel', compact('data'));
    }

    /**
     * Initiate an electronic payment session for the authenticated patient.
     */
    public function initiatePaymobPayment(Request $request): JsonResponse
    {
        $user = auth('patient')->user()
            ?? $request->user('sanctum')
            ?? $request->user()
            ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);

        if (! ($user instanceof \App\Models\Patient) && ! ($user instanceof \Modules\Patient\Models\Patient)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.login_to_pay')], 401);
        }

        $appointmentId = $request->integer('appointment_id');
        if ($appointmentId < 1) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.appointment_id_required')], 422);
        }

        $method = (string) $request->input('method', 'paymob_card');
        if (! in_array($method, ['paymob_card', 'paymob_wallet', 'paymob_cash'], true)) {
            return $this->mobileApiResponse(['success' => false, 'message' => __('mobile.backend.booking.unsupported_payment_method')], 422);
        }

        $channel = match ($method) {
            'paymob_wallet' => 'wallet',
            'paymob_cash' => 'paymob_cash',
            default => 'card',
        };
        $result = app(\App\Services\Booking\AppointmentService::class)
            ->initiatePatientPayment($appointmentId, $user, $channel);

        if (! ($result['success'] ?? false)) {
            return $this->mobileApiResponse($result, $result['status_code'] ?? 422);
        }

        $payment = $result['data'] ?? [];
        $mode = (string) ($payment['gateway_mode'] ?? '');
        if (! in_array($mode, ['sandbox_test', 'production_live'], true)) {
            return $this->mobileApiResponse([
                'status' => 'error',
                'success' => false,
                'message' => __('mobile.backend.booking.invalid_gateway_mode'),
            ], 502);
        }

        if ($mode === 'production_live' && ! app()->isProduction()) {
            return $this->mobileApiResponse([
                'status' => 'error',
                'success' => false,
                'message' => __('mobile.backend.booking.live_payment_non_prod'),
            ], 502);
        }

        $isLive = $mode === 'production_live';
        $isSandbox = $mode === 'sandbox_test';
        $isSandboxMock = false;

        return $this->mobileApiResponse(new MobilePaymobInitiationResource([
            'is_live' => $isLive && ! empty($payment['redirect_url']),
            'is_sandbox' => $isSandbox,
            'is_sandbox_mock' => $isSandboxMock,
            'mode' => $mode,
            'gateway' => 'paymob',
            'order_id' => $payment['appointment_id'] ?? $appointmentId,
            'iframe_url' => $payment['redirect_url'] ?? null,
            'redirect_url' => $payment['redirect_url'] ?? null,
            'payment_token' => $payment['payment_token'] ?? null,
            'method' => $method,
            'message' => $result['message'] ?? ($isSandboxMock ? __('mobile.backend.booking.sandbox_session_created') : __('mobile.backend.booking.live_session_created')),
        ]), $result['status_code'] ?? 200);
    }
}
