<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\Booking\BookingFlowQueryRequest;
use App\Services\Mobile\BookingFlowService;
use App\Services\Payment\PaymobService;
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
        $data = $this->bookingFlowService->getBookingSuccessData($code, $id);

        return view('mobile.booking.success', compact('data'));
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
     * Dynamically initiate electronic payment transaction and return live session data / iFrame URL
     */
    public function initiatePaymobPayment(Request $request): JsonResponse
    {
        $method = $request->input('method', 'paymob_card');
        $amount = (float) $request->input('total', 400);
        $phone = $request->input('phone', '+201099248764');
        $name = $request->input('name', 'Patient');
        $code = $request->input('booking_code', 'APT-'.rand(1000, 9999));
        $appointmentId = $request->input('appointment_id');

        // Handle Moyasar Payment Methods (Mada, Apple Pay, Credit Card, STC Pay, Sadad)
        if (str_starts_with($method, 'moyasar_')) {
            $appointment = $appointmentId ? \App\Models\Appointment::find($appointmentId) : null;
            $doctor = $appointment?->doctor ?? \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();
            $clinic = $appointment?->clinic ?? \App\Models\Clinic::first();

            $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
            $gateway = $doctor ? $paymentManager->forDoctor($doctor, 'moyasar') : $paymentManager->forClinic($clinic, 'moyasar');
            $subMethod = str_replace('moyasar_', '', $method);

            $payload = new \Modules\Payment\DTO\PaymentPayload(
                amount: $amount,
                currency: 'SAR',
                orderId: $code,
                clinicId: $clinic?->id ?? 1,
                appointmentId: $appointment?->id,
                customerName: $name,
                customerPhone: $phone,
                paymentMethodType: $subMethod,
                redirectUrl: route('mobile.booking.success', ['code' => $code, 'method' => $method])
            );

            try {
                $moyasarRes = $gateway->initiatePayment($payload);

                if ($moyasarRes->isSuccess && $moyasarRes->redirectUrl) {
                    return response()->json([
                        'status' => 'success',
                        'is_live' => true,
                        'gateway' => 'moyasar',
                        'order_id' => $moyasarRes->gatewayOrderId,
                        'iframe_url' => $moyasarRes->redirectUrl,
                        'redirect_url' => $moyasarRes->redirectUrl,
                        'method' => $method,
                        'message' => 'تم إنشاء جلسة سداد مشفرة ومباشرة عبر بوابة Moyasar بنجاح',
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Moyasar Payment Initiation Warning: ' . $e->getMessage());
            }

            return response()->json([
                'status' => 'success',
                'is_live' => false,
                'gateway' => 'moyasar',
                'order_id' => 'MOY-' . rand(10000, 99999),
                'method' => $method,
                'message' => 'بيئة سداد Moyasar تجريبية آمنة ونشطة',
            ]);
        }

        $diag = [];
        try {
            $paymobService = app(PaymobService::class);
            $authToken = $paymobService->authenticate();
            $diag['auth_token_preview'] = substr((string) $authToken, 0, 15);

            if ($authToken && ! str_starts_with($authToken, 'mock_token_')) {
                $orderId = $paymobService->createOrder($authToken, $amount, $code.'_'.time());
                $diag['order_id'] = $orderId;

                if ($orderId) {
                    $nameParts = explode(' ', trim($name), 2);
                    $integrationId = $paymobService->getIntegrationIdForMethod($method);
                    $diag['integration_id'] = $integrationId;

                    $paymentKey = $paymobService->getPaymentKey($authToken, $orderId, $amount, [
                        'first_name' => $nameParts[0] ?: 'Patient',
                        'last_name' => $nameParts[1] ?? 'User',
                        'email' => 'patient@myclinic.com',
                        'phone' => $phone,
                    ], $integrationId);
                    $diag['payment_key_preview'] = substr((string) $paymentKey, 0, 15);

                    if ($paymentKey && ! str_starts_with($paymentKey, 'mock_payment_key_')) {
                        // Channel 1: Mobile Wallet Direct Charge
                        if ($method === 'paymob_wallet') {
                            $walletRedirect = $paymobService->payWithWallet($paymentKey, $phone);

                            return response()->json([
                                'status' => 'success',
                                'is_live' => true,
                                'order_id' => $orderId,
                                'payment_key' => $paymentKey,
                                'redirect_url' => $walletRedirect,
                                'method' => $method,
                                'message' => 'تم إرسال طلب السداد للمحفظة الإلكترونية بنجاح',
                            ]);
                        }

                        // Channel 2: Fawry / Aman Kiosk Bill Reference Code
                        if ($method === 'paymob_kiosk') {
                            $kioskData = $paymobService->payWithKiosk($paymentKey);

                            return response()->json([
                                'status' => 'success',
                                'is_live' => true,
                                'order_id' => $orderId,
                                'payment_key' => $paymentKey,
                                'bill_reference' => $kioskData['bill_reference'] ?? null,
                                'expires_at' => $kioskData['expires_at'] ?? null,
                                'method' => $method,
                                'message' => 'تم إصدار كود الدفع الرقمي عبر منافذ التحصيل بنجاح',
                            ]);
                        }

                        // Channel 3: Bank Card (Visa / Mastercard / Meeza) iFrame
                        $iframeId = $paymobService->getIframeId();
                        $iframeUrl = "https://accept.paymob.com/api/acceptance/iframes/{$iframeId}?payment_token={$paymentKey}";

                        return response()->json([
                            'status' => 'success',
                            'is_live' => true,
                            'order_id' => $orderId,
                            'payment_key' => $paymentKey,
                            'iframe_url' => $iframeUrl,
                            'method' => $method,
                            'message' => 'تم إنشاء جلسة دفع إلكتروني مشفرة ومباشرة بنجاح',
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            $diag['exception'] = $e->getMessage();
            \Illuminate\Support\Facades\Log::warning('Dynamic Initiate Payment Warning: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'is_live' => false,
            'iframe_url' => null,
            'method' => $method,
            'diag' => $diag,
            'message' => 'بيئة دفع تجريبية آمنة ونشطة',
        ]);
    }
}
