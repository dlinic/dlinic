<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicPaymentGateway;

class ClinicPaymentGatewayController extends Controller
{
    /**
     * Update or create Paymob Gateway settings for a clinic.
     * Used from Super Admin Dashboard.
     */
    public function update(Request $request, Clinic $clinic): RedirectResponse
    {
        // 1. Ensure clinic has online-payments feature enabled
        if (!$clinic->hasFeature('online-payments')) {
            toastr()->error('لا يمكن تفعيل بوابة الدفع لأن ميزة الدفع الإلكتروني (online-payments) غير مفعلة في باقة هذه العيادة. يرجى تفعيلها أولاً.');
            return redirect()->back();
        }

        $validated = $request->validate([
            'is_active'             => ['nullable', 'boolean'],
            'api_key'               => ['nullable', 'string'],
            'integration_id_card'   => ['nullable', 'string'],
            'integration_id_wallet' => ['nullable', 'string'],
            'iframe_id'             => ['nullable', 'string'],
            'hmac_secret'           => ['nullable', 'string'],
            'currency'              => ['nullable', 'string', 'max:10'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['currency']  = $request->input('currency') ?: 'EGP';
        $validated['clinic_id'] = $clinic->id;
        $validated['gateway_name'] = 'paymob';

        ClinicPaymentGateway::updateOrCreate(
            [
                'clinic_id'    => $clinic->id,
                'gateway_name' => 'paymob',
            ],
            $validated
        );

        toastr()->success('تم حفظ وتحديث إعدادات بوابة Paymob للعيادة بنجاح.');
        return redirect()->back();
    }

    /**
     * Test connection to Paymob using entered or saved credentials.
     * Used via AJAX from Super Admin Dashboard.
     */
    public function testConnection(Request $request, Clinic $clinic): JsonResponse
    {
        $apiKey = $request->input('api_key');

        if (empty($apiKey)) {
            $gateway = $clinic->paymentGateway;
            $apiKey = $gateway?->api_key;
        }

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى إدخال Paymob API Key أولاً لإجراء الفحص.',
            ], 422);
        }

        /** @var PaymobGateway $paymob */
        $paymob = app(PaymobGateway::class);
        $paymob->setCredentials(['api_key' => $apiKey]);

        $result = $paymob->testConnection();

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
