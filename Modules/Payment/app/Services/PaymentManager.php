<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\Gateways\CashGateway;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Models\Payment;

class PaymentManager
{
    /**
     * Get instance of a gateway driver by name.
     */
    public function gateway(string $name = 'paymob'): PaymentGatewayInterface
    {
        return match (strtolower($name)) {
            'paymob' => app(PaymobGateway::class),
            'cash' => app(CashGateway::class),
            default => throw new \InvalidArgumentException("بوابة الدفع [{$name}] غير مدعومة حالياً."),
        };
    }

    /**
     * Get the Paymob account configured specifically for a doctor.
     * Doctor booking payments never inherit another doctor's or clinic-level credentials.
     */
    public function forDoctor(ClinicStaff $staff, ?string $gatewayName = null): PaymentGatewayInterface
    {
        $gatewayName = strtolower($gatewayName ?? 'paymob');

        if ($gatewayName === 'cash') {
            return $this->gateway('cash');
        }

        if ($gatewayName !== 'paymob') {
            throw new \InvalidArgumentException(__('دفع حجوزات الأطباء يدعم Paymob فقط.'));
        }

        if (strtolower((string) $staff->staff_type) !== 'doctor' || empty($staff->clinic_id)) {
            return $this->unconfiguredPaymobGateway();
        }

        // 1. Check doctor-specific active gateway configuration
        $query = ClinicPaymentGateway::withoutGlobalScopes()
            ->where('clinic_id', $staff->clinic_id)
            ->where('clinic_staff_id', $staff->id)
            ->where('gateway_name', 'paymob')
            ->where('is_active', true);

        /** @var ClinicPaymentGateway|null $config */
        $config = $query->first();

        // 2. If doctor has active gateway, initialize and return it
        if ($config && $config->isSandboxVerified()) {
            return $this->buildConfiguredGateway($config, true);
        }

        // Missing doctor setup fails closed instead of borrowing clinic or platform credentials.
        return $this->unconfiguredPaymobGateway();
    }

    /** Return an exact doctor-owned account for the restricted operator connection test, even while inactive. */
    public function forDoctorConfiguration(ClinicPaymentGateway $config): PaymentGatewayInterface
    {
        $extra = $config->extra_settings ?? [];
        $mode = strtolower(trim((string) ($extra['mode'] ?? $extra['environment'] ?? '')));
        $isSupportedConfigured = $config->isSandboxConfigured()
            || (app()->isProduction() && in_array($mode, ['live', 'production', 'production_live'], true) && $config->isConfigured());

        if ($config->gateway_name !== 'paymob'
            || empty($config->clinic_id)
            || empty($config->clinic_staff_id)
            || ! $isSupportedConfigured) {
            return $this->unconfiguredPaymobGateway();
        }

        $doctorExists = ClinicStaff::withoutGlobalScopes()
            ->whereKey($config->clinic_staff_id)
            ->where('clinic_id', $config->clinic_id)
            ->where('staff_type', 'doctor')
            ->exists();

        return $doctorExists ? $this->buildConfiguredGateway($config, true) : $this->unconfiguredPaymobGateway();
    }

