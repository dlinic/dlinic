<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\PaymentManager;

class ClinicPaymentGatewayController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Update or create Gateway settings (Paymob or Moyasar) for a clinic or specific doctor.
     */
    public function update(Request $request, Clinic $clinic): RedirectResponse
    {
        // 1. Ensure clinic has online-payments feature enabled
        if (!$clinic->hasFeature('online-payments')) {
            toastr()->error('لا يمكن تفعيل بوابة الدفع لأن ميزة الدفع الإلكتروني (online-payments) غير مفعلة في باقة هذه العيادة. يرجى تفعيلها أولاً.');
            return redirect()->back();
        }

        $gatewayName = strtolower($request->input('gateway_name', 'paymob'));
        $staffId = $request->input('clinic_staff_id') ? (int) $request->input('clinic_staff_id') : null;

        $validated = $request->validate([
            'gateway_name'          => ['nullable', 'string', 'in:paymob,moyasar'],
            'clinic_staff_id'       => ['nullable', 'exists:clinic_staff,id'],
            'is_active'             => ['nullable', 'boolean'],
            'api_key'               => ['nullable', 'string'],
            'integration_id_card'   => ['nullable', 'string'],
            'integration_id_wallet' => ['nullable', 'string'],
            'iframe_id'             => ['nullable', 'string'],
            'hmac_secret'           => ['nullable', 'string'],
            'currency'              => ['nullable', 'string', 'max:10'],
            'publishable_key'       => ['nullable', 'string'],
            'enabled_methods'       => ['nullable', 'array'],
        ]);

        $extraSettings = [];
        if ($gatewayName === 'moyasar') {
            $extraSettings['publishable_key'] = $request->input('publishable_key');
            $extraSettings['enabled_methods'] = $request->input('enabled_methods', ['mada', 'creditcard', 'applepay', 'stcpay']);
        }

        $data = [
            'clinic_id'             => $clinic->id,
            'clinic_staff_id'       => $staffId,
            'gateway_name'          => $gatewayName,
            'is_active'             => $request->boolean('is_active'),
            'api_key'               => $request->input('api_key'),
            'integration_id_card'   => $request->input('integration_id_card'),
            'integration_id_wallet' => $request->input('integration_id_wallet'),
            'iframe_id'             => $request->input('iframe_id'),
            'hmac_secret'           => $request->input('hmac_secret'),
            'currency'              => $request->input('currency') ?: ($gatewayName === 'moyasar' ? 'SAR' : 'EGP'),
            'extra_settings'        => $extraSettings,
        ];

        ClinicPaymentGateway::updateOrCreate(
            [
                'clinic_id'       => $clinic->id,
                'clinic_staff_id' => $staffId,
                'gateway_name'    => $gatewayName,
            ],
            $data
        );

        $gatewayTitle = $gatewayName === 'moyasar' ? 'Moyasar (ميسر)' : 'Paymob';
        toastr()->success("تم حفظ وتحديث إعدادات بوابة {$gatewayTitle} بنجاح.");
        return redirect()->back();
    }

    /**
     * Test connection to Paymob or Moyasar using entered or saved credentials.
     * Used via AJAX from Super Admin Dashboard or Doctor Portal.
     */
    public function testConnection(Request $request, Clinic $clinic): JsonResponse
    {
        $gatewayName = strtolower($request->input('gateway_name', 'paymob'));
        $staffId = $request->input('clinic_staff_id') ? (int) $request->input('clinic_staff_id') : null;
        $apiKey = $request->input('api_key');

        if (empty($apiKey)) {
            $query = ClinicPaymentGateway::where('clinic_id', $clinic->id)
                ->where('gateway_name', $gatewayName);

            if ($staffId) {
                $query->where('clinic_staff_id', $staffId);
            } else {
                $query->whereNull('clinic_staff_id');
            }

            $savedGateway = $query->first();
            $apiKey = $savedGateway?->api_key;
        }

        if (empty($apiKey)) {
            $keyName = $gatewayName === 'moyasar' ? 'Moyasar Secret Key' : 'Paymob API Key';
            return response()->json([
                'success' => false,
                'message' => "يرجى إدخال {$keyName} أولاً لإجراء الفحص.",
            ], 422);
        }

        $driver = $this->paymentManager->gateway($gatewayName);
        $driver->setCredentials(['api_key' => $apiKey]);

        $result = $driver->testConnection();

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * API: Get gateway configurations for the authenticated doctor.
     * GET /api/v1/doctor/payment-gateways
     */
    public function getDoctorGateways(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof ClinicStaff || strtolower((string) $user->staff_type) !== 'doctor') {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 401);
        }

        $gateways = ClinicPaymentGateway::where('clinic_id', $user->clinic_id)
            ->where('clinic_staff_id', $user->id)
            ->get();

        return response()->json([
            'success'  => true,
            'gateways' => $gateways->map(function ($gw) {
                return [
                    'id'              => $gw->id,
                    'gateway_name'    => $gw->gateway_name,
                    'is_active'       => $gw->is_active,
                    'is_configured'   => $gw->isConfigured(),
                    'currency'        => $gw->currency,
                    'publishable_key' => $gw->publishable_key,
                    'enabled_methods' => $gw->enabled_methods,
                    'webhook_url'     => $gw->webhook_url,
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
        if (!$user instanceof ClinicStaff || strtolower((string) $user->staff_type) !== 'doctor') {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 401);
        }

        $gatewayName = strtolower($request->input('gateway_name', 'moyasar'));

        $request->validate([
            'gateway_name'    => 'required|in:moyasar,paymob',
            'is_active'       => 'nullable|boolean',
            'api_key'         => 'nullable|string',
            'publishable_key' => 'nullable|string',
            'currency'        => 'nullable|string|max:10',
            'enabled_methods' => 'nullable|array',
        ]);

        $extraSettings = [];
        if ($gatewayName === 'moyasar') {
            $extraSettings['publishable_key'] = $request->input('publishable_key');
            $extraSettings['enabled_methods'] = $request->input('enabled_methods', ['mada', 'creditcard', 'applepay', 'stcpay']);
        }

        $gateway = ClinicPaymentGateway::updateOrCreate(
            [
                'clinic_id'       => $user->clinic_id,
                'clinic_staff_id' => $user->id,
                'gateway_name'    => $gatewayName,
            ],
            [
                'is_active'             => $request->boolean('is_active', true),
                'api_key'               => $request->input('api_key'),
                'integration_id_card'   => $request->input('integration_id_card'),
                'integration_id_wallet' => $request->input('integration_id_wallet'),
                'iframe_id'             => $request->input('iframe_id'),
                'hmac_secret'           => $request->input('hmac_secret'),
                'currency'              => $request->input('currency') ?: ($gatewayName === 'moyasar' ? 'SAR' : 'EGP'),
                'extra_settings'        => $extraSettings,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "تم تحديث إعدادات بوابة {$gatewayName} الخاصة بالطبيب بنجاح.",
            'gateway' => [
                'gateway_name'    => $gateway->gateway_name,
                'is_active'       => $gateway->is_active,
                'enabled_methods' => $gateway->enabled_methods,
                'webhook_url'     => $gateway->webhook_url,
            ],
        ]);
    }

    /**
     * API: Toggle a specific payment method on/off for a doctor (e.g. applepay, stcpay, mada).
     * POST /api/v1/doctor/payment-gateways/toggle-method
     */
    public function toggleDoctorMethod(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user instanceof ClinicStaff || strtolower((string) $user->staff_type) !== 'doctor') {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 401);
        }

        $method = $request->input('method'); // e.g. 'applepay', 'mada', 'stcpay'
        $enabled = $request->boolean('enabled');
        $gatewayName = strtolower($request->input('gateway_name', 'moyasar'));

        $gateway = ClinicPaymentGateway::where('clinic_id', $user->clinic_id)
            ->where('clinic_staff_id', $user->id)
            ->where('gateway_name', $gatewayName)
            ->first();

        if (!$gateway) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم إعداد بوابة الدفع بعد لهذا الطبيب.',
            ], 404);
        }

        $extra = $gateway->extra_settings ?? [];
        $methods = $extra['enabled_methods'] ?? ['mada', 'creditcard', 'applepay', 'stcpay'];

        if ($enabled && !in_array($method, $methods, true)) {
            $methods[] = $method;
        } elseif (!$enabled && in_array($method, $methods, true)) {
            $methods = array_values(array_diff($methods, [$method]));
        }

        $extra['enabled_methods'] = $methods;
        $gateway->extra_settings = $extra;
        $gateway->save();

        return response()->json([
            'success'         => true,
            'message'         => 'تم تحديث حالة وسيلة الدفع بنجاح.',
            'enabled_methods' => $methods,
        ]);
    }
}
