<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymobService
{
    protected string $apiKey;

    protected string $integrationId;

    protected string $iframeId;

    protected string $hmacSecret;

    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) (config('services.paymob.api_key') ?: env('PAYMOB_API_KEY') ?: '');
        $this->integrationId = (string) (config('services.paymob.integration_id') ?: env('PAYMOB_INTEGRATION_ID') ?: '');
        $this->iframeId = (string) (config('services.paymob.iframe_id') ?: env('PAYMOB_IFRAME_ID') ?: '');
        $this->hmacSecret = (string) (config('services.paymob.hmac_secret') ?: env('PAYMOB_HMAC_SECRET') ?: '');
        $this->baseUrl = (string) (config('services.paymob.base_url') ?: 'https://accept.paymob.com/api');
    }

    /**
     * Authenticate and get Auth Token from Paymob.
     */
    public function authenticate(): ?string
    {
        if ($this->apiKey === '') {
            Log::error('Paymob authentication skipped because API credentials are missing.');

            return null;
        }

        try {
            $response = Http::timeout(10)->connectTimeout(3)->post("{$this->baseUrl}/auth/tokens", [
                'api_key' => $this->apiKey,
            ]);

            if ($response->successful()) {
                $token = $response->json('token');

                return is_string($token) && $token !== '' ? $token : null;
            }
        } catch (\Throwable $e) {
            Log::warning('Paymob authentication request failed.', ['exception' => get_class($e)]);
        }

        return null;
    }

    /**
     * Create an Order on Paymob.
     */
    public function createOrder(string $authToken, float $amountCents, string $merchantOrderId): ?int
    {
        if ($authToken === '' || $this->baseUrl === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->connectTimeout(3)->post("{$this->baseUrl}/ecommerce/orders", [
                'auth_token' => $authToken,
                'delivery_needed' => false,
                'amount_cents' => (int) ($amountCents * 100),
                'currency' => 'EGP',
                'merchant_order_id' => $merchantOrderId,
            ]);

            if ($response->successful()) {
                return (int) $response->json('id');
            }
        } catch (\Throwable $e) {
            Log::warning('Paymob order creation request failed.', ['exception' => get_class($e)]);
        }

        return null;
    }

    public function getIntegrationIdForMethod(string $method): string
    {
        return match ($method) {
            'paymob_card', 'card' => (string) (config('services.paymob.integration_id_card') ?: config('services.paymob.integration_id') ?: ''),
            'paymob_wallet', 'wallet' => (string) (config('services.paymob.integration_id_wallet') ?: config('services.paymob.integration_id') ?: ''),
            'paymob_kiosk', 'kiosk' => (string) (config('services.paymob.integration_id_kiosk') ?: config('services.paymob.integration_id') ?: ''),
            'paymob_valu', 'valu' => (string) (config('services.paymob.integration_id_valu') ?: config('services.paymob.integration_id') ?: ''),
            default => (string) (config('services.paymob.integration_id') ?: ''),
        };
    }

    public function getIframeId(): string
    {
        return (string) (config('services.paymob.iframe_id') ?: env('PAYMOB_IFRAME_ID') ?: '776304');
    }

    /**
     * Obtain Payment Key for iFrame or redirect.
     */
    public function getPaymentKey(string $authToken, int $orderId, float $amount, array $billingData, ?string $integrationId = null): string
    {
        $targetIntegration = $integrationId ?: $this->integrationId;

        if ($authToken === '' || $orderId <= 0 || $targetIntegration === '') {
            return '';
        }

        try {
            $response = Http::timeout(10)->connectTimeout(3)->post("{$this->baseUrl}/acceptance/payment_keys", [
                'auth_token' => $authToken,
                'amount_cents' => (int) ($amount * 100),
                'expiration' => 3600,
                'order_id' => $orderId,
                'billing_data' => [
                    'first_name' => $billingData['first_name'] ?? 'Patient',
                    'last_name' => $billingData['last_name'] ?? 'User',
                    'email' => $billingData['email'] ?? 'patient@myclinic.com',
                    'phone_number' => $billingData['phone'] ?? '+201000000000',
                    'apartment' => 'NA',
                    'floor' => 'NA',
                    'street' => 'NA',
                    'building' => 'NA',
                    'postal_code' => 'NA',
                    'city' => 'Cairo',
                    'country' => 'EG',
                    'state' => 'Cairo',
                ],
                'currency' => 'EGP',
                'integration_id' => is_numeric($targetIntegration) ? (int) $targetIntegration : $targetIntegration,
            ]);

            if ($response->successful()) {
                $token = $response->json('token');

                return is_string($token) ? $token : '';
            }
        } catch (\Throwable $e) {
            Log::warning('Paymob payment key request failed.', ['exception' => get_class($e)]);
        }

        return '';
    }

    /**
     * Pay with Mobile Wallet (Vodafone Cash, Orange, Etisalat, WE).
     */
    public function payWithWallet(string $paymentToken, string $phone): ?string
    {
        try {
            $response = Http::timeout(10)->connectTimeout(3)->post("{$this->baseUrl}/acceptance/payments/pay", [
                'source' => [
                    'identifier' => $phone,
                    'subtype' => 'WALLET',
                ],
                'payment_token' => $paymentToken,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                return $data['redirect_url'] ?? $data['iframe_redirection_url'] ?? null;
            }
        } catch (\Throwable $e) {
            Log::warning('Paymob wallet payment request failed.', ['exception' => get_class($e)]);
        }

        return null;
    }

    /**
     * Pay with Kiosk (Fawry / Aman reference bill).
     */
    public function payWithKiosk(string $paymentToken): ?array
    {
        try {
            $response = Http::timeout(10)->connectTimeout(3)->post("{$this->baseUrl}/acceptance/payments/pay", [
                'source' => [
                    'identifier' => 'AGGREGATOR',
                    'subtype' => 'AGGREGATOR',
                ],
                'payment_token' => $paymentToken,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'bill_reference' => $data['data']['bill_reference'] ?? $data['id'] ?? null,
                    'expires_at' => now()->addHours(24)->toIso8601String(),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Paymob kiosk payment request failed.', ['exception' => get_class($e)]);
        }

        return null;
    }

    /**
     * Verify Paymob HMAC hash callback.
     */
    public function verifyHmac(array $data, string $hmac): bool
    {
        if ($this->hmacSecret === '' || $hmac === '') {
            return false;
        }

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
                  ($data['order'] ?? '').
                  ($data['owner'] ?? '').
                  ($data['pending'] ?? '').
                  ($data['source_data_pan'] ?? '').
                  ($data['source_data_sub_type'] ?? '').
                  ($data['source_data_type'] ?? '').
                  ($data['success'] ?? '');

        $calculated = hash_hmac('sha512', $string, $this->hmacSecret);

        return hash_equals($calculated, $hmac);
    }
}