    /** Resolve the exact verified doctor account and integration generation that captured a payment. */
    public function forCapturedDoctorPayment(Payment $payment, Appointment $appointment): PaymentGatewayInterface
    {
        if (strtolower((string) $payment->gateway_name) !== 'paymob'
            || (int) $payment->clinic_id !== (int) $appointment->clinic_id
            || (int) $payment->appointment_id !== (int) $appointment->id
            || empty($payment->doctor_gateway_id)
            || ! is_string($payment->credential_generation)
            || preg_match('/^[a-f0-9]{64}$/', $payment->credential_generation) !== 1
            || empty($payment->attempt_integration_id)
            || empty($appointment->clinic_staff_id)) {
            throw new \InvalidArgumentException(__('بيانات حساب الدفع الأصلي غير مكتملة؛ لا يمكن تنفيذ الاسترداد بأمان.'));
        }

        $channel = match (strtolower((string) $payment->payment_method)) {
            'card' => 'card',
            'wallet' => 'wallet',
            default => null,
        };
        if ($channel === null) {
            throw new \InvalidArgumentException(__('قناة الدفع هذه لا تدعم الاسترداد الآلي.'));
        }

        $config = ClinicPaymentGateway::withoutGlobalScopes()
            ->whereKey($payment->doctor_gateway_id)
            ->where('clinic_id', $appointment->clinic_id)
            ->where('clinic_staff_id', $appointment->clinic_staff_id)
            ->where('gateway_name', 'paymob')
            ->first();

        $settings = $config?->extra_settings ?? [];
        $integrationId = $settings['sandbox_integration_id_'.$channel] ?? null;
        // Same fingerprint the payment stored when checkout started (AppointmentService),
        // so a refund only goes through the account and keys that took the money.
        $gateway = $config ? $this->forDoctorConfiguration($config) : null;
        $fingerprint = $config?->checkoutFingerprintFor($channel);
        if (! $config
            || ! $config->hasVerifiedSandboxCredentials()
            || ! $config->isMethodVerified($channel)
            || ! is_string($integrationId)
            || ! hash_equals($integrationId, (string) $payment->attempt_integration_id)
            || ! is_string($fingerprint)
            || ! hash_equals($fingerprint, $payment->credential_generation)) {
            throw new \InvalidArgumentException(__('تعذر مطابقة حساب الطبيب وقناة الدفع الأصليين لهذه المعاملة.'));
        }

        return $gateway;
    }

    /**
     * Resolve the currency from the same scoped gateway configuration used for payment initiation.
     */
    public function currencyFor(Clinic $clinic, ?ClinicStaff $staff, string $gatewayName): string
    {
        $normalizedGateway = strtolower($gatewayName);
        $currency = null;

        if ($staff && (int) $staff->clinic_id === (int) $clinic->id && strtolower((string) $staff->staff_type) === 'doctor') {
            $currency = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('clinic_staff_id', $staff->id)
                ->where('gateway_name', $normalizedGateway)
                ->where('is_active', true)
                ->value('currency');
        }

        return strtoupper((string) ($currency ?: 'EGP'));
    }

    /** Clinic-wide Paymob credentials are disabled; appointment payments require a doctor account. */
    public function forClinic(Clinic $clinic, ?string $gatewayName = null): PaymentGatewayInterface
    {
        $gatewayName = strtolower($gatewayName ?? 'paymob');

        if ($gatewayName === 'cash') {
            return $this->gateway('cash');
        }

        if ($gatewayName !== 'paymob') {
            throw new \InvalidArgumentException(__('العيادة لا تملك حساب دفع مشتركاً؛ استخدم حساب الطبيب المحدد.'));
        }

        return $this->unconfiguredPaymobGateway();
    }

    /**
     * Build and configure gateway driver instance from model record.
     */
    protected function buildConfiguredGateway(ClinicPaymentGateway $config, bool $strictCredentials = false): PaymentGatewayInterface
    {
        $driver = $this->gateway($config->gateway_name ?: 'paymob');

        $extraSettings = $config->extra_settings ?? [];
        $mode = $extraSettings['mode'] ?? $extraSettings['environment'] ?? null;

        return $driver->setCredentials([
            'api_key' => $config->api_key,
            'integration_id_card' => $config->integration_id_card,
            'integration_id_wallet' => $config->integration_id_wallet,
            'iframe_id' => $config->iframe_id,
            'hmac_secret' => $config->hmac_secret,
            'currency' => $config->currency ?: 'EGP',
            'mode' => $mode,
            'strict_credentials' => $strictCredentials,
            'base_url' => PaymobGateway::EGYPT_API_BASE_URL,
            'doctor_account_id' => $config->getKey(),
            'doctor_id' => $config->clinic_staff_id,
            'clinic_id' => $config->clinic_id,
            'enabled_methods' => $config->enabled_methods,
            'verified_methods' => $extraSettings['verified_methods'] ?? [],
            'sandbox_api_key' => $extraSettings['sandbox_api_key'] ?? null,
            'sandbox_secret_key' => $extraSettings['sandbox_secret_key'] ?? null,
            'sandbox_public_key' => $extraSettings['sandbox_public_key'] ?? null,
            'sandbox_integration_id_card' => $extraSettings['sandbox_integration_id_card'] ?? null,
            'sandbox_integration_id_wallet' => $extraSettings['sandbox_integration_id_wallet'] ?? null,
            'sandbox_integration_id_cash' => $extraSettings['sandbox_integration_id_cash'] ?? null,
            'sandbox_iframe_id' => $extraSettings['sandbox_iframe_id'] ?? null,
            'sandbox_hmac_secret' => $extraSettings['sandbox_hmac_secret'] ?? null,
            'extra_settings' => $extraSettings,
        ]);
    }

