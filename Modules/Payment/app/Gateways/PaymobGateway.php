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
    public const EGYPT_API_BASE_URL = 'https://accept.paymob.com/api';

    public const EGYPT_INTENTION_URL = 'https://accept.paymob.com/v1/intention/';

    public const EGYPT_UNIFIED_CHECKOUT_URL = 'https://eg.checkout.paymob.com/';

    protected array $credentials = [];

    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.paymob.base_url', self::EGYPT_API_BASE_URL);
    }

    public function getName(): string
    {
        return 'paymob';
    }

    public function resolveMode(): ?string
    {
        $extraSettings = $this->credentials['extra_settings'] ?? [];
        $rawMode = $this->credentials['mode']
            ?? $extraSettings['mode']
            ?? $extraSettings['environment']
            ?? null;

        if (empty($rawMode) || ! is_string($rawMode)) {
            return null;
        }

        $normalized = strtolower(trim($rawMode));

        return match ($normalized) {
            'test', 'sandbox', 'sandbox_test' => 'sandbox_test',
            'live', 'production', 'production_live' => 'production_live',
            default => null,
        };
    }

    public function isSandbox(): bool
    {
        $mode = $this->resolveMode();

        return $mode === 'sandbox_test';
    }

    public function isLive(): bool
    {
        return $this->resolveMode() === 'production_live' && app()->isProduction();
    }

    public function setCredentials(array $credentials): self
    {
        $this->credentials = $credentials;
        if (! empty($credentials['base_url'])) {
            $this->baseUrl = $credentials['base_url'];
        }

        return $this;
    }

    public function resolveActiveCredentials(): array
    {
        $mode = $this->resolveMode();
        if (! $mode) {
            return [
                'mode' => null,
                'valid' => false,
                'error' => __('وضع بوابة Paymob غير محدد أو غير صالح. يرجى مراجعة إعدادات البوابة.'),
                'api_key' => null,
                'secret_key' => null,
                'public_key' => null,
                'integration_id_card' => null,
                'integration_id_wallet' => null,
                'integration_id_cash' => null,
                'iframe_id' => null,
                'hmac_secret' => null,
            ];
        }

        if ($mode === 'production_live') {
            if (! app()->isProduction()) {
                return [
                    'mode' => 'production_live',
                    'valid' => false,
                    'error' => __('غير مسموح باستخدام وضع الدفع الحي في هذه البيئة التجريبية.'),
                    'api_key' => null,
                    'secret_key' => null,
                    'public_key' => null,
                    'integration_id_card' => null,
                    'integration_id_wallet' => null,
                    'integration_id_cash' => null,
                    'iframe_id' => null,
                    'hmac_secret' => null,
                ];
            }

            $extra = $this->credentials['extra_settings'] ?? [];
            $apiKey = $this->credentials['production_api_key']
                ?? $extra['production_api_key']
                ?? $this->credentials['api_key']
                ?? null;

            $cardId = $this->credentials['production_integration_id_card']
                ?? $extra['production_integration_id_card']
                ?? $this->credentials['integration_id_card']
                ?? null;

            $walletId = $this->credentials['production_integration_id_wallet']
                ?? $extra['production_integration_id_wallet']
                ?? $this->credentials['integration_id_wallet']
                ?? null;

            $cashId = $this->credentials['production_integration_id_cash']
                ?? $extra['production_integration_id_cash']
                ?? $this->credentials['integration_id_cash']
                ?? null;

            $iframeId = $this->credentials['production_iframe_id']
                ?? $extra['production_iframe_id']
                ?? $this->credentials['iframe_id']
                ?? null;

            $hmacSecret = $this->credentials['production_hmac_secret']
                ?? $extra['production_hmac_secret']
                ?? $this->credentials['hmac_secret']
                ?? null;

            $valid = ! empty($apiKey)
                && (! empty($cardId) || ! empty($walletId) || ! empty($cashId))
                && ! empty($hmacSecret);

            return [
                'mode' => 'production_live',
                'valid' => $valid,
                'error' => $valid ? null : __('بيانات الربط مع Paymob في وضع الإنتاج غير مكتملة.'),
                'api_key' => $apiKey ?: null,
                'secret_key' => $this->credentials['production_secret_key'] ?? $extra['production_secret_key'] ?? null,
                'public_key' => $this->credentials['production_public_key'] ?? $extra['production_public_key'] ?? null,
                'integration_id_card' => $cardId ?: null,
                'integration_id_wallet' => $walletId ?: null,
                'integration_id_cash' => $cashId ?: null,
                'iframe_id' => $iframeId ?: null,
                'hmac_secret' => $hmacSecret ?: null,
            ];
        }

        // sandbox_test mode: STRICT isolation. Doctor accounts use the current
        // Intention API credentials; generic API keys and other doctors' rows
        // are never consulted.
        $extra = $this->credentials['extra_settings'] ?? [];
        $apiKey = $this->credentials['sandbox_api_key']
            ?? $extra['sandbox_api_key']
            ?? null;
        $secretKey = $this->credentials['sandbox_secret_key']
            ?? $extra['sandbox_secret_key']
            ?? null;
        $publicKey = $this->credentials['sandbox_public_key']
            ?? $extra['sandbox_public_key']
            ?? null;

        $cardId = $this->credentials['sandbox_integration_id_card']
            ?? $extra['sandbox_integration_id_card']
            ?? null;

        $walletId = $this->credentials['sandbox_integration_id_wallet']
            ?? $extra['sandbox_integration_id_wallet']
            ?? null;

        $cashId = $this->credentials['sandbox_integration_id_cash']
            ?? $extra['sandbox_integration_id_cash']
            ?? null;

        $iframeId = $this->credentials['sandbox_iframe_id']
            ?? $extra['sandbox_iframe_id']
            ?? null;

        $hmacSecret = $this->credentials['sandbox_hmac_secret']
            ?? $extra['sandbox_hmac_secret']
            ?? null;

        $doctorAccount = ! empty($this->credentials['doctor_account_id']);
        $valid = $doctorAccount
            ? (is_string($secretKey) && preg_match('/^egy_sk_test_[A-Za-z0-9]+$/', $secretKey) === 1)
                && (is_string($publicKey) && preg_match('/^egy_pk_test_[A-Za-z0-9]+$/', $publicKey) === 1)
                && ! empty($apiKey)
                && (! empty($cardId) || ! empty($walletId) || ! empty($cashId))
                && ! empty($hmacSecret)
            : (! empty($apiKey)
                && (! empty($cardId) || ! empty($walletId) || ! empty($cashId))
                && ! empty($iframeId)
                && ! empty($hmacSecret));

        return [
            'mode' => 'sandbox_test',
            'valid' => $valid,
            'error' => $valid ? null : __('بيانات اعتماد Sandbox غير متوفرة بشكل صريح.'),
            'api_key' => $apiKey ?: null,
            'secret_key' => $secretKey ?: null,
            'public_key' => $publicKey ?: null,
            'integration_id_card' => $cardId ?: null,
            'integration_id_wallet' => $walletId ?: null,
            'integration_id_cash' => $cashId ?: null,
            'iframe_id' => $iframeId ?: null,
            'hmac_secret' => $hmacSecret ?: null,
        ];
    }

    /**
     * Identify the doctor account and checkout configuration used to issue a session.
     * The fingerprint is server-side metadata and grants no access to Paymob.
     */
    public function doctorCheckoutFingerprint(string $channel, bool $requireEnabled = true): ?string
    {
        // Some persisted booking attempts use the appointment's Paymob method alias.
        $channel = match ($channel) {
            'online_paymob', 'paymob_card' => 'card',
            'paymob_wallet' => 'wallet',
            'paymob_cash' => 'cash',
            default => $channel,
        };

        $enabledMethods = array_map(
            static fn (string $method): string => $method === 'paymob_cash' ? 'cash' : $method,
            $this->credentials['enabled_methods'] ?? ['card', 'wallet']
        );
        $verifiedMethods = array_map(
            static fn (string $method): string => $method === 'paymob_cash' ? 'cash' : $method,
            $this->credentials['verified_methods'] ?? $this->credentials['extra_settings']['verified_methods'] ?? []
        );
        if (empty($this->credentials['doctor_account_id'])
            || ($requireEnabled && (! in_array($channel, $enabledMethods, true)
                || ! in_array($channel, $verifiedMethods, true)))) {
            return null;
        }

        $credentials = $this->resolveActiveCredentials();
        $integrationId = match ($channel) {
            'card' => $credentials['integration_id_card'],
            'wallet' => $credentials['integration_id_wallet'],
            'cash' => $credentials['integration_id_cash'],
            default => null,
        };
        $applicationKey = (string) config('app.key');

        if ($credentials['mode'] !== 'sandbox_test'
            || ! $credentials['valid']
            || ! ctype_digit((string) $integrationId)
            || ! is_string($credentials['public_key'] ?? null)
            || preg_match('/^egy_pk_test_[A-Za-z0-9]+$/', $credentials['public_key']) !== 1
            || $applicationKey === '') {
            return null;
        }

        return hash_hmac('sha256', json_encode([
            $this->credentials['doctor_account_id'],
            $this->credentials['doctor_id'],
            $this->credentials['clinic_id'],
            $channel,
            (string) $integrationId,
            $credentials['secret_key'],
            $credentials['public_key'],
            $credentials['hmac_secret'],
        ], JSON_THROW_ON_ERROR), $applicationKey);
    }

    public function initiatePayment(PaymentPayload $payload): PaymentResponse
    {
        $customerName = trim($payload->customerName);
        $nameParts = preg_split('/\s+/u', $customerName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $customerEmail = trim((string) $payload->customerEmail);
        $customerPhone = trim($payload->customerPhone);

        if ($payload->getAmountInCents() <= 0
            || ! preg_match('/^[A-Z]{3}$/', $payload->currency)
            || count($nameParts) < 2
            || filter_var($customerEmail, FILTER_VALIDATE_EMAIL) === false
            || ! preg_match('/^\+?[0-9]{8,15}$/', $customerPhone)) {
            return PaymentResponse::failed('بيانات الفوترة أو مبلغ الدفع غير مكتمل أو غير صالح.');
        }

        $resolvedMode = $this->resolveMode();
        if ($resolvedMode === null) {
            Log::warning('Paymob payment initiation rejected due to missing or invalid mode configuration');

            return PaymentResponse::failed('وضع بوابة Paymob غير محدد أو غير صالح. يرجى مراجعة إعدادات البوابة.');
        }

        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid']) {
            Log::warning('Paymob payment initiation rejected', ['reason' => $creds['error']]);

            return PaymentResponse::failed($creds['error']);
        }

        $doctorCheckout = ! empty($this->credentials['doctor_account_id']);
        $fingerprint = $this->doctorCheckoutFingerprint($payload->paymentMethodType);
        if ($doctorCheckout && $fingerprint === null) {
            return PaymentResponse::failed('طريقة الدفع الإلكتروني غير متاحة لهذا الطبيب حالياً.');
        }

        $apiKey = $creds['api_key'];
        $integrationId = match ($payload->paymentMethodType) {
            'wallet' => $creds['integration_id_wallet'],
            'cash' => $creds['integration_id_cash'],
            default => $creds['integration_id_card'],
        };
        $iframeId = $creds['iframe_id'] ?: '';

        if ($doctorCheckout && (empty($creds['secret_key']) || empty($creds['public_key']) || empty($integrationId))) {
            return PaymentResponse::failed('بيانات Paymob الحديثة غير مكتملة لهذه الوسيلة.');
        }

        if (! $doctorCheckout && (empty($apiKey) || empty($integrationId))) {
            return PaymentResponse::failed('بيانات الربط مع Paymob غير مكتملة لهذه العيادة.');
        }

        if ($resolvedMode === 'sandbox_test' && empty($iframeId)) {
            if (! $doctorCheckout) {
                return PaymentResponse::failed('معرّف iframe المخصص لبيئة Sandbox غير متوفر.');
            }
        }

        if ($doctorCheckout) {
            return $this->initiateDoctorIntention($payload, $creds, (string) $integrationId, $fingerprint);
        }

        $orderCreationRequestStarted = false;

        try {
            // 1. Authenticate with Paymob
            $http = Http::timeout(15)->connectTimeout(5);
            if ($doctorCheckout) {
                $http->withoutRedirecting();
            }

            $authResponse = $http->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $apiKey,
            ]);

            if (! $authResponse->successful()) {
                Log::error('Paymob Auth Request Failed', ['status' => $authResponse->status()]);

                return PaymentResponse::failed('فشل التحقق من مفتاح API مع بوابة Paymob.');
            }

            $authToken = $authResponse->json('token');
            if (! is_string($authToken) || trim($authToken) === '') {
                return PaymentResponse::failed('تعذر التحقق من استجابة المصادقة لدى Paymob.');
            }

            // 2. Create Order on Paymob
            $orderCreationRequestStarted = true;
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

            $providerOrderId = $orderResponse->json('id');
            if ((! is_string($providerOrderId) && ! is_int($providerOrderId))
                || ! ctype_digit((string) $providerOrderId) || (int) $providerOrderId < 1) {
                return PaymentResponse::failed('تعذر التحقق من معرّف طلب Paymob.');
            }
            $paymobOrderId = (string) $providerOrderId;

            // 3. Generate Payment Key
            $firstName = array_shift($nameParts);
            $lastName = implode(' ', $nameParts);

            $keyResponse = $http->post("{$this->baseUrl}/acceptance/payment_keys", [
                'auth_token' => $authToken,
                'amount_cents' => $payload->getAmountInCents(),
                'expiration' => 3600,
                'order_id' => (int) $paymobOrderId,
                'billing_data' => [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $customerEmail,
                    'phone_number' => $customerPhone,
                    'apartment' => 'NA',
                    'floor' => 'NA',
                    'street' => 'NA',
                    'building' => 'NA',
                    'postal_code' => 'NA',
                    'city' => 'NA',
                    'country' => 'EG',
                    'state' => 'NA',
                ],
                'currency' => $payload->currency,
                'integration_id' => (int) $integrationId,
            ]);

            if (! $keyResponse->successful()) {
                Log::error('Paymob Payment Key Generation Failed', ['status' => $keyResponse->status()]);

                return PaymentResponse::failed('فشل استخراج مفتاح السداد من Paymob.');
            }

            $paymentKey = $keyResponse->json('token');
            if (! is_string($paymentKey) || trim($paymentKey) === '') {
                return PaymentResponse::failed('تعذر التحقق من مفتاح السداد لدى Paymob.');
            }

            // 4. Build Redirect or iFrame URL
            $redirectUrl = ! empty($iframeId)
                ? "https://accept.paymob.com/api/acceptance/iframes/{$iframeId}?payment_token=".rawurlencode($paymentKey)
                : 'https://accept.paymob.com/standalone?payment_token='.rawurlencode($paymentKey);

            $isLive = ($resolvedMode === 'production_live' && app()->isProduction());
            $isSandbox = ! $isLive;
            $isSandboxMock = false;

            return PaymentResponse::success(
                redirectUrl: $redirectUrl,
                paymentToken: $paymentKey,
                gatewayOrderId: $paymobOrderId,
                message: 'تم تجهيز رابط الدفع بنجاح',
                rawData: [
                    'order_id' => $paymobOrderId,
                    'merchant_order_id' => $payload->orderId,
                    'integration_id' => (string) $integrationId,
                    'doctor_checkout_fingerprint' => $fingerprint,
                    'payment_token' => $paymentKey,
                    'is_sandbox' => $isSandbox,
                    'sandbox_mock' => $isSandboxMock,
                    'is_live' => $isLive,
                    'mode' => $resolvedMode,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Paymob payment initiation exception', [
                'exception' => get_class($e),
            ]);

            return PaymentResponse::failed(
                'تعذر تأكيد نتيجة طلب الدفع لدى Paymob. لا تعاود المحاولة حتى يتم التحقق من حالة المحاولة الحالية.',
                ['initiation_outcome_unknown' => $orderCreationRequestStarted]
            );
        }
    }

    /** Create an unpaid doctor-scoped Paymob Intention and return Unified Checkout. */
    private function initiateDoctorIntention(
        PaymentPayload $payload,
        array $credentials,
        string $integrationId,
        ?string $fingerprint
    ): PaymentResponse {
        if (! ctype_digit($integrationId) || (int) $integrationId < 1) {
            return PaymentResponse::failed('رقم تكامل Paymob غير صالح لهذه الوسيلة.');
        }

        $nameParts = preg_split('/\\s+/u', trim($payload->customerName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = array_shift($nameParts) ?: '';
        $lastName = implode(' ', $nameParts);
        $reference = trim($payload->orderId);
        if ($firstName === '' || $lastName === '' || $reference === '') {
            return PaymentResponse::failed('بيانات المريض أو مرجع الحجز غير مكتملة لإنشاء طلب الدفع.');
        }

        $client = Http::timeout(20)->connectTimeout(5)->withoutRedirecting()
            ->withHeaders([
                'Authorization' => 'Token '.$credentials['secret_key'],
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);

        try {
            $response = $client->post(self::EGYPT_INTENTION_URL, [
                'amount' => $payload->getAmountInCents(),
                'currency' => strtoupper($payload->currency),
                'payment_methods' => [(int) $integrationId],
                'items' => [[
                    'name' => 'Medical appointment',
                    'amount' => $payload->getAmountInCents(),
                    'description' => 'Appointment '.$reference,
                    'quantity' => 1,
                ]],
                'billing_data' => [
                    'apartment' => 'NA',
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'street' => 'NA',
                    'building' => 'NA',
                    'phone_number' => $payload->customerPhone,
                    'city' => 'Cairo',
                    'country' => 'EG',
                    'email' => $payload->customerEmail,
                    'floor' => 'NA',
                    'state' => 'Cairo',
                ],
                'special_reference' => $reference,
                'expiration' => 3600,
                // Paymob dashboard callback fields remain operator-managed;
                // no callback URL is required to create a Sandbox session.
            ]);

            if (! $response->successful()) {
                Log::warning('Paymob doctor intention creation rejected', [
                    'status' => $response->status(),
                    'doctor_id' => $this->credentials['doctor_id'] ?? null,
                    'clinic_id' => $this->credentials['clinic_id'] ?? null,
                    'integration_id' => $integrationId,
                ]);

                return PaymentResponse::failed('رفض Paymob إنشاء جلسة الدفع. راجع مطابقة المفتاح ورقم التكامل وبيئة Sandbox.');
            }

            $clientSecret = $response->json('client_secret');
            $providerOrderId = $response->json('intention_order_id');
            $intentionId = $response->json('id');
            $returnedMethods = $response->json('payment_methods', []);
            $matchingMethod = collect(is_array($returnedMethods) ? $returnedMethods : [])
                ->first(static fn ($method): bool => is_array($method)
                    && (string) ($method['integration_id'] ?? '') === $integrationId
                    && ($method['live'] ?? null) === false);

            if (! is_string($clientSecret)
                || preg_match('/^egy_csk_test_[A-Za-z0-9]+$/', $clientSecret) !== 1
                || (! is_string($providerOrderId) && ! is_int($providerOrderId))
                || ! ctype_digit((string) $providerOrderId)
                || (int) $providerOrderId < 1
                || ! is_string($intentionId)
                || $intentionId === ''
                || $matchingMethod === null) {
                return PaymentResponse::failed('استجابة Paymob لا تثبت إنشاء جلسة Sandbox متوافقة لهذا التكامل.');
            }

            $redirectUrl = self::EGYPT_UNIFIED_CHECKOUT_URL.'?'.http_build_query([
                'publicKey' => $credentials['public_key'],
                'clientSecret' => $clientSecret,
            ], '', '&', PHP_QUERY_RFC3986);

            return PaymentResponse::success(
                redirectUrl: $redirectUrl,
                paymentToken: $clientSecret,
                gatewayOrderId: (string) $providerOrderId,
                message: 'تم تجهيز جلسة Paymob Sandbox بنجاح.',
                rawData: [
                    'order_id' => (string) $providerOrderId,
                    'merchant_order_id' => $reference,
                    'intention_id' => $intentionId,
                    'integration_id' => $integrationId,
                    'doctor_checkout_fingerprint' => $fingerprint,
                    'payment_token' => $clientSecret,
                    'is_sandbox' => true,
                    'sandbox_mock' => false,
                    'is_live' => false,
                    'mode' => 'sandbox_test',
                ]
            );
        } catch (\Throwable $exception) {
            Log::error('Paymob doctor intention exception', [
                'exception' => get_class($exception),
                'doctor_id' => $this->credentials['doctor_id'] ?? null,
                'clinic_id' => $this->credentials['clinic_id'] ?? null,
            ]);

            return PaymentResponse::failed('تعذر تأكيد نتيجة طلب الدفع لدى Paymob. تحقق من سجل محاولة الدفع قبل إعادة المحاولة.', [
                'initiation_outcome_unknown' => true,
            ]);
        }
    }

    public function verifyWebhook(array $payload, ?string $signature): bool
    {
        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid']) {
            return false;
        }

        $hmacSecret = (string) ($creds['hmac_secret'] ?? '');

        // A webhook must never be accepted without a real shared secret and
        // a provider signature. Tests should configure an explicit test
        // secret instead of relying on a fail-open bypass.
        if (empty($hmacSecret) || $hmacSecret === 'mock_hmac_secret' || empty($signature)) {
            return false;
        }

        $data = $payload['obj'] ?? $payload;
        if (! is_array($data)) {
            return false;
        }

        // Paymob signs JSON booleans as the literal strings "true" and "false".
        $values = [
            $data['amount_cents'] ?? '',
            $data['created_at'] ?? '',
            $data['currency'] ?? '',
            $data['error_occured'] ?? '',
            $data['has_parent_transaction'] ?? '',
            $data['id'] ?? '',
            $data['integration_id'] ?? '',
            $data['is_3d_secure'] ?? '',
            $data['is_auth'] ?? '',
            $data['is_capture'] ?? '',
            $data['is_refunded'] ?? '',
            $data['is_standalone_payment'] ?? '',
            $data['is_voided'] ?? '',
            is_array($data['order'] ?? null) ? ($data['order']['id'] ?? '') : ($data['order'] ?? ''),
            $data['owner'] ?? '',
            $data['pending'] ?? '',
            data_get($data, 'source_data.pan') ?? $data['source_data_pan'] ?? '',
            data_get($data, 'source_data.sub_type') ?? $data['source_data_sub_type'] ?? '',
            data_get($data, 'source_data.type') ?? $data['source_data_type'] ?? '',
            $data['success'] ?? '',
        ];

        $string = '';
        foreach ($values as $value) {
            if (! is_scalar($value)) {
                return false;
            }

            $string .= is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        $calculated = hash_hmac('sha512', $string, $hmacSecret);

        return hash_equals($calculated, $signature);
    }

    public function parseWebhookPayload(array $payload): WebhookResult
    {
        $data = $payload['obj'] ?? $payload;
        if (! is_array($data)) {
            return WebhookResult::failure('صيغة إشعار الدفع غير صالحة.', $payload);
        }

        $successFlag = $this->parseBooleanFlag($data['success'] ?? null);
        $isSuccess = $successFlag === true;
        $transactionId = trim((string) ($data['id'] ?? ''));
        $orderData = $data['order'] ?? null;
        $orderId = is_array($orderData) ? (string) ($orderData['id'] ?? '') : (string) ($orderData ?? '');
        $rawAmountCents = $data['amount_cents'] ?? null;
        $validatedAmountCents = is_numeric($rawAmountCents)
            && (string) (int) $rawAmountCents === (string) $rawAmountCents
                ? (int) $rawAmountCents
                : null;
        $amountCents = $validatedAmountCents ?? 0;
        $amount = round($amountCents / 100, 2);
        $currency = strtoupper(trim((string) ($data['currency'] ?? '')));
        $integrationId = trim((string) ($data['integration_id'] ?? ''));

        $sourceType = $data['source_data']['type'] ?? $data['source_data_type'] ?? 'card';
        $paymentMethod = str_contains(strtolower((string) $sourceType), 'wallet') ? 'wallet' : 'card';
        $errorOccurred = $this->parseBooleanFlag($data['error_occured'] ?? null);

        return new WebhookResult(
            isSuccess: $isSuccess,
            transactionId: $transactionId !== '' ? $transactionId : null,
            gatewayOrderId: trim($orderId) !== '' ? trim($orderId) : null,
            amount: $amount,
            currency: $currency,
            paymentMethod: $paymentMethod,
            rawPayload: $payload,
            errorMessage: $isSuccess ? null : 'فشلت عملية السداد لدى Paymob.',
            integrationId: $integrationId !== '' ? $integrationId : null,
            amountCents: $validatedAmountCents,
            hasExplicitSuccess: $successFlag !== null,
            isPending: $this->parseBooleanFlag($data['pending'] ?? null),
            isAuth: $this->parseBooleanFlag($data['is_auth'] ?? null),
            isCapture: $this->parseBooleanFlag($data['is_capture'] ?? null),
            isStandalonePayment: $this->parseBooleanFlag($data['is_standalone_payment'] ?? null),
            isVoided: $this->parseBooleanFlag($data['is_voided'] ?? null),
            isRefunded: $this->parseBooleanFlag($data['is_refunded'] ?? null),
            errorOccurred: $errorOccurred,
            isRefund: $this->parseBooleanFlag($data['is_refund'] ?? null),
            isVoid: $this->parseBooleanFlag($data['is_void'] ?? null),
        );
    }

    private function parseBooleanFlag(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === '1') {
            return true;
        }

        if ($value === 0 || $value === '0') {
            return false;
        }

        if (is_string($value)) {
            return match (strtolower(trim($value))) {
                'true' => true,
                'false' => false,
                default => null,
            };
        }

        return null;
    }

    public function testConnection(): array
    {
        $resolvedMode = $this->resolveMode();
        if ($resolvedMode === null) {
            return ['success' => false, 'message' => __('وضع بوابة Paymob غير محدد أو غير صالح.')];
        }

        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid']) {
            return ['success' => false, 'message' => $creds['error']];
        }

        if (! empty($this->credentials['doctor_account_id']) && $resolvedMode === 'sandbox_test') {
            return $this->testDoctorSandboxIntegrations($creds);
        }

        try {
            $http = Http::timeout(10)->connectTimeout(5)->withoutRedirecting();
            $response = $http->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $creds['api_key'],
            ]);

            $authToken = $response->json('token');
            if (! $response->successful() || ! is_string($authToken) || trim($authToken) === '') {
                return ['success' => false, 'message' => __('فشل التحقق من مفتاح Paymob لدى مزود الخدمة.')];
            }

            $profileId = $response->json('profile.id');
            $profileType = $response->json('profile.profile_type');
            if ((! is_string($profileId) && ! is_int($profileId))
                || ! ctype_digit((string) $profileId)
                || (int) $profileId < 1
                || ! is_string($profileType)
                || strcasecmp($profileType, 'Merchant') !== 0) {
                return [
                    'success' => false,
                    'integration_verified' => false,
                    'message' => __('تعذر التحقق من هوية حساب التاجر لدى Paymob.'),
                ];
            }

            $applicationKey = (string) config('app.key');
            if ($applicationKey === '') {
                return [
                    'success' => false,
                    'integration_verified' => false,
                    'message' => __('تعذر التحقق الآمن من هوية حساب Paymob.'),
                ];
            }
            $merchantRef = hash_hmac('sha256', 'paymob-merchant-profile:'.(string) $profileId, $applicationKey);

            $channels = array_filter([
                'card' => $creds['integration_id_card'],
                'wallet' => $creds['integration_id_wallet'],
                'cash' => $creds['integration_id_cash'],
            ], static fn ($integrationId): bool => is_string($integrationId) || is_int($integrationId));

            if ($channels === []) {
                return ['success' => false, 'message' => __('لا توجد وسيلة Sandbox مفعلة لاختبارها.')];
            }

            $currency = strtoupper((string) ($this->credentials['currency'] ?? 'EGP'));
            if (! preg_match('/^[A-Z]{3}$/', $currency)) {
                return ['success' => false, 'message' => __('عملة حساب Paymob غير صالحة.')];
            }

            foreach ($channels as $channel => $integrationId) {
                if (! ctype_digit((string) $integrationId)
                    || ! $this->probeSandboxIntegration($http, $authToken, (string) $integrationId, $currency, $channel)) {
                    return [
                        'success' => false,
                        'integration_verified' => false,
                        'message' => __('تعذر التحقق من رقم التكامل ووسيلة الدفع في حساب Paymob Sandbox.'),
                    ];
                }
            }

            return [
                'success' => true,
                'integration_verified' => true,
                'merchant_ref' => $merchantRef,
                'verified_channels' => array_keys($channels),
                'message' => __('تم التحقق من مفتاح الحساب وأرقام تكامل Sandbox المفعلة دون تنفيذ عملية خصم.'),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'integration_verified' => false,
                'message' => __('تعذر الوصول لسيرفرات Paymob أو التحقق من التكامل. يرجى المحاولة مرة أخرى لاحقاً.'),
            ];
        }
    }

    /** Verify each configured doctor channel by creating an unpaid Sandbox Intention. */
    private function testDoctorSandboxIntegrations(array $credentials): array
    {
        $channels = array_filter([
            'card' => $credentials['integration_id_card'],
            'wallet' => $credentials['integration_id_wallet'],
            'cash' => $credentials['integration_id_cash'],
        ], static fn ($id): bool => is_string($id) || is_int($id));

        if ($channels === []) {
            return ['success' => false, 'integration_verified' => false, 'message' => __('لا توجد أرقام تكامل Paymob لاختبارها.')];
        }

        // Each channel is checked on its own: one channel that the Paymob account doesn't offer
        // (cash is often missing in Sandbox) must not block the channels that work. Checkout only
        // uses channels listed in verified_channels, so a failed channel stays unusable.
        $verifiedChannels = [];
        $failures = [];
        foreach ($channels as $channel => $integrationId) {
            $failure = $this->probeDoctorSandboxChannel($credentials, (string) $channel, $integrationId);
            if ($failure === null) {
                $verifiedChannels[] = $channel;
            } else {
                $failures[$channel] = $failure;
            }
        }

        if ($verifiedChannels === []) {
            $firstChannel = (string) array_key_first($failures);

            return ['success' => false, 'integration_verified' => false, 'failed_channel' => $firstChannel]
                + $failures[$firstChannel];
        }

        $applicationKey = (string) config('app.key');
        if ($applicationKey === '') {
            return ['success' => false, 'integration_verified' => false, 'message' => __('تعذر إنشاء بصمة آمنة لحساب Paymob.')];
        }

        $accountMaterial = hash('sha256', (string) $credentials['secret_key'].'|'.(string) $credentials['public_key']);
        $merchantRef = hash_hmac('sha256', 'paymob-merchant-credentials:'.$accountMaterial, $applicationKey);

        $message = __('تم التحقق من مفاتيح Paymob والقنوات المحددة بإنشاء جلسات Sandbox غير مدفوعة.');
        if ($failures !== []) {
            $message = 'تم التحقق من القنوات: '.implode('، ', $verifiedChannels)
                .'. لم تنجح القنوات: '.implode('، ', array_keys($failures))
                .' ولن تظهر للمرضى حتى تصحيح رقم التكامل وإعادة الاختبار.';
        }

        return [
            'success' => true,
            'integration_verified' => true,
            'merchant_ref' => $merchantRef,
            'verified_channels' => $verifiedChannels,
            'failed_channels' => array_keys($failures),
            'message' => $message,
        ];
    }

    /**
     * Create one unpaid Sandbox Intention for a channel.
     *
     * @return array{message:string, provider_status?:int}|null null when the channel is verified
     */
    private function probeDoctorSandboxChannel(array $credentials, string $channel, mixed $integrationId): ?array
    {
        if (! ctype_digit((string) $integrationId) || (int) $integrationId < 1) {
            return ['message' => 'رقم تكامل Paymob غير صالح لقناة '.$channel.'.'];
        }

        try {
            $response = Http::timeout(15)->connectTimeout(5)->withoutRedirecting()
                ->withHeaders([
                    'Authorization' => 'Token '.$credentials['secret_key'],
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])->post(self::EGYPT_INTENTION_URL, [
                    'amount' => 100,
                    'currency' => strtoupper((string) ($this->credentials['currency'] ?? 'EGP')),
                    'payment_methods' => [(int) $integrationId],
                    'items' => [[
                        'name' => 'MyClinic Sandbox configuration check',
                        'amount' => 100,
                        'description' => 'Unpaid configuration verification',
                        'quantity' => 1,
                    ]],
                    'billing_data' => [
                        'apartment' => 'NA',
                        'first_name' => 'MyClinic',
                        'last_name' => 'SandboxCheck',
                        'street' => 'NA',
                        'building' => 'NA',
                        'phone_number' => '+201000000000',
                        'city' => 'Cairo',
                        'country' => 'EG',
                        'email' => 'sandbox-check@example.invalid',
                        'floor' => 'NA',
                        'state' => 'Cairo',
                    ],
                    'special_reference' => 'myclinic-config-'.$channel.'-'.bin2hex(random_bytes(12)),
                    'expiration' => 300,
                ]);

            $clientSecret = $response->json('client_secret');
            $returnedOrderId = $response->json('intention_order_id');
            $methods = $response->json('payment_methods', []);
            $matchingMethod = collect(is_array($methods) ? $methods : [])
                ->first(static fn ($method): bool => is_array($method)
                    && (string) ($method['integration_id'] ?? '') === (string) $integrationId
                    && ($method['live'] ?? null) === false);

            $valid = $response->successful()
                && is_string($clientSecret)
                && preg_match('/^egy_csk_test_[A-Za-z0-9]+$/', $clientSecret) === 1
                && (is_string($returnedOrderId) || is_int($returnedOrderId))
                && ctype_digit((string) $returnedOrderId)
                && (int) $returnedOrderId > 0
                && $matchingMethod !== null;

            if (! $valid) {
                return [
                    'provider_status' => $response->status(),
                    'message' => 'تعذر التحقق من قناة '.$channel.' في حساب Paymob Sandbox. لم يتم تفعيل الحساب.',
                ];
            }

            return null;
        } catch (\Throwable) {
            return ['message' => 'تعذر الوصول إلى Paymob للتحقق من قناة '.$channel.'.'];
        }
    }

    /**
     * Paymob authenticates an API key independently from an integration. Create a short-lived
     * Sandbox order and payment key so the provider validates the selected integration without
     * charging a customer. The generated token and provider order ID are intentionally discarded.
     */
    private function probeSandboxIntegration($http, string $authToken, string $integrationId, string $currency, string $channel): bool
    {
        $reference = 'myclinic-config-check-'.$channel.'-'.bin2hex(random_bytes(12));
        $orderResponse = $http->post("{$this->baseUrl}/ecommerce/orders", [
            'auth_token' => $authToken,
            'delivery_needed' => false,
            'amount_cents' => 100,
            'currency' => $currency,
            'merchant_order_id' => $reference,
        ]);

        $providerOrderId = $orderResponse->json('id');
        if (! $orderResponse->successful()
            || (! is_string($providerOrderId) && ! is_int($providerOrderId))
            || ! ctype_digit((string) $providerOrderId)
            || (int) $providerOrderId < 1) {
            return false;
        }

        $keyResponse = $http->post("{$this->baseUrl}/acceptance/payment_keys", [
            'auth_token' => $authToken,
            'amount_cents' => 100,
            'expiration' => 300,
            'order_id' => (int) $providerOrderId,
            'billing_data' => [
                'first_name' => 'MyClinic',
                'last_name' => 'SandboxCheck',
                'email' => 'sandbox-check@example.invalid',
                'phone_number' => '+201000000000',
                'apartment' => 'NA',
                'floor' => 'NA',
                'street' => 'NA',
                'building' => 'NA',
                'postal_code' => 'NA',
                'city' => 'Cairo',
                'country' => 'EG',
                'state' => 'NA',
            ],
            'currency' => $currency,
            'integration_id' => (int) $integrationId,
        ]);

        $paymentToken = $keyResponse->json('token');

        return $keyResponse->successful() && is_string($paymentToken) && trim($paymentToken) !== '';
    }

    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array
    {
        $resolvedMode = $this->resolveMode();
        if ($resolvedMode === null) {
            return [
                'success' => false,
                'outcome' => 'failed',
                'outcome_unknown' => false,
                'message' => __('وضع بوابة Paymob غير محدد أو غير صالح.'),
            ];
        }

        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid']) {
            return [
                'success' => false,
                'outcome' => 'failed',
                'outcome_unknown' => false,
                'message' => $creds['error'],
            ];
        }

        $refundRequestSent = false;

        try {
            $authResponse = Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $creds['api_key'],
            ]);

            $token = $authResponse->json('token');
            if (! $authResponse->successful() || ! is_string($token) || trim($token) === '') {
                return [
                    'success' => false,
                    'outcome' => 'failed',
                    'outcome_unknown' => false,
                    'message' => __('فشل التوثيق لدى Paymob أثناء طلب الاسترداد.'),
                ];
            }

            $refundRequestSent = true;
            $refundResponse = Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->post("{$this->baseUrl}/acceptance/void_refund/refund", [
                'auth_token' => $token,
                'transaction_id' => $transactionId,
                'amount_cents' => (int) round($amount * 100),
            ]);

            $json = $refundResponse->json();
            $raw = is_array($json) ? $json : [];

            if ($refundResponse->successful()) {
                $refundId = $refundResponse->json('id');
                $providerRefundId = (is_string($refundId) || is_int($refundId)) && trim((string) $refundId) !== ''
                    ? trim((string) $refundId)
                    : null;

                $success = $this->parseBooleanFlag($raw['success'] ?? null);
                $pending = $this->parseBooleanFlag($raw['pending'] ?? null);
                $error = $this->parseBooleanFlag($raw['error_occured'] ?? null);

                // Missing flags or an unrelated child are not financial evidence.
                if ($success === true && $pending === false && $error === false
                    && $providerRefundId !== null && $providerRefundId !== $transactionId
                    && $this->refundResponseMatchesRequest($raw, $transactionId, (int) round($amount * 100))) {
                    return [
                        'success' => true,
                        'outcome' => 'succeeded',
                        'outcome_unknown' => false,
                        'transaction_id' => $providerRefundId,
                        'provider_refund_id' => $providerRefundId,
                        'raw' => $raw,
                        'message' => __('تم استرداد المبلغ بنجاح عبر Paymob.'),
                    ];
                }

                if ($success === false && $pending === false) {
                    return [
                        'success' => false,
                        'outcome' => 'failed',
                        'outcome_unknown' => false,
                        'raw' => $raw,
                        'message' => __('فشل استرداد المبلغ عبر بوابة الدفع.'),
                    ];
                }

                return [
                    'success' => false,
                    'outcome' => 'unknown',
                    'outcome_unknown' => true,
                    'raw' => $raw,
                    'message' => __('استجابة Paymob لطلب الاسترداد غير حاسمة؛ العملية قيد التحقق.'),
                ];
            }

            $status = $refundResponse->status();
            if ($status >= 400 && $status < 500 && ! in_array($status, [408, 429], true)) {
                return [
                    'success' => false,
                    'outcome' => 'failed',
                    'outcome_unknown' => false,
                    'raw' => $raw,
                    'message' => __('فشل استرداد المبلغ عبر بوابة الدفع.'),
                ];
            }

            return [
                'success' => false,
                'outcome' => 'unknown',
                'outcome_unknown' => true,
                'raw' => $raw,
                'message' => __('تعذر تأكيد نتيجة الاسترداد من Paymob؛ العملية قيد التحقق ولا يُعاد إرسالها.'),
            ];
        } catch (\Throwable $e) {
            Log::error('Paymob refund exception', [
                'exception' => get_class($e),
                'request_sent' => $refundRequestSent,
            ]);

            return [
                'success' => false,
                'outcome' => $refundRequestSent ? 'unknown' : 'failed',
                'outcome_unknown' => $refundRequestSent,
                'message' => $refundRequestSent
                    ? __('تعذر تأكيد نتيجة الاسترداد لدى Paymob؛ العملية قيد التحقق ولا يُعاد إرسالها.')
                    : 'حدث خطأ أثناء الاتصال ببوابة الدفع قبل إرسال الاسترداد.',
            ];
        }
    }

    private function refundResponseMatchesRequest(array $data, string $transactionId, int $amountCents): bool
    {
        $parent = $data['parent_transaction'] ?? null;
        if (is_array($parent)) {
            $parent = $parent['id'] ?? null;
        }
        $amount = $data['amount_cents'] ?? null;
        $currency = strtoupper(trim((string) ($data['currency'] ?? '')));
        $expectedCurrency = strtoupper(trim((string) ($this->credentials['currency'] ?? 'EGP')));

        return (is_string($parent) || is_int($parent)) && (string) $parent === $transactionId
            && (is_int($amount) || (is_string($amount) && ctype_digit($amount)))
            && (int) $amount === $amountCents && $amountCents > 0
            && preg_match('/^[A-Z]{3}$/', $currency) === 1 && $currency === $expectedCurrency
            && $this->parseBooleanFlag($data['is_refund'] ?? null) === true;
    }

    public function inquireTransactionByMerchantOrderId(string $merchantOrderId): ?array
    {
        $merchantOrderId = trim($merchantOrderId);
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $merchantOrderId)
            || $this->resolveMode() !== 'sandbox_test'
            || empty($this->credentials['doctor_account_id'])) {
            return null;
        }

        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid'] || empty($creds['api_key'])) {
            return null;
        }

        try {
            $http = Http::timeout(10)->connectTimeout(5)->withoutRedirecting();
            $authResponse = $http->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $creds['api_key'],
            ]);

            if (! $authResponse->successful()) {
                return null;
            }

            $token = $authResponse->json('token');
            if (! is_string($token) || trim($token) === '') {
                return null;
            }

            // Paymob's authenticated inquiry supports the same stable merchant reference
            // submitted when creating the order, so a lost response can be reconciled
            // without issuing another order or borrowing another doctor's account.
            $response = $http->post("{$this->baseUrl}/ecommerce/orders/transaction_inquiry", [
                'auth_token' => $token,
                'merchant_order_id' => $merchantOrderId,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $e) {
            Log::warning('Paymob merchant-order inquiry exception', [
                'exception' => get_class($e),
            ]);

            return null;
        }
    }

    /**
     * The transaction of a Paymob order (the order number saved when checkout started). Used when
     * Paymob's payment message never reached us, so the payment has no transaction number yet.
     */
    public function inquireTransactionByOrderId(string $orderId): ?array
    {
        $orderId = trim($orderId);
        if (! ctype_digit($orderId) || $this->resolveMode() === null) {
            return null;
        }

        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid'] || empty($creds['api_key'])) {
            return null;
        }

        try {
            $http = Http::timeout(10)->connectTimeout(5)->withoutRedirecting();
            $authResponse = $http->post("{$this->baseUrl}/auth/tokens", ['api_key' => $creds['api_key']]);
            $token = $authResponse->successful() ? $authResponse->json('token') : null;
            if (! is_string($token) || trim($token) === '') {
                return null;
            }

            $response = $http->post("{$this->baseUrl}/ecommerce/orders/transaction_inquiry", [
                'auth_token' => $token,
                'order_id' => (int) $orderId,
            ]);
            $payload = $response->successful() ? $response->json() : null;

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $e) {
            Log::warning('Paymob order inquiry exception', ['exception' => get_class($e)]);

            return null;
        }
    }

    public function inquireTransaction(string $transactionId): ?array
    {
        $resolvedMode = $this->resolveMode();
        if ($resolvedMode === null) {
            return null;
        }

        $creds = $this->resolveActiveCredentials();
        if (! $creds['valid'] || empty($creds['api_key'])) {
            return null;
        }

        try {
            $authResponse = Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $creds['api_key'],
            ]);

            if (! $authResponse->successful()) {
                return null;
            }

            $token = $authResponse->json('token');

            $response = Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->get("{$this->baseUrl}/acceptance/transactions/{$transactionId}", [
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
