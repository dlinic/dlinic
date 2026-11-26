<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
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
}