    /**
     * Get platform gateway instance (used for clinic subscriptions / renewals).
     */
    public function forPlatform(string $gatewayName = 'paymob'): PaymentGatewayInterface
    {
        $gatewayName = strtolower($gatewayName);
        if ($gatewayName !== 'paymob') {
            throw new \InvalidArgumentException(__('بوابة الدفع المتاحة للمنصة هي Paymob فقط.'));
        }

        $driver = $this->gateway($gatewayName);

        /** @var \Modules\Payment\Models\PlatformPaymentGateway|null $config */
        $config = null;
        try {
            $config = \Modules\Payment\Models\PlatformPaymentGateway::where('gateway_name', $gatewayName)
                ->where('is_active', true)
                ->first();
        } catch (\Throwable $e) {
            // In testing or before migration
        }

        if ($config && $config->isConfigured()) {
            $extra = $config->extra_settings ?? [];
            $mode = $config->mode ?? $extra['mode'] ?? $extra['environment'] ?? null;
            $isTestMode = in_array(strtolower(trim((string) $mode)), ['test', 'sandbox', 'sandbox_test'], true);

            return $driver->setCredentials([
                'api_key' => $config->api_key,
                'integration_id_card' => $config->integration_id_card,
                'integration_id_wallet' => $config->integration_id_wallet,
                'iframe_id' => $config->iframe_id,
                'hmac_secret' => $config->hmac_secret,
                'currency' => $config->currency ?: 'EGP',
                'mode' => $mode,
                'strict_credentials' => true,
                'sandbox_api_key' => $extra['sandbox_api_key'] ?? ($isTestMode ? $config->api_key : null),
                'sandbox_integration_id_card' => $extra['sandbox_integration_id_card'] ?? ($isTestMode ? $config->integration_id_card : null),
                'sandbox_integration_id_wallet' => $extra['sandbox_integration_id_wallet'] ?? ($isTestMode ? $config->integration_id_wallet : null),
                'sandbox_integration_id_cash' => $extra['sandbox_integration_id_cash'] ?? null,
                'sandbox_iframe_id' => $extra['sandbox_iframe_id'] ?? ($isTestMode ? $config->iframe_id : null),
                'sandbox_hmac_secret' => $extra['sandbox_hmac_secret'] ?? ($isTestMode ? $config->hmac_secret : null),
                'extra_settings' => $extra,
            ]);
        }

        return $this->unconfiguredPaymobGateway('platform_gateway_not_configured');
    }

    private function unconfiguredPaymobGateway(string $mode = 'doctor_gateway_not_configured'): PaymentGatewayInterface
    {
        return $this->gateway('paymob')->setCredentials([
            'mode' => $mode,
            'strict_credentials' => true,
            'extra_settings' => [],
        ]);
    }

    /**
     * Get cash plus Paymob methods configured for this doctor (or clinic when no doctor is supplied).
     */
    public function getAvailablePaymentMethods(Clinic $clinic, ?ClinicStaff $staff = null): array
    {
        // Drop any method the doctor switched off on the "payment methods" screen.
        $configured = $this->configuredPaymentMethods($clinic, $staff);
        $allowed = array_values(array_filter(
            $configured,
            fn (array $method) => \App\Support\ClinicPaymentToggles::allows((int) $clinic->id, (string) ($method['id'] ?? ''))
        ));

        // Never leave patients with no way to pay (e.g. cash off but no online account set up yet): keep cash.
        return $allowed !== [] ? $allowed : array_values(array_filter($configured, fn (array $m) => ($m['id'] ?? '') === 'cash'));
    }

