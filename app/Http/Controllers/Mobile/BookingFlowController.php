<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\Booking\BookingFlowQueryRequest;
use App\Services\Mobile\BookingFlowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingFlowController extends Controller
{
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
            abort(404, 'الموعد غير موجود أو لا تملك صلاحية الوصول إليه.');
        }
        if (! $appointment) {
            return redirect()->route('mobile.appointments')->with('warning', 'يرجى اختيار الموعد المراد سداده أولاً.');
        }
        if ($appointment && $appointment->payment_status === 'paid') {
            return redirect()->route('mobile.booking.success', [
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
            abort(404, 'لا يوجد حجز مرتبط بهذه الصفحة.');
        }

        $paymentMethod = $request->validated('payment_method') ?? $request->query('payment_method');
        if ($paymentMethod && in_array($paymentMethod, ['cash', 'paymob_kiosk', 'paymob_wallet', 'paymob_card', 'paymob_instapay', 'paymob_valu'], true)) {
            if ($appointment->payment_status !== 'paid' && $appointment->payment_method !== $paymentMethod) {
                $appointment->payment_method = $paymentMethod;
                $appointment->save();
            }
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

        if (! in_array($method, ['cash', 'paymob_kiosk', 'paymob_wallet', 'paymob_card', 'paymob_instapay', 'paymob_valu'], true)) {
            return response()->json(['success' => false, 'message' => 'طريقة الدفع غير صالحة.'], 422);
        }

        $appointment = $this->bookingFlowService->resolveAppointment($code, $id > 0 ? $id : null);
        if (! $appointment) {
            return response()->json(['success' => false, 'message' => 'الموعد غير موجود أو لا تملك صلاحية الوصول إليه.'], 404);
        }

        // Live verification: Ensure electronic payments are active and configured for this clinic
        $clinic = $appointment->clinic;
        if ($method !== 'cash' && (! $clinic || ! $clinic->hasOnlinePaymentsEnabled())) {
            return response()->json([
                'success' => false,
                'message' => 'الدفع الإلكتروني غير متاح حالياً لهذه العيادة أو لم يتم ربط الحساب البنكي بعد. يرجى اختيار الدفع عند الوصول (كاش).',
            ], 422);
        }

        if ($appointment->payment_status !== 'paid') {
            try {
                $couponCode = trim((string) $request->input('coupon_code', ''));
                $couponService = app(\App\Services\Coupons\AppointmentCouponService::class);
                $couponService->apply($appointment, $couponCode !== '' ? $couponCode : null, $method === 'cash');
                $appointment->refresh();
                $finalTotal = max(0, round((float) ($appointment->service?->price ?? 0) - (float) ($appointment->coupon_discount ?? 0), 2));
                if ($method !== 'cash' && $finalTotal <= 0) {
                    $couponService->consume($appointment);
                    $appointment->status = 'confirmed';
                    $appointment->payment_status = 'paid';
                    $appointment->paid_amount = 0;
                }
                $appointment->payment_method = $method;
                $appointment->save();
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json(['success' => false, 'message' => $e->errors()['coupon_code'][0] ?? 'الكوبون غير صالح.'], 422);
            }
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'payment_method' => $appointment->payment_method,
            'total' => max(0, round((float) ($appointment->service?->price ?? 0) - (float) ($appointment->coupon_discount ?? 0), 2)),
            'coupon_discount' => (float) ($appointment->coupon_discount ?? 0),
            'message' => 'تم تثبيت طريقة الدفع بنجاح.',
            'redirect_url' => route('mobile.booking.success', [
                'booking_code' => $appointment->booking_code,
                'appointment_id' => $appointment->id,
                'payment_method' => $appointment->payment_method,
            ]),
        ]);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_code' => ['nullable', 'string', 'max:80'],
            'appointment_id' => ['nullable', 'integer', 'min:1'],
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);
        $appointment = $this->bookingFlowService->resolveAppointment($validated['booking_code'] ?? null, isset($validated['appointment_id']) ? (int) $validated['appointment_id'] : null);
        if (! $appointment) return response()->json(['success' => false, 'message' => 'الموعد غير موجود أو لا تملك صلاحية الوصول إليه.'], 404);
        try {
            $quote = app(\App\Services\Coupons\AppointmentCouponService::class)->quote($appointment, $validated['coupon_code']);
            return response()->json(['success' => true, 'data' => $quote]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->errors()['coupon_code'][0] ?? 'الكوبون غير صالح.'], 422);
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
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('mobile.booking.queue-tracker', compact('data'));
    }

    public function waitlist(Request $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('mobile.booking.queue-tracker', $request->query());
    }

    public function joinWaitlist(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'doctor_id' => ['nullable', 'integer', 'exists:clinic_staff,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $patient = auth('patient')->user();
        if (! $patient) {
            return redirect()->route('mobile.login')->with('warning', 'يرجى تسجيل الدخول أولاً للانضمام لقائمة الانتظار.');
        }

        $clinicId = session('active_clinic_id') ?? $patient->clinic_id ?? 1;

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

        return redirect()->route('mobile.booking.waitlist')->with('success', 'تم تسجيلك في قائمة الانتظار الذكية بنجاح! سيصلك تنبيه فور توفر موعد شاغر.');
    }

    public function cancelWaitlist(Request $request): \Illuminate\Http\RedirectResponse
    {
        $patient = auth('patient')->user();
        if ($patient) {
            \App\Models\AppointmentWaitlist::withoutGlobalScopes()
                ->where('patient_id', $patient->id)
                ->whereIn('status', ['pending', 'notified'])
                ->update(['status' => 'cancelled']);
        }

        return redirect()->route('mobile.booking.waitlist')->with('info', 'تم إلغاء تسجيلك في قائمة الانتظار.');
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
            return response()->json(['success' => false, 'message' => 'يجب تسجيل دخول المريض لإتمام السداد.'], 401);
        }

        $appointmentId = $request->integer('appointment_id');
        if ($appointmentId < 1) {
            return response()->json(['success' => false, 'message' => 'معرف الموعد مطلوب.'], 422);
        }

        $method = (string) $request->input('method', 'paymob_card');
        if (! in_array($method, ['paymob_card', 'paymob_wallet'], true)) {
            return response()->json(['success' => false, 'message' => 'طريقة الدفع غير مدعومة في هذا المسار.'], 422);
        }

        $channel = $method === 'paymob_wallet' ? 'wallet' : 'card';
        $result = app(\App\Services\Booking\AppointmentService::class)
            ->initiatePatientPayment($appointmentId, $user, $channel);

        if (! ($result['success'] ?? false)) {
            return response()->json($result, $result['status_code'] ?? 422);
        }

        $payment = $result['data'] ?? [];
        $isSandboxMock = (bool) ($payment['is_sandbox_mock'] ?? false);
        $isSandbox = (bool) ($payment['is_sandbox'] ?? $isSandboxMock);
        $mode = (string) ($payment['gateway_mode'] ?? ($isSandboxMock ? 'sandbox_simulation' : ($isSandbox ? 'sandbox_test' : 'production_live')));

        return response()->json([
            'status' => 'success',
            'success' => true,
            'is_live' => $mode === 'production_live' && ! empty($payment['redirect_url']),
            'is_sandbox' => $isSandbox,
            'is_sandbox_mock' => $isSandboxMock,
            'mode' => $mode,
            'gateway' => 'paymob',
            'order_id' => $payment['appointment_id'] ?? $appointmentId,
            'iframe_url' => $payment['redirect_url'] ?? null,
            'redirect_url' => $payment['redirect_url'] ?? null,
            'payment_token' => $payment['payment_token'] ?? null,
            'method' => $method,
            'message' => $result['message'] ?? ($isSandboxMock ? 'تم إنشاء جلسة دفع تجريبية (Sandbox).' : 'تم إنشاء جلسة الدفع الإلكتروني بنجاح.'),
        ], $result['status_code'] ?? 200);
    }
}
