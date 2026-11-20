<?php

declare(strict_types=1);

namespace Modules\Payment\Gateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\DTO\PaymentResponse;
use Modules\Payment\DTO\WebhookResult;

class PaymobGateway implements PaymentGatewayInterface
{
    protected array $credentials = [];

    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.paymob.base_url', 'https://accept.paymob.com/api');
    }

    public function getName(): string
    {
        return 'paymob';
    }

    public function isSandbox(): bool
    {
        $apiKey = (string) ($this->credentials['api_key'] ?? config('services.paymob.api_key', ''));
        $extraSettings = $this->credentials['extra_settings'] ?? [];
        $mode = $extraSettings['mode'] ?? $this->credentials['mode'] ?? config('services.paymob.mode');

        if (! empty($mode)) {
            return in_array(strtolower((string) $mode), ['test', 'sandbox'], true);
        }

        if (str_contains($apiKey, 'mock') || str_contains($apiKey, 'test') || str_contains($apiKey, 'sandbox')) {
            return true;
        }

        return ! app()->isProduction();
    }

    public function setCredentials(array $credentials): self
    {
        $this->credentials = $credentials;
        if (! empty($credentials['base_url'])) {
            $this->baseUrl = $credentials['base_url'];
        }

        return $this;
    }

    public function initiatePayment(PaymentPayload $payload): PaymentResponse
    {
        $apiKey = $this->credentials['api_key'] ?? config('services.paymob.api_key', '');
        $integrationId = ($payload->paymentMethodType === 'wallet')
            ? ($this->credentials['integration_id_wallet'] ?? $this->credentials['integration_id_card'] ?? '')
            : ($this->credentials['integration_id_card'] ?? '');
        $iframeId = $this->credentials['iframe_id'] ?? '';

        if (empty($apiKey) || empty($integrationId)) {
            return PaymentResponse::failed('بيانات الربط مع Paymob غير مكتملة لهذه العيادة.');
        }

        if (str_contains($apiKey, 'mock')) {
            $mockOrderId = (string) (500000 + (int) $payload->orderId);
            $mockToken = 'mock_paymob_token_'.bin2hex(random_bytes(16));
            $mockIframeUrl = "https://accept.paymob.com/api/acceptance/iframes/{$iframeId}?payment_token={$mockToken}";

            return PaymentResponse::success(
                redirectUrl: $mockIframeUrl,
                paymentToken: $mockToken,
                gatewayOrderId: $mockOrderId,
                message: 'تم تجهيز رابط الدفع بنجاح',
                rawData: [
                    'token' => $mockToken,
                    'order_id' => $mockOrderId,
                    'iframe_id' => $iframeId,
                    'sandbox_mock' => true,
                    'is_sandbox' => true,
                    'mode' => 'sandbox_simulation',
                ]
            );
        }

        try {
            // 1. Authenticate with Paymob
            $http = Http::timeout(15)->connectTimeout(5);

            $authResponse = $http->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $apiKey,
            ]);

            if (! $authResponse->successful()) {
                Log::error('Paymob Auth Request Failed', ['status' => $authResponse->status()]);

                return PaymentResponse::failed('فشل التحقق من مفتاح API مع بوابة Paymob.');
            }

            $authToken = $authResponse->json('token');

            // 2. Create Order on Paymob
            $orderResponse = $http->post("{$this->baseUrl}/ecommerce/orders", [
                'auth_token' => $authToken,
                'delivery_needed' => false,
                'amount_cents' => $payload->getAmountInCents(),
                'currency' => $payload->currency,
                'merchant_order_id' => $payload->orderId,
            ]);

            if (! $orderResponse->successful()) {
                Log::error('Paymob Order Creation Failed', ['status' => $orderResponse->status()]);

                return PaymentResponse::failed('فشل تسجيل طلب الدفع لدى Paymob.');
            }

            $paymobOrderId = (string) $orderResponse->json('id');

            // 3. Generate Payment Key
            $nameParts = explode(' ', trim($payload->customerName), 2);
            $firstName = $nameParts[0] ?: 'Patient';
            $lastName = $nameParts[1] ?? 'User';

            $keyResponse = $http->post("{$this->baseUrl}/acceptance/payment_keys", [
                'auth_token' => $authToken,
                'amount_cents' => $payload->getAmountInCents(),
                'expiration' => 3600,
                'order_id' => (int) $paymobOrderId,
                'billing_data' => [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => ! empty($payload->customerEmail) ? $payload->customerEmail : 'patient@myclinic.com',
                    'phone_number' => ! empty($payload->customerPhone) ? $payload->customerPhone : '+201000000000',
                    'apartment' => 'NA',
                    'floor' => 'NA',
                    'street' => 'NA',
                    'building' => 'NA',
                    'postal_code' => 'NA',
                    'city' => 'Cairo',
                    'country' => 'EG',
                    'state' => 'Cairo',
                ],
                'currency' => $payload->currency,
                'integration_id' => (int) $integrationId,
            ]);

            if (! $keyResponse->successful()) {
                Log::error('Paymob Payment Key Generation Failed', ['status' => $keyResponse->status()]);

                return PaymentResponse::failed('فشل استخراج مفتاح السداد من Paymob.');
            }

            $paymentKey = (string) $keyResponse->json('token');

            // 4. Build Redirect or iFrame URL
            $redirectUrl = ! empty($iframeId)
                ? "https://accept.paymob.com/api/acceptance/iframes/{$iframeId}?payment_token={$paymentKey}"
                : "https://accept.paymob.com/standalone?payment_token={$paymentKey}";

            $isSandbox = $this->isSandbox();
            $mode = $isSandbox ? 'sandbox_test' : 'production_live';

            return PaymentResponse::success(
                redirectUrl: $redirectUrl,
                paymentToken: $paymentKey,
                gatewayOrderId: $paymobOrderId,
                message: 'تم تجهيز رابط الدفع بنجاح',
                rawData: [
                    'order_id' => $paymobOrderId,
                    'payment_token' => $paymentKey,
                    'is_sandbox' => $isSandbox,
                    'sandbox_mock' => false,
                    'mode' => $mode,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Paymob payment initiation exception', [
                'exception' => get_class($e),
            ]);

            return PaymentResponse::failed('حدث خطأ غير متوقع أثناء معالجة طلب الدفع. يرجى المحاولة مرة أخرى لاحقاً.');
        }
    }

    public function verifyWebhook(array $payload, ?string $signature): bool
    {
        $hmacSecret = $this->credentials['hmac_secret'] ?? config('services.paymob.hmac_secret', '');

        // A webhook must never be accepted without a real shared secret and
        // a provider signature. Tests should configure an explicit test
        // secret instead of relying on a fail-open bypass.
        if (empty($hmacSecret) || $hmacSecret === 'mock_hmac_secret' || empty($signature)) {
            return false;
        }

        $data = $payload['obj'] ?? $payload;

        $string = ($data['amount_cents'] ?? '').
                  ($data['created_at'] ?? '').
                  ($data['currency'] ?? '').
                  ($data['error_occured'] ?? '').
                  ($data['has_parent_transaction'] ?? '').
                  ($data['id'] ?? '').
                  ($data['integration_id'] ?? '').
                  ($data['is_3d_secure'] ?? '').
                  ($data['is_auth'] ?? '').
                  ($data['is_capture'] ?? '').
                  ($data['is_refunded'] ?? '').
                  ($data['is_standalone_payment'] ?? '').
                  ($data['is_voided'] ?? '').
                  (is_array($data['order'] ?? null) ? ($data['order']['id'] ?? '') : ($data['order'] ?? '')).
                  ($data['owner'] ?? '').
                  ($data['pending'] ?? '').
                  ($data['source_data_pan'] ?? ($data['source_data']['pan'] ?? '')).
                  ($data['source_data_sub_type'] ?? ($data['source_data']['sub_type'] ?? '')).
                  ($data['source_data_type'] ?? ($data['source_data']['type'] ?? '')).
                  ($data['success'] ?? '');

        $calculated = hash_hmac('sha512', $string, $hmacSecret);

        return hash_equals($calculated, $signature);
    }

    public function parseWebhookPayload(array $payload): WebhookResult
    {
        $data = $payload['obj'] ?? $payload;

        $isSuccess = filter_var($data['success'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $transactionId = (string) ($data['id'] ?? '');
        $orderData = $data['order'] ?? null;
        $orderId = is_array($orderData) ? (string) ($orderData['id'] ?? '') : (string) ($orderData ?? '');
        $amountCents = (int) ($data['amount_cents'] ?? 0);
        $amount = round($amountCents / 100, 2);
        $currency = (string) ($data['currency'] ?? 'EGP');

        $sourceType = $data['source_data']['type'] ?? $data['source_data_type'] ?? 'card';
        $paymentMethod = str_contains(strtolower((string) $sourceType), 'wallet') ? 'wallet' : 'card';

        if (! $isSuccess) {
            $errorMessage = $data['data']['message'] ?? 'فشلت عملية السداد لدى Paymob.';

            return WebhookResult::failure($errorMessage, $payload);
        }

        return WebhookResult::success(
            transactionId: $transactionId,
            gatewayOrderId: $orderId,
            amount: $amount,
            currency: $currency,
            paymentMethod: $paymentMethod,
            rawPayload: $payload,
        );
    }

    public function testConnection(): array
    {
        $apiKey = $this->credentials['api_key'] ?? '';
        if (empty($apiKey)) {
            return ['success' => false, 'message' => 'يرجى إدخال Paymob API Key أولاً.'];
        }

        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $apiKey,
            ]);

            if ($response->successful() && ! empty($response->json('token'))) {
                return [
                    'success' => true,
                    'message' => 'تم الاتصال بسيرفرات Paymob بنجاح! المفتاح صالح ومؤكد.',
                ];
            }

            return [
                'success' => false,
                'message' => 'فشل التحقق من مفتاح Paymob لدى مزود الخدمة.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'تعذر الوصول لسيرفرات Paymob. يرجى المحاولة مرة أخرى لاحقاً.',
            ];
        }
    }

    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array
    {
        $apiKey = $this->credentials['api_key'] ?? '';
        if (empty($apiKey)) {
            return ['success' => false, 'message' => 'بيانات بوابة الدفع غير مكتملة.'];
        }

        try {
            $authResponse = Http::timeout(10)->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $apiKey,
            ]);

            if (! $authResponse->successful()) {
                return ['success' => false, 'message' => 'فشل التوثيق لدى Paymob أثناء طلب الاسترداد.'];
            }

            $token = $authResponse->json('token');

            $refundResponse = Http::timeout(10)->post("{$this->baseUrl}/acceptance/void_refund/refund", [
                'auth_token' => $token,
                'transaction_id' => $transactionId,
                'amount_cents' => (int) round($amount * 100),
            ]);

            if ($refundResponse->successful() && ($refundResponse->json('success') === true || ! empty($refundResponse->json('id')))) {
                return [
                    'success' => true,
                    'transaction_id' => (string) ($refundResponse->json('id') ?? $transactionId),
                    'message' => 'تم استرداد المبلغ بنجاح عبر Paymob.',
                ];
            }

            return [
                'success' => false,
                'message' => 'فشل استرداد المبلغ عبر بوابة الدفع.',
            ];
        } catch (\Throwable $e) {
            Log::error('Paymob refund exception', [
                'exception' => get_class($e),
            ]);

            return ['success' => false, 'message' => 'حدث خطأ أثناء الاتصال ببوابة الدفع.'];
        }
    }

    public function inquireTransaction(string $transactionId): ?array
    {
        $apiKey = $this->credentials['api_key'] ?? '';
        if (empty($apiKey)) {
            return null;
        }

        try {
            $authResponse = Http::timeout(10)->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $apiKey,
            ]);

            if (! $authResponse->successful()) {
                return null;
            }

            $token = $authResponse->json('token');

            $response = Http::timeout(10)->get("{$this->baseUrl}/acceptance/transactions/{$transactionId}", [
                'token' => $token,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('Paymob transaction inquiry exception', [
                'exception' => get_class($e),
            ]);

            return null;
        }
    }
}
