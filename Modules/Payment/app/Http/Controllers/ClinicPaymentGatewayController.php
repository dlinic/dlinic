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
