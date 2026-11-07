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

    public function homeVisit(): View
    {
        $data = $this->bookingFlowService->getHomeVisitData();

        return view('mobile.booking.home-visit', compact('data'));
    }

    public function payment(BookingFlowQueryRequest $request): View|\Illuminate\Http\RedirectResponse
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');

        $appointment = $this->bookingFlowService->resolveAppointment($code, $id ? (int) $id : null);
        if (! $appointment && ($code !== null || $id !== null)) {
            abort(404, 'الموعد غير موجود أو لا تملك صلاحية الوصول إليه.');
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

        if ($appointment->payment_status !== 'paid') {
            $appointment->payment_method = $method;
            $appointment->save();
        }

        return response()->json([
            'success' => true,
            'status' => 'success',
            'payment_method' => $appointment->payment_method,
            'message' => 'تم تثبيت طريقة الدفع بنجاح.',
            'redirect_url' => route('mobile.booking.success', [
                'booking_code' => $appointment->booking_code,
                'appointment_id' => $appointment->id,
                'payment_method' => $appointment->payment_method,
            ]),
        ]);
    }

    public function appointmentDetails(BookingFlowQueryRequest $request): View
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $data = $this->bookingFlowService->getAppointmentDetailsData($code, $id);

        return view('mobile.booking.appointment-details', compact('data'));
    }

    public function queueTracker(BookingFlowQueryRequest $request): View
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $data = $this->bookingFlowService->getQueueTrackerData($code, $id ? (int) $id : null);

        return view('mobile.booking.queue-tracker', compact('data'));
    }

    public function waitlist(): View
    {
        $data = $this->bookingFlowService->getWaitlistData();

        return view('mobile.booking.waitlist', compact('data'));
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
        $user = $request->user();
        if (! $user instanceof \App\Models\Patient) {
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

        return response()->json([
            'status' => 'success',
            'success' => true,
            'is_live' => ! empty($payment['redirect_url']),
            'gateway' => 'paymob',
            'order_id' => $payment['appointment_id'] ?? $appointmentId,
            'iframe_url' => $payment['redirect_url'] ?? null,
            'redirect_url' => $payment['redirect_url'] ?? null,
            'payment_token' => $payment['payment_token'] ?? null,
            'method' => $method,
            'message' => $result['message'] ?? 'تم إنشاء جلسة الدفع الإلكتروني بنجاح.',
        ], $result['status_code'] ?? 200);
    }
}