    /**
     * Methods the clinic can take at all (cash, plus what the doctor's Paymob account supports).
     */
    protected function configuredPaymentMethods(Clinic $clinic, ?ClinicStaff $staff = null): array
    {
        $methods = [
            [
                'id' => 'cash',
                'title' => __('mobile.backend.payment_methods.cash.title'),
                'icon' => 'payments',
                'badge' => __('mobile.backend.payment_methods.cash.badge'),
                'provider' => 'clinic',
                'is_online' => false,
                'subtitle' => __('mobile.backend.payment_methods.cash.subtitle'),
            ],
        ];

        try {
            // 0. Live Verification: Check if clinic has online payments enabled and configured
            if (! $clinic->hasOnlinePaymentsEnabled()
                || ! $staff
                || strtolower((string) $staff->staff_type) !== 'doctor'
                || (int) $staff->clinic_id !== (int) $clinic->id) {
                return $methods;
            }

            // Resolve only the doctor's own account; clinic-wide rows are never eligible.
            /** @var \Illuminate\Support\Collection<int, ClinicPaymentGateway> $gateways */
            $gateways = collect();

            if ($staff) {
                $gateways = ClinicPaymentGateway::withoutGlobalScopes()->where('clinic_id', $clinic->id)
                    ->where('clinic_staff_id', $staff->id)
                    ->where('gateway_name', 'paymob')
                    ->where('is_active', true)
                    ->get();
            }

            // Never fall back to a clinic-wide integration for a doctor-specific booking.
            if ($staff && $gateways->isEmpty()) {
                return $methods;
            }

            if ($gateways->isEmpty()) {
                return $methods;
            }

            // 2. Populate methods based on all active and configured gateway drivers
            foreach ($gateways as $gateway) {
                if (! $gateway->isSandboxVerified()) {
                    continue;
                }

                // 3. Populate methods based on gateway driver
                if ($gateway->gateway_name !== 'paymob') {
                    continue;
                }

                $extra = $gateway->extra_settings ?? [];
                $cardIntegration = $extra['sandbox_integration_id_card'] ?? null;
                $walletIntegration = $extra['sandbox_integration_id_wallet'] ?? null;
                $cashIntegration = $extra['sandbox_integration_id_cash'] ?? null;
                $enabled = array_values(array_intersect(
                    $extra['enabled_methods'] ?? ['card', 'wallet'],
                    ['card', 'wallet', 'cash']
                ));
                $verified = array_values(array_intersect(
                    $extra['verified_methods'] ?? [],
                    ['card', 'wallet', 'cash']
                ));

                // Paymob Gateways
                if (! empty($cardIntegration) && in_array('card', $enabled, true) && in_array('card', $verified, true)) {
                    $methods[] = [
                        'id' => 'card',
                        'title' => __('mobile.backend.payment_methods.card.title'),
                        'icon' => 'credit_card',
                        'badge' => __('mobile.backend.payment_methods.card.badge'),
                        'provider' => 'paymob',
                        'is_online' => true,
                        'subtitle' => __('mobile.backend.payment_methods.card.subtitle'),
                    ];
                }

                if (! empty($walletIntegration) && in_array('wallet', $enabled, true) && in_array('wallet', $verified, true)) {
                    $methods[] = [
                        'id' => 'wallet',
                        'title' => __('mobile.backend.payment_methods.wallet.title'),
                        'icon' => 'account_balance_wallet',
                        'badge' => __('mobile.backend.payment_methods.wallet.badge'),
                        'provider' => 'paymob',
                        'is_online' => true,
                        'subtitle' => __('mobile.backend.payment_methods.wallet.subtitle'),
                    ];
                }

                if (! empty($cashIntegration) && in_array('cash', $enabled, true) && in_array('cash', $verified, true)) {
                    $methods[] = [
                        'id' => 'paymob_cash',
                        'title' => __('mobile.backend.payment_methods.paymob_cash.title'),
                        'icon' => 'local_atm',
                        'badge' => __('mobile.backend.payment_methods.paymob_cash.badge'),
                        'provider' => 'paymob',
                        'is_online' => true,
                        'subtitle' => __('mobile.backend.payment_methods.paymob_cash.subtitle'),
                    ];
                }

            } // end foreach gateways
        } catch (\Throwable) {
        }

        return $methods;
    }
}
