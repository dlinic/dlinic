<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\ActivityLogService;
use App\Services\Admin\AdminSecurityAlertService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\PaymentManager;

class ClinicPaymentGatewayController extends Controller
{
    public function __construct(protected PaymentManager $paymentManager) {}

    /** Update the Paymob account for one doctor in this clinic. */
    public function update(Request $request, Clinic $clinic): RedirectResponse
    {
        return app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, function () use ($request, $clinic): RedirectResponse {
            // 1. Ensure clinic has online-payments feature enabled
            if (! $clinic->hasFeature('online-payments')) {
                toastr()->error(__('admin.messages.online_payments_feature_required'));

                return redirect()->back();
            }

            $allowedModes = app()->isProduction()
                ? ['sandbox_test', 'production_live']
                : ['sandbox_test'];

            $validated = $request->validate([
                'gateway_name' => ['required', 'string', 'in:paymob'],
                'clinic_staff_id' => ['required', 'integer', $this->clinicStaffExistsRule()],
                'mode' => ['required', 'string', Rule::in($allowedModes)],
                'is_active' => ['nullable', 'boolean'],
                'api_key' => ['nullable', 'string'],
                'integration_id_card' => ['nullable', 'string'],
                'integration_id_wallet' => ['nullable', 'string'],
                'production_integration_id_cash' => ['nullable', 'string'],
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
            $doctorExistsInClinic = ClinicStaff::withoutGlobalScopes()
                ->whereKey($staffId)
                ->where('clinic_id', $clinic->id)
                ->where('staff_type', 'doctor')
                ->exists();

            if (! $doctorExistsInClinic) {
                abort(422, __('admin.messages.paymob_must_link_doctor'));
            }

            $gateway = ClinicPaymentGateway::withoutGlobalScopes()->firstOrNew([
                'clinic_id' => $clinic->id,
                'clinic_staff_id' => $staffId,
                'gateway_name' => 'paymob',
            ]);
            $oldMode = $gateway->extra_settings['mode'] ?? null;
            $oldIsActive = (bool) $gateway->is_active;

            $this->persistDoctorPaymobGateway(
                $gateway,
                $request,
                $validated['mode'],
                $request->boolean('is_active'),
                $clinic->id,
                $staffId
            );

            $changedFields = [];
            foreach ([
                'api_key',
                'hmac_secret',
                'sandbox_api_key',
                'sandbox_secret_key',
                'sandbox_public_key',
                'sandbox_hmac_secret',
                'integration_id_card',
                'integration_id_wallet',
                'sandbox_integration_id_card',
                'sandbox_integration_id_wallet',
            ] as $field) {
                if ($request->filled($field)) {
                    $changedFields[] = $field;
                }
            }
            if ($oldMode !== $validated['mode']) {
                $changedFields[] = 'mode';
            }
            if ($oldIsActive !== $request->boolean('is_active')) {
                $changedFields[] = 'is_active';
            }
            $changedFields = array_values(array_unique($changedFields));

            $actor = $request->user('web');
            app(ActivityLogService::class)->log(
                clinicId: (int) $clinic->id,
                action: 'clinic_payment_gateway.updated',
                description: __('admin.messages.paymob_doctor_audit', ['staff_id' => $staffId, 'clinic' => $clinic->name]),
                subject: $gateway,
                causerType: $actor ? get_class($actor) : null,
                causerId: $actor?->getAuthIdentifier(),
                result: 'success',
                metadata: [
                    'doctor_id' => $staffId,
                    'mode' => $validated['mode'],
                    'is_active' => $request->boolean('is_active'),
                    'changed_fields' => $changedFields,
                    'ip_address' => $request->ip(),
                ],
                oldValues: ['mode' => $oldMode, 'is_active' => $oldIsActive],
                newValues: ['mode' => $validated['mode'], 'is_active' => $request->boolean('is_active')]
            );

            app(AdminSecurityAlertService::class)->notifyClinicPaymentGatewayUpdated(
                actor: $actor,
                clinic: $clinic,
                doctorId: $staffId,
                mode: (string) $validated['mode'],
                isActive: $request->boolean('is_active'),
                changedFields: $changedFields,
                ipAddress: $request->ip()
            );

            Log::info('Doctor-scoped Paymob Sandbox configuration updated by operator.', [
                'operator_id' => $request->user()?->getAuthIdentifier(),
                'clinic_id' => (int) $clinic->id,
                'doctor_id' => $staffId,
                'gateway' => 'paymob',
                'mode' => $validated['mode'],
                'is_active' => $request->boolean('is_active'),
            ]);

            toastr()->success(__('admin.messages.paymob_doctor_saved'));

            return redirect()->back();
        });
    }

    /** Test the selected doctor's explicitly configured Paymob account. */
    public function testConnection(Request $request, Clinic $clinic): JsonResponse
    {
        return app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, function () use ($request, $clinic): JsonResponse {
            $validated = $request->validate([
                'gateway_name' => ['nullable', 'string', 'in:paymob'],
                'clinic_staff_id' => ['required', 'integer', $this->clinicStaffExistsRule()],
            ]);

            $doctor = ClinicStaff::withoutGlobalScopes()
                ->whereKey((int) $validated['clinic_staff_id'])
                ->where('clinic_id', $clinic->id)
                ->where('staff_type', 'doctor')
                ->first();

            if (! $doctor) {
                return response()->json(['success' => false, 'message' => __('admin.messages.doctor_not_in_clinic')], 422);
            }

            $gatewayConfig = ClinicPaymentGateway::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('clinic_staff_id', $doctor->id)
                ->where('gateway_name', 'paymob')
                ->first();
            if (! $gatewayConfig) {
            return response()->json(['success' => false, 'message' => __('admin.messages.paymob_doctor_not_saved')], 404);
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
            $anotherDoctorOwnsMerchant = $this->merchantFingerprintOwnedElsewhere(
                $merchantRef,
                (int) $gatewayConfig->getKey(),
                $clinic->getDatabaseName()
            );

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
                    'message' => __('admin.messages.paymob_account_already_linked'),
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
                    'message' => __('admin.messages.paymob_account_already_linked'),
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
        });
    }

    /**
     * A Paymob merchant profile may be linked to exactly one doctor platform-wide. In multi-DB
     * mode each clinic database has its own clinic_payment_gateways table (the unique index only
     * covers one database), so every tenant database must be checked. Fails closed: if any
     * database cannot be checked the exception propagates instead of allowing a duplicate.
     */
    private function merchantFingerprintOwnedElsewhere(string $merchantRef, int $gatewayId, string $currentDatabase): bool
    {
        $tenantManager = app(TenantManager::class);
        $multiDatabase = $tenantManager->isMultiDatabaseEnabled();

        $results = $tenantManager->forEachDatabase(
            static function (string $database) use ($merchantRef, $gatewayId, $currentDatabase, $multiDatabase): bool {
                return ClinicPaymentGateway::withoutGlobalScopes()
                    ->where('gateway_name', 'paymob')
                    ->where('verified_merchant_fingerprint', $merchantRef)
                    ->when(! $multiDatabase || $database === $currentDatabase, fn ($query) => $query->where('id', '<>', $gatewayId))
                    ->exists();
            },
            null,
            false
        );

        return in_array(true, $results, true);
    }

    private function clinicStaffExistsRule(): \Illuminate\Validation\Rules\Exists
    {
        $connection = (new ClinicStaff())->getConnectionName();
        $table = $connection ? "{$connection}.clinic_staff" : 'clinic_staff';

        return Rule::exists($table, 'id');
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
        if (! in_array($mode, ['sandbox_test', 'production_live'], true)) {
            abort(422, __('admin.messages.paymob_invalid_mode'));
        }

        if ($mode === 'production_live' && ! app()->isProduction()) {
            abort(422, __('admin.messages.paymob_prod_outside_prod'));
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
            unset($settings['production_integration_id_cash']);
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
            if ($request->filled('production_integration_id_cash')) {
                $settings['production_integration_id_cash'] = $request->input('production_integration_id_cash');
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
            abort(503, __('admin.messages.paymob_fingerprint_failed'));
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
            abort(422, __('admin.messages.paymob_incomplete_for_mode'));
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
            abort(422, __('admin.messages.paymob_test_within_30m_required'));
        }

        $gateway->is_active = $isActive;
        $gateway->save();
    }
}
