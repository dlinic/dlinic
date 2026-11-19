<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\Gateways\CashGateway;
use Modules\Payment\Gateways\MoyasarGateway;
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
            'moyasar' => app(MoyasarGateway::class),
            'cash' => app(CashGateway::class),
            default => throw new \InvalidArgumentException("بوابة الدفع [{$name}] غير مدعومة حالياً."),
        };
    }

    /**
     * Get gateway configured for a specific doctor (ClinicStaff).
     * Falls back to clinic gateway, and ultimately to cash.
     */
    public function forDoctor(ClinicStaff $staff, ?string $gatewayName = null): PaymentGatewayInterface
    {
        if ($gatewayName && strtolower($gatewayName) === 'cash') {
            return $this->gateway('cash');
        }

        // 1. Check doctor-specific active gateway configuration
        $query = ClinicPaymentGateway::withoutGlobalScopes()
            ->where('clinic_id', $staff->clinic_id)
            ->where('clinic_staff_id', $staff->id)
            ->where('is_active', true);

        if ($gatewayName) {
            $query->where('gateway_name', $gatewayName);
        }

        /** @var ClinicPaymentGateway|null $config */
        $config = $query->first();

        // 2. If doctor has active gateway, initialize and return it
        if ($config && $config->isConfigured()) {
            return $this->buildConfiguredGateway($config);
        }

        // 3. Fallback to clinic-level gateway
        return $this->forClinic($staff->clinic, $gatewayName);
    }

    /**
     * Resolve the currency from the same scoped gateway configuration used for payment initiation.
     */
    public function currencyFor(Clinic $clinic, ?ClinicStaff $staff, string $gatewayName): string
    {
        $normalizedGateway = strtolower($gatewayName);
        $currency = null;

        if ($staff) {
            $currency = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('clinic_staff_id', $staff->id)
                ->where('gateway_name', $normalizedGateway)
                ->where('is_active', true)
                ->value('currency');
        }

        if (! $currency) {
            $currency = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereNull('clinic_staff_id')
                ->where('gateway_name', $normalizedGateway)
                ->where('is_active', true)
                ->value('currency');
        }

        return strtoupper((string) ($currency ?: ($normalizedGateway === 'moyasar' ? 'SAR' : 'EGP')));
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

        // Find clinic-level gateway (where clinic_staff_id is null)
        $query = ClinicPaymentGateway::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->whereNull('clinic_staff_id')
            ->where('is_active', true);

        if ($gatewayName) {
            $query->where('gateway_name', $gatewayName);
        }

        /** @var ClinicPaymentGateway|null $config */
        $config = $query->first();

        if (! $config || ! $config->is_active || ! $config->isConfigured()) {
            // An explicitly requested provider must never silently resolve to another provider.
            if ($gatewayName !== null) {
                return $this->gateway($gatewayName);
            }

            // Only an omitted provider may use the clinic's active default.
            $config = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereNull('clinic_staff_id')
                ->where('is_active', true)
                ->first();
        }

        if (! $config || ! $config->is_active || ! $config->isConfigured()) {
            return $this->gateway('cash');
        }

        return $this->buildConfiguredGateway($config);
    }

    /**
     * Build and configure gateway driver instance from model record.
     */
    protected function buildConfiguredGateway(ClinicPaymentGateway $config): PaymentGatewayInterface
    {
        $driver = $this->gateway($config->gateway_name ?: 'paymob');

        if ($config->gateway_name === 'moyasar') {
            return $driver->setCredentials([
                'api_key' => $config->api_key,
                'publishable_key' => $config->publishable_key,
                'currency' => $config->currency ?: 'SAR',
                'hmac_secret' => $config->hmac_secret,
                'extra_settings' => $config->extra_settings ?? [],
            ]);
        }

        return $driver->setCredentials([
            'api_key' => $config->api_key,
            'integration_id_card' => $config->integration_id_card,
            'integration_id_wallet' => $config->integration_id_wallet,
            'iframe_id' => $config->iframe_id,
            'hmac_secret' => $config->hmac_secret,
            'currency' => $config->currency ?: 'EGP',
            'extra_settings' => $config->extra_settings ?? [],
        ]);
    }

    /**
     * Get platform gateway instance (used for clinic subscriptions / renewals).
     */
    public function forPlatform(string $gatewayName = 'paymob'): PaymentGatewayInterface
    {
        $driver = $this->gateway($gatewayName);

        /** @var \Modules\Payment\Models\PlatformPaymentGateway|null $config */
        $config = null;
        try {
            $config = \Modules\Payment\Models\PlatformPaymentGateway::where('gateway_name', $gatewayName)->first();
        } catch (\Throwable $e) {
            // In testing or before migration
        }

        if ($config && $config->isConfigured()) {
            return $driver->setCredentials([
                'api_key' => $config->api_key,
                'integration_id_card' => $config->integration_id_card,
                'integration_id_wallet' => $config->integration_id_wallet ?: $config->integration_id_card,
                'iframe_id' => $config->iframe_id,
                'hmac_secret' => $config->hmac_secret,
                'currency' => $config->currency ?: 'EGP',
            ]);
        }

        return $driver->setCredentials([
            'api_key' => config('services.paymob.platform_api_key', config('services.paymob.api_key', '')),
            'integration_id_card' => config('services.paymob.platform_integration_id', config('services.paymob.integration_id', '')),
            'integration_id_wallet' => config('services.paymob.platform_wallet_integration_id', ''),
            'iframe_id' => config('services.paymob.platform_iframe_id', config('services.paymob.iframe_id', '')),
            'hmac_secret' => config('services.paymob.platform_hmac_secret', config('services.paymob.hmac_secret', '')),
            'currency' => 'EGP',
        ]);
    }

    /**
     * Get list of available payment methods for a given clinic and optional doctor (ClinicStaff).
     * Cash is ALWAYS the default first item.
     * Dynamic payment channels for Moyasar (Mada, Apple Pay, STC Pay, Credit Card, Sadad)
     * and Paymob are configured per-doctor or per-clinic.
     */
    public function getAvailablePaymentMethods(Clinic $clinic, ?ClinicStaff $staff = null): array
    {
        $methods = [
            [
                'id' => 'cash',
                'title' => 'الدفع عند الوصول في مقر العيادة (كاش)',
                'icon' => 'payments',
                'badge' => 'الافتراضي',
                'provider' => 'clinic',
                'is_online' => false,
                'subtitle' => 'سداد القيمة نقداً لموظف الاستقبال عند الحضور لمقر العيادة دون الحاجة لبطاقة بنكية',
            ],
        ];

        try {
            // 0. Live Verification: Check if clinic has online payments enabled and configured
            if (! $clinic->hasOnlinePaymentsEnabled()) {
                return $methods;
            }

            // 1. Resolve active gateways: Check Doctor-specific gateways first, then clinic-level gateways
            /** @var \Illuminate\Support\Collection<int, ClinicPaymentGateway> $gateways */
            $gateways = collect();

            if ($staff) {
                $gateways = ClinicPaymentGateway::where('clinic_id', $clinic->id)
                    ->where('clinic_staff_id', $staff->id)
                    ->where('is_active', true)
                    ->get();
            }

            // Fallback to clinic-level gateways if no doctor-specific active gateways exist
            if ($gateways->isEmpty()) {
                $gateways = ClinicPaymentGateway::where('clinic_id', $clinic->id)
                    ->whereNull('clinic_staff_id')
                    ->where('is_active', true)
                    ->get();
            }

            if ($gateways->isEmpty()) {
                return $methods;
            }

            // 2. Populate methods based on all active and configured gateway drivers
            foreach ($gateways as $gateway) {
                if (! $gateway->isConfigured()) {
                    continue;
                }

                // 3. Populate methods based on gateway driver
                if ($gateway->gateway_name === 'moyasar') {
                    $enabled = $gateway->enabled_methods;

                    // Mada (مدى)
                    if (in_array('mada', $enabled, true)) {
                        $methods[] = [
                            'id' => 'moyasar_mada',
                            'title' => 'بطاقة مدى البنكية (Mada)',
                            'icon' => 'credit_card',
                            'badge' => 'مدى السعودية',
                            'provider' => 'moyasar',
                            'is_online' => true,
                            'subtitle' => 'دفع فوري وآمن عبر بطاقات مدى الصادرة من البنوك السعودية',
                        ];
                    }

                    // Apple Pay (أبل باي)
                    if (in_array('applepay', $enabled, true)) {
                        $methods[] = [
                            'id' => 'moyasar_applepay',
                            'title' => 'أبل باي (Apple Pay)',
                            'icon' => 'phone_iphone',
                            'badge' => 'سريع بنقرة واحدة',
                            'provider' => 'moyasar',
                            'is_online' => true,
                            'subtitle' => 'السداد الفوري المباشر بلمسة واحدة أو Face ID عبر Apple Pay',
                        ];
                    }

                    // Credit Card (فيزا وماستركارد)
                    if (in_array('creditcard', $enabled, true)) {
                        $methods[] = [
                            'id' => 'moyasar_creditcard',
                            'title' => 'بطاقة ائتمانية (Visa / Mastercard)',
                            'icon' => 'credit_card',
                            'badge' => '3D Secure آمن',
                            'provider' => 'moyasar',
                            'is_online' => true,
                            'subtitle' => 'الدفع المباشر بالبطاقات الائتمانية الدولية مع حماية مصرفية مشفرة',
                        ];
                    }

                    // STC Pay (إس تي سي باي)
                    if (in_array('stcpay', $enabled, true)) {
                        $methods[] = [
                            'id' => 'moyasar_stcpay',
                            'title' => 'إس تي سي باي (STC Pay)',
                            'icon' => 'account_balance_wallet',
                            'badge' => 'سداد لحظي عبر الجوال',
                            'provider' => 'moyasar',
                            'is_online' => true,
                            'subtitle' => 'الخصم اللحظي المباشر من محفظة STC Pay برقم هاتفك المسجل',
                        ];
                    }

                    // SADAD (سداد)
                    if (in_array('sadad', $enabled, true)) {
                        $methods[] = [
                            'id' => 'moyasar_sadad',
                            'title' => 'سداد للمدفوعات (SADAD)',
                            'icon' => 'receipt_long',
                            'badge' => 'نظام سداد الوطني',
                            'provider' => 'moyasar',
                            'is_online' => true,
                            'subtitle' => 'الدفع عبر الحساب البنكي المباشر بنظام سداد للمدفوعات',
                        ];
                    }
                } else {
                    // Paymob Gateways
                    if (! empty($gateway->integration_id_card)) {
                        $methods[] = [
                            'id' => 'card',
                            'title' => 'بطاقة بنكية وكروت ميزة (Visa / Mastercard / Meeza)',
                            'icon' => 'credit_card',
                            'badge' => 'سداد فوري ومؤكد',
                            'provider' => 'paymob',
                            'is_online' => true,
                            'subtitle' => 'دفع إلكتروني فوري ومحمي بأعلى معايير التشفير والأمان البنكي المصرفي (3D Secure)',
                        ];
                    }

                    if (! empty($gateway->integration_id_wallet)) {
                        $methods[] = [
                            'id' => 'wallet',
                            'title' => 'المحافظ الإلكترونية (فودافون كاش، أورنج، اتصالات، WE Pay)',
                            'icon' => 'account_balance_wallet',
                            'badge' => 'سداد لحظي عبر الهاتف',
                            'provider' => 'paymob',
                            'is_online' => true,
                            'subtitle' => 'خصم فوري مباشر من رصيد محفظتك الرقمية برقم الهاتف المسجل بطلب تأكيد سريع',
                        ];
                    }

                    if (in_array('instapay', $gateway->enabled_methods, true)) {
                        $methods[] = [
                            'id' => 'paymob_instapay',
                            'title' => 'إنستاباي (InstaPay - شبكة المدفوعات اللحظية)',
                            'icon' => 'bolt',
                            'badge' => 'تحويل بنكي لحظي IPA',
                            'provider' => 'paymob',
                            'is_online' => true,
                            'subtitle' => 'الدفع المباشر والآمن عبر حسابك البنكي وتطبيق InstaPay بدون أي رسوم إضافية',
                        ];
                    }

                    if (in_array('kiosk', $gateway->enabled_methods, true)) {
                        $methods[] = [
                            'id' => 'paymob_kiosk',
                            'title' => 'منافذ التحصيل الإلكتروني (فوري، أمان، مصاري، Bee)',
                            'icon' => 'storefront',
                            'badge' => 'كود سداد 24 ساعة',
                            'provider' => 'paymob',
                            'is_online' => true,
                            'subtitle' => 'استخراج كود دفع رقمي فوري صالح للسداد في أي منفذ تجاري أو كشك قريب منك',
                        ];
                    }
                }
            } // end foreach gateways
        } catch (\Throwable) {
        }

        return $methods;
    }
}
