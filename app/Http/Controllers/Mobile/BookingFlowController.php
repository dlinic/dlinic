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

    public function payment(BookingFlowQueryRequest $request): View
    {
        $code = $request->validated('booking_code') ?? $request->validated('code');
        $id = $request->validated('appointment_id');
        $data = $this->bookingFlowService->getBookingPaymentData(null, $code, $id);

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
        $data = $this->bookingFlowService->getQueueTrackerData();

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
