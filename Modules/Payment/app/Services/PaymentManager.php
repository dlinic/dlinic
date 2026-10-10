<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\Gateways\CashGateway;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicPaymentGateway;

class PaymentManager
{
    /**
     * Get instance of a gateway driver by name.
     */
    public function gateway(string $name = 'paymob'): PaymentGatewayInterface
    {
        return match (strtolower($name)) {
            'paymob' => app(PaymobGateway::class),
            'cash'   => app(CashGateway::class),
            default  => throw new \InvalidArgumentException("بوابة الدفع [{$name}] غير مدعومة حالياً."),
        };
    }

    /**
     * Get gateway configured for a specific clinic.
     */
    public function forClinic(Clinic $clinic, ?string $gatewayName = null): PaymentGatewayInterface
    {
        $gatewayName = $gatewayName ?? 'paymob';

        if (strtolower($gatewayName) === 'cash') {
            return $this->gateway('cash');
        }

        /** @var ClinicPaymentGateway|null $config */
        $config = $clinic->paymentGateway;

        if (!$config || !$config->is_active) {
            // Fallback to cash if online gateway is not active
            return $this->gateway('cash');
        }

        $driver = $this->gateway($config->gateway_name ?: 'paymob');

        return $driver->setCredentials([
            'api_key'               => $config->api_key,
            'integration_id_card'   => $config->integration_id_card,
            'integration_id_wallet' => $config->integration_id_wallet,
            'iframe_id'             => $config->iframe_id,
            'hmac_secret'           => $config->hmac_secret,
            'currency'              => $config->currency ?: 'EGP',
        ]);
    }

    /**
     * Get platform gateway instance (used for clinic subscriptions / renewals).
     */
    public function forPlatform(string $gatewayName = 'paymob'): PaymentGatewayInterface
    {
        $driver = $this->gateway($gatewayName);

        /** @var \App\Models\PlatformPaymentGateway|null $config */
        $config = null;
        try {
            $config = \App\Models\PlatformPaymentGateway::where('gateway_name', $gatewayName)->first();
        } catch (\Throwable $e) {
            // In testing or before migration
        }

        if ($config && $config->isConfigured()) {
            return $driver->setCredentials([
                'api_key'               => $config->api_key,
                'integration_id_card'   => $config->integration_id_card,
                'integration_id_wallet' => $config->integration_id_wallet ?: $config->integration_id_card,
                'iframe_id'             => $config->iframe_id,
                'hmac_secret'           => $config->hmac_secret,
                'currency'              => $config->currency ?: 'EGP',
            ]);
        }

        return $driver->setCredentials([
            'api_key'               => config('services.paymob.platform_api_key', config('services.paymob.api_key', '')),
            'integration_id_card'   => config('services.paymob.platform_integration_id', config('services.paymob.integration_id', '')),
            'integration_id_wallet' => config('services.paymob.platform_wallet_integration_id', ''),
            'iframe_id'             => config('services.paymob.platform_iframe_id', config('services.paymob.iframe_id', '')),
            'hmac_secret'           => config('services.paymob.platform_hmac_secret', config('services.paymob.hmac_secret', '')),
            'currency'              => 'EGP',
        ]);
    }

    /**
     * Get list of available payment methods for a given clinic.
     * Cash is ALWAYS the default first item.
     */
    public function getAvailablePaymentMethods(Clinic $clinic): array
    {
        $methods = [
            [
                'id'       => 'cash',
                'title'    => 'الدفع عند الوصول في مقر العيادة (كاش)',
                'icon'     => 'payments',
                'badge'    => 'الافتراضي',
                'is_online'=> false,
            ],
        ];

        // Check if clinic package includes online-payments and gateway is active
        try {
            if ($clinic->hasOnlinePaymentsEnabled()) {
                $gateway = $clinic->paymentGateway;

                if (!empty($gateway?->integration_id_card)) {
                    $methods[] = [
                        'id'       => 'card',
                        'title'    => 'بطاقة بنكية (فيزا / ماستركارد / ميزة)',
                        'icon'     => 'credit_card',
                        'badge'    => 'سريع وآمن',
                        'is_online'=> true,
                    ];
                }

                if (!empty($gateway?->integration_id_wallet)) {
                    $methods[] = [
                        'id'       => 'wallet',
                        'title'    => 'محافظ إلكترونية (فودافون كاش / إنستاباي)',
                        'icon'     => 'account_balance_wallet',
                        'badge'    => 'لحظي',
                        'is_online'=> true,
                    ];
                }
            }
        } catch (\Throwable) {}

        return $methods;
    }
}
