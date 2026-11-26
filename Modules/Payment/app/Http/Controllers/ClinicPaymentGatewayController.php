<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\PaymentManager;

class ClinicPaymentGatewayController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /** Update the Paymob account for one doctor in this clinic. */
    public function update(Request $request, Clinic $clinic): RedirectResponse
    {
        // 1. Ensure clinic has online-payments feature enabled
        if (! $clinic->hasFeature('online-payments')) {
            toastr()->error('لا يمكن تفعيل بوابة الدفع لأن ميزة الدفع الإلكتروني (online-payments) غير مفعلة في باقة هذه العيادة. يرجى تفعيلها أولاً.');

            return redirect()->back();
        }

        $validated = $request->validate([
            'gateway_name' => ['required', 'string', 'in:paymob'],
            'clinic_staff_id' => ['required', 'integer', 'exists:clinic_staff,id'],
            'mode' => ['required', 'string', 'in:sandbox_test'],
            'is_active' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string'],
            'integration_id_card' => ['nullable', 'string'],
            'integration_id_wallet' => ['nullable', 'string'],
            'iframe_id' => ['nullable', 'string'],
            'hmac_secret' => ['nullable', 'string'],
            'sandbox_api_key' => ['nullable', 'string'],
            'sandbox_secret_key' => ['nullable', 'string', 'max:500'],
            'sandbox_public_key' => ['nullable', 'string', 'max:500'],
            'sandbox_integration_id_card' => ['nullable', 'string'],
            'sandbox_integration_id_wallet' => ['nullable', 'string'],
            'sandbox_integration_id_cash' => ['nullable', 'string'],
            'sandbox_iframe_id' => ['nullable', 'string'],
            'sandbox_hmac_secret' => ['nullable', 'string'],
            'currency' => ['nullable', 'string', 'max:10'],
        ]);

        $staffId = (int) $validated['clinic_staff_id'];
        $doctorExistsInClinic = ClinicStaff::query()
            ->whereKey($staffId)
            ->where('clinic_id', $clinic->id)
            ->where('staff_type', 'doctor')
            ->exists();

        if (! $doctorExistsInClinic) {
            abort(422, 'يجب ربط بيانات Paymob بطبيب تابع لهذه العيادة.');
        }

        $gateway = ClinicPaymentGateway::withoutGlobalScopes()->firstOrNew([
            'clinic_id' => $clinic->id,
            'clinic_staff_id' => $staffId,
            'gateway_name' => 'paymob',
        ]);
        $this->persistDoctorPaymobGateway(
            $gateway,
            $request,
            $validated['mode'],
            $request->boolean('is_active'),
            $clinic->id,
            $staffId
        );

        Log::info('Doctor-scoped Paymob Sandbox configuration updated by operator.', [
            'operator_id' => $request->user()?->getAuthIdentifier(),
            'clinic_id' => (int) $clinic->id,
            'doctor_id' => $staffId,
            'gateway' => 'paymob',
            'mode' => $validated['mode'],
            'is_active' => $request->boolean('is_active'),
        ]);

        toastr()->success('تم حفظ إعدادات Paymob الخاصة بالطبيب بنجاح.');

        return redirect()->back();
    }

    /** Test the selected doctor's explicitly configured Paymob account. */
    public function testConnection(Request $request, Clinic $clinic): JsonResponse
    {
        $validated = $request->validate([
            'gateway_name' => ['nullable', 'string', 'in:paymob'],
            'clinic_staff_id' => ['required', 'integer', 'exists:clinic_staff,id'],
        ]);

        $doctor = ClinicStaff::query()
            ->whereKey((int) $validated['clinic_staff_id'])
            ->where('clinic_id', $clinic->id)
            ->where('staff_type', 'doctor')
            ->first();

        if (! $doctor) {
            return response()->json(['success' => false, 'message' => 'الطبيب المحدد لا يتبع لهذه العيادة.'], 422);
        }

        $gatewayConfig = ClinicPaymentGateway::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('clinic_staff_id', $doctor->id)
            ->where('gateway_name', 'paymob')
            ->first();
        if (! $gatewayConfig) {
            return response()->json(['success' => false, 'message' => 'لم يتم حفظ إعدادات Paymob لهذا الطبيب بعد.'], 404);
        }

        $result = $this->paymentManager->forDoctorConfiguration($gatewayConfig)->testConnection();
        $credentialFingerprint = $gatewayConfig->currentCredentialFingerprint();
        $integrationVerified = ($result['success'] ?? false) === true
            && ($result['integration_verified'] ?? false) === true
            && is_array($result['verified_channels'] ?? null)
            && $result['verified_channels'] !== []
            && is_string($result['merchant_ref'] ?? null)
            && preg_match('/^[a-f0-9]{64}$/', $result['merchant_ref']) === 1
            && $credentialFingerprint !== null;

        if (! $integrationVerified) {
            $settings = $gatewayConfig->extra_settings ?? [];
            unset($settings['verified_methods']);
            $gatewayConfig->forceFill([
                'is_active' => false,
                'test_verified_at' => null,
                'verified_credential_fingerprint' => null,
                'verified_merchant_fingerprint' => null,
                'extra_settings' => $settings,
            ])->save();
            $result['success'] = false;
            $result['integration_verified'] = false;
            unset($result['merchant_ref']);
        } else {
            $merchantRef = $result['merchant_ref'];
            $anotherDoctorOwnsMerchant = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('gateway_name', 'paymob')
                ->where('verified_merchant_fingerprint', $merchantRef)
                ->where('id', '<>', $gatewayConfig->getKey())
                ->exists();

            if ($anotherDoctorOwnsMerchant) {
                $settings = $gatewayConfig->extra_settings ?? [];
                unset($settings['verified_methods']);
                $gatewayConfig->forceFill([
                    'is_active' => false,
                    'test_verified_at' => null,
                    'verified_credential_fingerprint' => null,
                    'verified_merchant_fingerprint' => null,
                    'extra_settings' => $settings,
                ])->save();
                Log::warning('Paymob merchant profile is already assigned to another doctor.', [
                    'operator_id' => $request->user()?->getAuthIdentifier(),
                    'clinic_id' => (int) $clinic->id,
                    'doctor_id' => (int) $doctor->id,
                ]);

                return response()->json([
                    'success' => false,
                    'integration_verified' => false,
                    'message' => 'حساب Paymob هذا مرتبط بالفعل بطبيب آخر. يجب استخدام حساب تاجر مستقل.',
                ], 409);
            }

            try {
                $settings = $gatewayConfig->extra_settings ?? [];
                $settings['verified_methods'] = array_values(array_intersect(
                    $result['verified_channels'],
                    ['card', 'wallet', 'cash']
                ));
                $gatewayConfig->forceFill([
                    'test_verified_at' => now(),
                    'verified_credential_fingerprint' => $credentialFingerprint,
                    'verified_merchant_fingerprint' => $merchantRef,
                    'extra_settings' => $settings,
                ])->save();
            } catch (\Illuminate\Database\QueryException $exception) {
                if (! str_contains(strtolower($exception->getMessage()), 'doctor_paymob_merchant_fingerprint_unique')) {
                    throw $exception;
                }

                $gatewayConfig->forceFill([
                    'is_active' => false,
                    'test_verified_at' => null,
                    'verified_credential_fingerprint' => null,
                    'verified_merchant_fingerprint' => null,
                    'extra_settings' => array_diff_key(
                        $gatewayConfig->extra_settings ?? [],
                        ['verified_methods' => true]
                    ),
                ])->save();

                return response()->json([
                    'success' => false,
                    'integration_verified' => false,
                    'message' => 'حساب Paymob هذا مرتبط بالفعل بطبيب آخر. يجب استخدام حساب تاجر مستقل.',
                ], 409);
            }

            unset($result['merchant_ref']);
        }

        Log::info('Doctor-scoped Paymob Sandbox credentials tested by operator.', [
            'operator_id' => $request->user()?->getAuthIdentifier(),
            'clinic_id' => (int) $clinic->id,
            'doctor_id' => (int) $doctor->id,
            'success' => (bool) $result['success'],
        ]);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * API: Get gateway configurations for the authenticated doctor.
     * GET /api/v1/doctor/payment-gateways
     */
    public function getDoctorGateways(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof ClinicStaff || strtolower((string) $user->staff_type) !== 'doctor') {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 401);
        }

        $gateways = ClinicPaymentGateway::where('clinic_id', $user->clinic_id)
            ->where('clinic_staff_id', $user->id)
            ->where('gateway_name', 'paymob')
            ->get();

        return response()->json([
            'success' => true,
            'gateways' => $gateways->map(function ($gw) {
                return [
                    'id' => $gw->id,
                    'gateway_name' => $gw->gateway_name,
                    'is_active' => $gw->is_active,
                    'is_configured' => $gw->isConfigured(),
                    'currency' => $gw->currency,
                    'publishable_key' => $gw->publishable_key,
                    'enabled_methods' => $gw->enabled_methods,
                    'verified_methods' => $gw->extra_settings['verified_methods'] ?? [],
                    'webhook_url' => $gw->webhook_url,
                ];
            }),
        ]);
    }

    /**
     * API: Save or update gateway settings for the authenticated doctor.
     * POST /api/v1/doctor/payment-gateways
     */
    public function updateDoctorGateway(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof ClinicStaff || strtolower((string) $user->staff_type) !== 'doctor') {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 401);
        }

        return response()->json([
            'success' => false,
            'message' => 'إعداد بيانات Paymob وتفعيلها متاح لمسؤول النظام فقط.',
        ], 403);
    }

    /**
     * API: Toggle a Paymob card or wallet channel for the authenticated doctor.
     * POST /api/v1/doctor/payment-gateways/toggle-method
     */
    public function toggleDoctorMethod(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof ClinicStaff || strtolower((string) $user->staff_type) !== 'doctor') {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 401);
        }

        $request->validate([
            'method' => ['required', 'string', 'in:card,wallet,cash'],
            'enabled' => ['required', 'boolean'],
            'gateway_name' => ['nullable', 'string', 'in:paymob'],
        ]);
        $method = $request->input('method');
        $enabled = $request->boolean('enabled');
        $gatewayName = strtolower($request->input('gateway_name', 'paymob'));
        if ($gatewayName !== 'paymob') {
            return response()->json(['success' => false, 'message' => 'وسائل الدفع المتاحة حالياً هي Paymob فقط.'], 422);
        }

        $gateway = ClinicPaymentGateway::where('clinic_id', $user->clinic_id)
            ->where('clinic_staff_id', $user->id)
            ->where('gateway_name', $gatewayName)
            ->first();

        if (! $gateway) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم إعداد بوابة الدفع بعد لهذا الطبيب.',
            ], 404);
        }

        $extra = $gateway->extra_settings ?? [];
        $verifiedMethods = array_values(array_intersect(
            $extra['verified_methods'] ?? [],
            ['card', 'wallet', 'cash']
        ));
        $methods = array_values(array_intersect(
            $extra['enabled_methods'] ?? ['card', 'wallet'],
            ['card', 'wallet', 'cash']
        ));

        if ($enabled && ! in_array($method, $verifiedMethods, true)) {
            return response()->json([
                'success' => false,
                'message' => 'يجب اختبار رقم تكامل وسيلة الدفع بنجاح قبل تفعيلها.',
            ], 422);
        }

        if ($enabled && ! in_array($method, $methods, true)) {
            $methods[] = $method;
        } elseif (! $enabled && in_array($method, $methods, true)) {
            $methods = array_values(array_diff($methods, [$method]));
        }

        $extra['enabled_methods'] = $methods;
        $gateway->extra_settings = $extra;
        $gateway->save();

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث حالة وسيلة الدفع بنجاح.',
            'enabled_methods' => $methods,
        ]);
    }

    /**
     * Persist exactly one doctor's Paymob account without mixing sandbox and live fields.
     * Secret database fields are encrypted by ClinicPaymentGateway model mutators.
     */
    private function persistDoctorPaymobGateway(
        ClinicPaymentGateway $gateway,
        Request $request,
        string $mode,
        bool $isActive,
        int $clinicId,
        int $staffId
    ): void {
        if ($mode !== 'sandbox_test') {
            abort(422, 'يُسمح لحسابات الأطباء في إصدار Android الحالي باستخدام Sandbox فقط.');
        }

        $settings = $gateway->extra_settings ?? [];
        unset($settings['environment']);
        $settings['mode'] = $mode;

        $sandboxFields = [
            'sandbox_api_key',
            'sandbox_secret_key',
            'sandbox_public_key',
            'sandbox_integration_id_card',
            'sandbox_integration_id_wallet',
            'sandbox_integration_id_cash',
            'sandbox_iframe_id',
            'sandbox_hmac_secret',
        ];
        $liveFields = [
            'api_key',
            'integration_id_card',
            'integration_id_wallet',
            'iframe_id',
            'hmac_secret',
        ];

        $data = [
            'clinic_id' => $clinicId,
            'clinic_staff_id' => $staffId,
            'gateway_name' => 'paymob',
            'is_active' => $isActive,
            'currency' => $request->input('currency') ?: ($gateway->currency ?: 'EGP'),
        ];

        if ($mode === 'sandbox_test') {
            foreach ($sandboxFields as $field) {
                if ($request->filled($field)) {
                    $settings[$field] = $request->input($field);
                }
            }
            foreach ($liveFields as $field) {
                $data[$field] = null;
            }
        } elseif ($mode === 'production_live') {
            foreach ($sandboxFields as $field) {
                unset($settings[$field]);
            }
            foreach ($liveFields as $field) {
                $data[$field] = $request->filled($field)
                    ? $request->input($field)
                    : $gateway->{$field};
            }
        } else {
            foreach ($sandboxFields as $field) {
                unset($settings[$field]);
            }
            foreach ($liveFields as $field) {
                $data[$field] = null;
            }
        }

        $previousFingerprint = $gateway->currentCredentialFingerprint();
        $gateway->fill($data + ['extra_settings' => $settings]);
        $currentFingerprint = $gateway->currentCredentialFingerprint();

        if ($currentFingerprint === null) {
            abort(503, 'تعذر إنشاء بصمة آمنة لبيانات حساب Paymob.');
        }

        if ($previousFingerprint === null || ! hash_equals($previousFingerprint, $currentFingerprint)) {
            unset($settings['verified_methods']);
            $gateway->extra_settings = $settings;
            $gateway->test_verified_at = null;
            $gateway->verified_credential_fingerprint = null;
            $gateway->verified_merchant_fingerprint = null;
            $gateway->is_active = false;
        }

        if ($isActive && ! $gateway->isConfigured()) {
            abort(422, 'بيانات Paymob الخاصة بهذا الطبيب غير مكتملة لهذا الوضع.');
        }

        $verifiedAt = $gateway->test_verified_at;
        $verifiedFingerprint = (string) $gateway->verified_credential_fingerprint;
        $currentFingerprint = $gateway->currentCredentialFingerprint();
        if ($isActive && (
            ! $verifiedAt
            || $verifiedAt->lt(now()->subMinutes(30))
            || $currentFingerprint === null
            || ! hash_equals($currentFingerprint, $verifiedFingerprint)
            || ! preg_match('/^[a-f0-9]{64}$/', (string) $gateway->verified_merchant_fingerprint)
        )) {
            abort(422, 'يجب اختبار بيانات Paymob الحالية بنجاح خلال آخر 30 دقيقة قبل تفعيلها.');
        }

        $gateway->is_active = $isActive;
        $gateway->save();
    }
}
