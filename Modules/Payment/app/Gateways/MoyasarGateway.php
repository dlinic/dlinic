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

    public function resolveMode(): ?string
    {
        $extra = $this->credentials['extra_settings'] ?? [];
        $raw = $this->credentials['mode']
            ?? $extra['mode']
            ?? $extra['environment']
            ?? config('services.moyasar.mode');

        if (! empty($raw) && is_string($raw)) {
            $normalized = strtolower(trim($raw));

            return match ($normalized) {
                'mock', 'simulation', 'sandbox_simulation' => 'sandbox_simulation',
                'sandbox', 'test', 'sandbox_test' => 'sandbox_test',
                'production', 'live', 'production_live' => 'production_live',
                default => null,
            };
        }

        if ($raw !== null && $raw !== '') {
            return null;
        }

        $sandboxKey = $this->credentials['sandbox_api_key']
            ?? $extra['sandbox_api_key']
            ?? config('services.moyasar.sandbox_api_key');
        $productionKey = $this->credentials['production_api_key']
            ?? $extra['production_api_key']
            ?? config('services.moyasar.production_api_key');

        if (! empty($sandboxKey) && empty($productionKey)) {
            return 'sandbox_test';
        }
        if (! empty($productionKey) && empty($sandboxKey)) {
            return 'production_live';
        }

        // For legacy generic keys, infer only when the provider prefix is unambiguous.
        $apiKey = (string) ($this->credentials['api_key'] ?? config('services.moyasar.api_key', ''));
        if (str_starts_with($apiKey, 'sk_test_')) {
            return 'sandbox_test';
        }
        if (str_starts_with($apiKey, 'sk_live_')) {
            return 'production_live';
        }

        return null;
    }

    /** Resolve credentials strictly for the selected mode. */
    public function resolveActiveCredentials(): array
    {
        $mode = $this->resolveMode();
        $invalid = static fn (?string $resolvedMode, string $message): array => [
            'mode' => $resolvedMode,
            'valid' => false,
            'error' => $message,
            'api_key' => null,
            'hmac_secret' => null,
        ];

        if ($mode === null) {
            return $invalid(null, 'وضع بوابة Moyasar غير محدد أو غير صالح.');
        }

        if ($mode === 'sandbox_simulation') {
            return [
                'mode' => $mode,
                'valid' => true,
                'error' => null,
                'api_key' => null,
                'hmac_secret' => null,
            ];
        }

        if ($mode === 'production_live' && ! app()->isProduction()) {
            return $invalid($mode, 'غير مسموح باستخدام وضع الدفع الحي لبوابة Moyasar في هذه البيئة التجريبية.');
        }

        $extra = $this->credentials['extra_settings'] ?? [];
        if ($mode === 'sandbox_test') {
            $apiKey = $this->credentials['sandbox_api_key']
                ?? $extra['sandbox_api_key']
                ?? config('services.moyasar.sandbox_api_key');
            $hmacSecret = $this->credentials['sandbox_hmac_secret']
                ?? $extra['sandbox_hmac_secret']
                ?? config('services.moyasar.sandbox_hmac_secret');
        } else {
            $apiKey = $this->credentials['production_api_key']
                ?? $extra['production_api_key']
                ?? config('services.moyasar.production_api_key')
                ?? $this->credentials['api_key']
                ?? config('services.moyasar.api_key');
            $hmacSecret = $this->credentials['production_hmac_secret']
                ?? $extra['production_hmac_secret']
                ?? config('services.moyasar.production_hmac_secret')
                ?? $this->credentials['hmac_secret']
                ?? config('services.moyasar.hmac_secret');
        }

        $keyMode = match (true) {
            is_string($apiKey) && str_starts_with($apiKey, 'sk_test_') => 'sandbox_test',
            is_string($apiKey) && str_starts_with($apiKey, 'sk_live_') => 'production_live',
            default => null,
        };

        if ($keyMode !== null && $keyMode !== $mode) {
            return $invalid($mode, 'مفتاح Moyasar لا يطابق وضع البوابة المحدد.');
        }

        if (empty($apiKey)) {
            return $invalid($mode, $mode === 'sandbox_test'
                ? 'مفتاح Sandbox المخصص لبوابة Moyasar غير متوفر.'
                : 'مفتاح Production المخصص لبوابة Moyasar غير متوفر.');
        }

        return [
            'mode' => $mode,
            'valid' => true,
            'error' => null,
            'api_key' => $apiKey,
            'hmac_secret' => $hmacSecret ?: null,
        ];
    }

    public function isSandbox(): bool
    {
        return in_array($this->resolveMode(), ['sandbox_test', 'sandbox_simulation'], true);
    }

    public function setCredentials(array $credentials): self
    {
        $this->credentials = $credentials;
        if (! empty($credentials['base_url'])) {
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
        $credentials = $this->resolveActiveCredentials();
        if (! $credentials['valid']) {
            return PaymentResponse::failed($credentials['error']);
        }

        $mode = $credentials['mode'];

        $currency = $payload->currency ?: ($this->credentials['currency'] ?? 'SAR');
        $amountHalalas = (int) round($payload->amount * 100);

        if ($mode === 'sandbox_simulation') {
            $mockInvoiceId = 'inv_mock_'.bin2hex(random_bytes(8));
            $mockUrl = "https://api.moyasar.com/v1/invoices/{$mockInvoiceId}";

            return PaymentResponse::success(
                redirectUrl: $mockUrl,
                paymentToken: $mockInvoiceId,
                gatewayOrderId: $mockInvoiceId,
                message: 'تم إنشاء فاتورة السداد لدى Moyasar بنجاح (محاكاة محلية)',
                rawData: [
                    'id' => $mockInvoiceId,
                    'status' => 'initiated',
                    'amount' => $amountHalalas,
                    'currency' => $currency,
                    'mode' => 'sandbox_simulation',
                    'is_live' => false,
                    'is_sandbox' => true,
                    'sandbox_mock' => true,
                ]
            );
        }

        $apiKey = $credentials['api_key'];

        try {
            // Moyasar Invoices API creates a ready-to-pay checkout page with Apple Pay & Mada support
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(15)
                ->connectTimeout(5)
                ->post("{$this->baseUrl}/invoices", [
                    'amount' => $amountHalalas,
                    'currency' => $currency,
                    'description' => "حجز موعد #{$payload->orderId} - عيادة طبيب",
                    'callback_url' => $payload->redirectUrl ?? url('/api/v1/payments/moyasar/callback'),
                    'back_url' => $payload->redirectUrl ?? url('/mobile/booking/payment'),
                    'metadata' => array_merge([
                        'order_id' => $payload->orderId,
                        'clinic_id' => $payload->clinicId,
                        'patient_id' => $payload->patientId,
                        'appointment_id' => $payload->appointmentId,
                        'customer_name' => $payload->customerName,
                        'customer_phone' => $payload->customerPhone,
                    ], $payload->extra),
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $invoiceUrl = $data['url'] ?? null;
                $invoiceId = (string) ($data['id'] ?? '');

                $isLive = ($mode === 'production_live');

                return PaymentResponse::success(
                    redirectUrl: $invoiceUrl,
                    paymentToken: $invoiceId,
                    gatewayOrderId: $invoiceId,
                    message: 'تم إنشاء فاتورة السداد لدى Moyasar بنجاح',
                    rawData: array_merge($data, [
                        'mode' => $mode,
                        'is_live' => $isLive,
                        'is_sandbox' => ! $isLive,
                        'sandbox_mock' => false,
                    ])
                );
            }

            Log::error('Moyasar Invoice Creation Failed', [
                'status' => $response->status(),
            ]);

            return PaymentResponse::failed('فشل إنشاء جلسة الدفع لدى بوابة Moyasar.');
        } catch (\Throwable $e) {
            Log::error('Moyasar payment initiation exception', [
                'exception' => get_class($e),
            ]);

            return PaymentResponse::failed('تعذر الاتصال ببوابة Moyasar. يرجى المحاولة مرة أخرى لاحقاً.');
        }
    }

    /**
     * Verify Webhook signature / token from Moyasar.
     */
    public function verifyWebhook(array $payload, ?string $signature): bool
    {
        $credentials = $this->resolveActiveCredentials();
        if (! $credentials['valid'] || $credentials['mode'] === 'sandbox_simulation') {
            return false;
        }

        $secret = $credentials['hmac_secret'] ?? null;
        if (empty($secret) || empty($signature)) {
            return false;
        }

        return hash_equals((string) $secret, (string) $signature);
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
            $sourceType === 'applepay' => 'applepay',
            $sourceType === 'stcpay' => 'stcpay',
            $sourceType === 'sadad' => 'sadad',
            $company === 'mada' => 'mada',
            default => 'creditcard',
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

        $errMsg = $payload['source']['message'] ?? $payload['message'] ?? __('فشلت عملية الدفع لدى Moyasar');

        return WebhookResult::failure($errMsg, $payload);
    }

    /**
     * Test connection to Moyasar API using Secret Key.
     */
    public function testConnection(): array
    {
        $credentials = $this->resolveActiveCredentials();
        if (! $credentials['valid']) {
            return ['success' => false, 'message' => $credentials['error']];
        }

        if ($credentials['mode'] === 'sandbox_simulation') {
            return ['success' => true, 'message' => __('إعداد محاكاة Moyasar يعمل محلياً.')];
        }

        $apiKey = $credentials['api_key'];

        try {
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(10)
                ->connectTimeout(5)
                ->get("{$this->baseUrl}/payments", ['limit' => 1]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => __('تم الاتصال بسيرفرات Moyasar بنجاح! المفتاح صالح ومؤكد.'),
                ];
            }

            return [
                'success' => false,
                'message' => __('فشل التحقق من مفتاح Moyasar.'),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => __('تعذر الاتصال بسيرفرات Moyasar. يرجى المحاولة مرة أخرى لاحقاً.'),
            ];
        }
    }

    /**
     * Refund a paid transaction via Moyasar.
     */
    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array
    {
        $credentials = $this->resolveActiveCredentials();
        if (! $credentials['valid']) {
            return ['success' => false, 'message' => $credentials['error']];
        }

        if ($credentials['mode'] === 'sandbox_simulation') {
            return [
                'success' => true,
                'transaction_id' => 'mock_rf_'.bin2hex(random_bytes(6)),
                'message' => __('تم تنفيذ الاسترداد في محاكاة Moyasar المحلية.'),
            ];
        }

        $apiKey = $credentials['api_key'];

        try {
            $amountHalalas = (int) round($amount * 100);
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(15)
                ->connectTimeout(5)
                ->post("{$this->baseUrl}/payments/{$transactionId}/refund", [
                    'amount' => $amountHalalas,
                    'reason' => $reason ?? 'طلب استرداد حجز موعد',
                ]);

            if ($response->successful() && in_array($response->json('status'), ['refunded', 'paid', 'initiated'], true)) {
                return [
                    'success' => true,
                    'transaction_id' => (string) ($response->json('id') ?? $transactionId),
                    'message' => __('تم استرداد المبلغ بنجاح عبر Moyasar.'),
                    'raw_data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'message' => __('فشل استرداد المبلغ من Moyasar.'),
            ];
        } catch (\Throwable $e) {
            Log::error('Moyasar refund exception', [
                'exception' => get_class($e),
            ]);

            return ['success' => false, 'message' => __('حدث خطأ أثناء طلب الاسترداد من Moyasar.')];
        }
    }

    /**
     * Inquire about payment status by transaction ID.
     */
    public function inquireTransaction(string $transactionId): ?array
    {
        $credentials = $this->resolveActiveCredentials();
        if (! $credentials['valid'] || $credentials['mode'] === 'sandbox_simulation') {
            return null;
        }

        $apiKey = $credentials['api_key'];

        try {
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(10)
                ->connectTimeout(5)
                ->get("{$this->baseUrl}/payments/{$transactionId}");

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::warning('Moyasar transaction inquiry exception', [
                'exception' => get_class($e),
            ]);

            return null;
        }
    }
}
