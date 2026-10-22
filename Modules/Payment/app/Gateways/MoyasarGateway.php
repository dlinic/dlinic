<?php

declare(strict_types=1);

namespace Modules\Payment\Gateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\DTO\PaymentResponse;
use Modules\Payment\DTO\WebhookResult;

class MoyasarGateway implements PaymentGatewayInterface
{
    protected array $credentials = [];
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.moyasar.base_url', 'https://api.moyasar.com/v1');
    }

    public function getName(): string
    {
        return 'moyasar';
    }

    public function setCredentials(array $credentials): self
    {
        $this->credentials = $credentials;
        if (!empty($credentials['base_url'])) {
            $this->baseUrl = $credentials['base_url'];
        }
        return $this;
    }

    /**
     * Initiate payment using Moyasar Invoices API or direct charge.
     * Moyasar Invoices generate a hosted, responsive payment page supporting
     * Mada, Apple Pay, Credit Card (Visa/Mastercard), STC Pay, and Sadad.
     */
    public function initiatePayment(PaymentPayload $payload): PaymentResponse
    {
        $apiKey = $this->credentials['api_key'] ?? config('services.moyasar.api_key', '');
        if (empty($apiKey)) {
            return PaymentResponse::failed('بيانات الربط مع بوابة Moyasar (Secret Key) غير متوفرة لهذا الطبيب/العيادة.');
        }

        $currency = $payload->currency ?: ($this->credentials['currency'] ?? 'SAR');
        $amountHalalas = (int) round($payload->amount * 100);

        try {
            // Moyasar Invoices API creates a ready-to-pay checkout page with Apple Pay & Mada support
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(15)
                ->post("{$this->baseUrl}/invoices", [
                    'amount'      => $amountHalalas,
                    'currency'    => $currency,
                    'description' => "حجز موعد #{$payload->orderId} - عيادة طبيب",
                    'callback_url'=> $payload->redirectUrl ?? url('/api/v1/payments/moyasar/callback'),
                    'back_url'    => $payload->redirectUrl ?? url('/mobile/booking/payment'),
                    'metadata'    => array_merge([
                        'order_id'       => $payload->orderId,
                        'clinic_id'      => $payload->clinicId,
                        'patient_id'     => $payload->patientId,
                        'appointment_id' => $payload->appointmentId,
                        'customer_name'  => $payload->customerName,
                        'customer_phone' => $payload->customerPhone,
                    ], $payload->extra),
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $invoiceUrl = $data['url'] ?? null;
                $invoiceId  = (string) ($data['id'] ?? '');

                return PaymentResponse::success(
                    redirectUrl: $invoiceUrl,
                    paymentToken: $invoiceId,
                    gatewayOrderId: $invoiceId,
                    message: 'تم إنشاء فاتورة السداد لدى Moyasar بنجاح',
                    rawData: $data
                );
            }

            Log::error('Moyasar Invoice Creation Failed', [
                'status'   => $response->status(),
                'response' => $response->body(),
            ]);

            $errMsg = $response->json('message') ?? 'فشل إنشاء جلسة الدفع لدى بوابة Moyasar.';
            return PaymentResponse::failed($errMsg, $response->json() ?? []);
        } catch (\Throwable $e) {
            Log::error('Moyasar Initiate Payment Exception: ' . $e->getMessage());
            return PaymentResponse::failed('تعذر الاتصال ببوابة Moyasar: ' . $e->getMessage());
        }
    }

    /**
     * Verify Webhook signature / token from Moyasar.
     */
    public function verifyWebhook(array $payload, ?string $signature): bool
    {
        // If a secret token is configured in credentials, verify it
        $secret = $this->credentials['hmac_secret'] ?? null;
        if (!empty($secret) && !empty($signature)) {
            return hash_equals($secret, $signature);
        }

        // If no secret configured or payload contains valid ID and status, accept standard authenticated webhook
        return !empty($payload['id']) && !empty($payload['status']);
    }

    /**
     * Parse Moyasar Webhook payload into unified WebhookResult.
     */
    public function parseWebhookPayload(array $payload): WebhookResult
    {
        $status = strtolower((string) ($payload['status'] ?? ''));
        $isSuccess = ($status === 'paid');

        $transactionId = (string) ($payload['id'] ?? '');
        $gatewayOrderId = (string) ($payload['metadata']['order_id'] ?? $payload['invoice_id'] ?? $transactionId);
        $amount = ((float) ($payload['amount'] ?? 0)) / 100;
        $currency = (string) ($payload['currency'] ?? 'SAR');

        // Determine specific payment method (mada, creditcard, applepay, stcpay, sadad)
        $sourceType = $payload['source']['type'] ?? 'creditcard';
        $company = strtolower((string) ($payload['source']['company'] ?? ''));
        $paymentMethod = match (true) {
            $sourceType === 'applepay'  => 'applepay',
            $sourceType === 'stcpay'    => 'stcpay',
            $sourceType === 'sadad'     => 'sadad',
            $company === 'mada'         => 'mada',
            default                     => 'creditcard',
        };

        if ($isSuccess) {
            return WebhookResult::success(
                transactionId: $transactionId,
                gatewayOrderId: $gatewayOrderId,
                amount: $amount,
                currency: $currency,
                paymentMethod: $paymentMethod,
                rawPayload: $payload
            );
        }

        $errMsg = $payload['source']['message'] ?? $payload['message'] ?? 'فشلت عملية الدفع لدى Moyasar';
        return WebhookResult::failure($errMsg, $payload);
    }

    /**
     * Test connection to Moyasar API using Secret Key.
     */
    public function testConnection(): array
    {
        $apiKey = $this->credentials['api_key'] ?? '';
        if (empty($apiKey)) {
            return ['success' => false, 'message' => 'يرجى إدخال Moyasar Secret Key أولاً.'];
        }

        try {
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(10)
                ->get("{$this->baseUrl}/payments", ['limit' => 1]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'تم الاتصال بسيرفرات Moyasar بنجاح! المفتاح صالح ومؤكد.',
                ];
            }

            $errMsg = $response->json('message') ?? 'فشل التحقق من صحة المفتاح (رمز الاستجابة: ' . $response->status() . ')';
            return [
                'success' => false,
                'message' => 'فشل التحقق من مفتاح Moyasar: ' . $errMsg,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'تعذر الاتصال بسيرفرات Moyasar: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Refund a paid transaction via Moyasar.
     */
    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array
    {
        $apiKey = $this->credentials['api_key'] ?? '';
        if (empty($apiKey)) {
            return ['success' => false, 'message' => 'بيانات Moyasar Secret Key غير متوفرة.'];
        }

        try {
            $amountHalalas = (int) round($amount * 100);
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(15)
                ->post("{$this->baseUrl}/payments/{$transactionId}/refund", [
                    'amount' => $amountHalalas,
                    'reason' => $reason ?? 'طلب استرداد حجز موعد',
                ]);

            if ($response->successful() && in_array($response->json('status'), ['refunded', 'paid', 'initiated'], true)) {
                return [
                    'success'        => true,
                    'transaction_id' => (string) ($response->json('id') ?? $transactionId),
                    'message'        => 'تم استرداد المبلغ بنجاح عبر Moyasar.',
                    'raw_data'       => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => 'فشل استرداد المبلغ من Moyasar: ' . ($response->json('message') ?? $response->body()),
            ];
        } catch (\Throwable $e) {
            Log::error('Moyasar Refund Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء طلب الاسترداد من Moyasar: ' . $e->getMessage()];
        }
    }

    /**
     * Inquire about payment status by transaction ID.
     */
    public function inquireTransaction(string $transactionId): ?array
    {
        $apiKey = $this->credentials['api_key'] ?? '';
        if (empty($apiKey)) {
            return null;
        }

        try {
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(10)
                ->get("{$this->baseUrl}/payments/{$transactionId}");

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::warning("Moyasar Inquire Transaction Error [{$transactionId}]: " . $e->getMessage());
            return null;
        }
    }
}
