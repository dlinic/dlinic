<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Payment\Models\PlatformPaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

        return view('admin.platform_payment.index', compact('gateway', 'webhookUrl'));
    }

    /**
     * Update platform payment gateway credentials.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_active'             => ['nullable', 'boolean'],
            'mode'                  => ['required', 'string', 'in:test,live'],
            'api_key'               => ['nullable', 'string'],
            'integration_id_card'   => ['nullable', 'string'],
            'integration_id_wallet' => ['nullable', 'string'],
            'iframe_id'             => ['nullable', 'string'],
            'hmac_secret'           => ['nullable', 'string'],
            'currency'              => ['nullable', 'string', 'max:10'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['currency']  = $request->input('currency') ?: 'EGP';

        PlatformPaymentGateway::updateOrCreate(
            ['gateway_name' => 'paymob'],
            $validated
        );

        toastr()->success('تم حفظ وتحديث إعدادات بوابة Paymob الخاصة باشتراكات المنصة بنجاح.');

        return redirect()->back();
    }

    /**
     * Test connection to Paymob using entered or saved credentials.
     */
    public function testConnection(Request $request): JsonResponse
    {
        $apiKey = $request->input('api_key');
        if (empty($apiKey)) {
            $gateway = PlatformPaymentGateway::where('gateway_name', 'paymob')->first();
            $apiKey = $gateway?->api_key;
        }

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى إدخال مفتاح API Key أولاً لإجراء الفحص.',
            ], 422);
        }

        try {
            $response = Http::timeout(10)->post('https://accept.paymob.com/api/auth/tokens', [
                'api_key' => $apiKey,
            ]);

            if ($response->successful() && !empty($response->json('token'))) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم الاتصال بسيرفر Paymob بنجاح والمفتاح صحيح 100%! تم استلام توكن المصادقة.',
                ]);
            }

            $detail = $response->json('detail') ?? $response->body();
            return response()->json([
                'success' => false,
                'message' => 'فشل التحقق من مفتاح API مع Paymob: ' . $detail,
            ], 400);
        } catch (\Throwable $e) {
            Log::error('Paymob Platform Test Connection Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'تعذر الاتصال بسيرفر Paymob: ' . $e->getMessage(),
            ], 500);
        }
    }
}
