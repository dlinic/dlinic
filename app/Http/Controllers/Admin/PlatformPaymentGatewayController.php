<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformPaymentGateway;
use App\Services\ActivityLogService;
use App\Services\Admin\AdminSecurityAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PlatformPaymentGatewayController extends Controller
{
    /**
     * Display platform payment gateway settings page.
     */
    public function index(): View
    {
        $gateway = PlatformPaymentGateway::firstOrCreate(
            ['gateway_name' => 'paymob'],
            [
                'is_active'   => true,
                'mode'        => 'test',
                'currency'    => 'EGP',
            ]
        );

        $webhookUrl = url('/api/v1/billing/paymob/webhook');
        $hasApiKey = $gateway->hasApiKey();
        $hasHmacSecret = $gateway->hasHmacSecret();
        $maskedApiKey = $gateway->maskedApiKey();
        $maskedHmacSecret = $gateway->maskedHmacSecret();

        return view('admin.platform_payment.index', compact(
            'gateway',
            'webhookUrl',
            'hasApiKey',
            'hasHmacSecret',
            'maskedApiKey',
            'maskedHmacSecret'
        ));
    }

    /**
     * Update platform payment gateway credentials.
     */
    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'is_active'             => ['nullable', 'boolean'],
            'mode'                  => ['required', 'string', 'in:test,live'],
            'api_key'               => ['nullable', 'string'],
            'integration_id_card'   => ['nullable', 'string'],
            'integration_id_wallet' => ['nullable', 'string'],
            'iframe_id'             => ['nullable', 'string'],
            'hmac_secret'           => ['nullable', 'string'],
            'currency'              => ['nullable', 'string', 'max:10'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->except(['api_key', 'hmac_secret']));
        }

        $validated = $validator->validated();
        $gateway = PlatformPaymentGateway::firstOrNew(['gateway_name' => 'paymob']);

        $oldSnapshot = [
            'exists' => $gateway->exists,
            'is_active' => (bool) $gateway->is_active,
            'mode' => $gateway->mode,
            'currency' => $gateway->currency,
            'integration_id_card' => $gateway->integration_id_card,
            'integration_id_wallet' => $gateway->integration_id_wallet,
            'iframe_id' => $gateway->iframe_id,
            'has_api_key' => $gateway->hasApiKey(),
            'has_hmac_secret' => $gateway->hasHmacSecret(),
        ];

        $isActive = $request->boolean('is_active');
        $apiKeyInput = trim((string) ($validated['api_key'] ?? ''));
        $hmacInput = trim((string) ($validated['hmac_secret'] ?? ''));

        $changedFields = [];
        // Preserve stored encrypted secrets when fields are left blank.
        if ($apiKeyInput !== '') {
            $gateway->api_key = $apiKeyInput;
            $changedFields[] = 'api_key';
        }

        if ($hmacInput !== '') {
            $gateway->hmac_secret = $hmacInput;
            $changedFields[] = 'hmac_secret';
        }

        $gateway->gateway_name = 'paymob';
        $gateway->is_active = $isActive;
        $gateway->mode = $validated['mode'];
        $gateway->currency = trim((string) ($validated['currency'] ?? '')) ?: ($gateway->currency ?: 'EGP');

        foreach (['integration_id_card', 'integration_id_wallet', 'iframe_id'] as $field) {
            if (array_key_exists($field, $validated)) {
                if ((string) $gateway->{$field} !== (string) $validated[$field]) {
                    $changedFields[] = $field;
                }
                $gateway->{$field} = $validated[$field];
            }
        }

        if ($oldSnapshot['is_active'] !== $isActive) {
            $changedFields[] = 'is_active';
        }
        if ($oldSnapshot['mode'] !== $gateway->mode) {
            $changedFields[] = 'mode';
        }
        if ($oldSnapshot['currency'] !== $gateway->currency) {
            $changedFields[] = 'currency';
        }
        $changedFields = array_values(array_unique($changedFields));

        $missingErrors = [];
        if ($isActive && empty($gateway->api_key)) {
            $missingErrors['api_key'] = __('payment_gateways.api_key_required');
        }
        if ($isActive && empty($gateway->hmac_secret)) {
            $missingErrors['hmac_secret'] = __('payment_gateways.hmac_secret_required');
        }

        if ($missingErrors !== []) {
            return redirect()->back()
                ->withErrors($missingErrors)
                ->withInput($request->except(['api_key', 'hmac_secret']));
        }

        $gateway->save();

        $actor = $request->user('web');
        $newSnapshot = [
            'is_active' => (bool) $gateway->is_active,
            'mode' => $gateway->mode,
            'currency' => $gateway->currency,
            'integration_id_card' => $gateway->integration_id_card,
            'integration_id_wallet' => $gateway->integration_id_wallet,
            'iframe_id' => $gateway->iframe_id,
            'has_api_key' => $gateway->hasApiKey(),
            'has_hmac_secret' => $gateway->hasHmacSecret(),
        ];

        app(ActivityLogService::class)->log(
            clinicId: null,
            action: 'platform_payment.updated',
            description: __('admin.messages.platform_paymob_audit'),
            subject: $gateway,
            causerType: $actor ? get_class($actor) : null,
            causerId: $actor?->getKey(),
            result: 'success',
            metadata: [
                'gateway_name' => $gateway->gateway_name,
                'changed_fields' => $changedFields,
                'api_key_changed' => $apiKeyInput !== '',
                'hmac_secret_changed' => $hmacInput !== '',
                'ip_address' => $request->ip(),
            ],
            oldValues: $oldSnapshot,
            newValues: $newSnapshot
        );

        app(AdminSecurityAlertService::class)->notifyPlatformPaymentGatewayUpdated(
            actor: $actor,
            gatewayName: (string) $gateway->gateway_name,
            mode: (string) $gateway->mode,
            isActive: (bool) $gateway->is_active,
            changedFields: $changedFields,
            ipAddress: $request->ip()
        );

        toastr()->success(__('admin.messages.platform_paymob_saved'));

        return redirect()->back();
    }

    /**
     * Test connection to Paymob using entered or saved credentials.
     */
    public function testConnection(Request $request): JsonResponse
    {
        $apiKey = trim((string) $request->input('api_key', ''));
        if ($apiKey === '') {
            $gateway = PlatformPaymentGateway::where('gateway_name', 'paymob')->first();
            $apiKey = (string) ($gateway?->api_key ?? '');
        }

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => __('admin.messages.platform_paymob_key_required'),
            ], 422);
        }

        try {
            $response = Http::timeout(10)->post('https://accept.paymob.com/api/auth/tokens', [
                'api_key' => $apiKey,
            ]);

            if ($response->successful() && !empty($response->json('token'))) {
                return response()->json([
                    'success' => true,
                    'message' => __('admin.messages.platform_paymob_test_success'),
                ]);
            }

            $detail = $response->json('detail') ?? $response->body();
            return response()->json([
                'success' => false,
                'message' => __('admin.messages.platform_paymob_test_failed', ['detail' => $detail]),
            ], 400);
        } catch (\Throwable $e) {
            Log::error('Paymob Platform Test Connection Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('admin.messages.platform_paymob_test_error', ['error' => $e->getMessage()]),
            ], 500);
        }
    }
}
