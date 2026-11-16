<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Auth\Services\UnifiedAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Auth\Http\Requests\LegacyRequestOtpRequest;
use Modules\Auth\Http\Requests\LegacyVerifyOtpRequest;
use Modules\Auth\Http\Resources\LegacyPatientAuthResource;

class PatientAuthController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected UnifiedAuthService $authService
    ) {}

    /**
     * Request an OTP code sent via WhatsApp or SMS.
     *
     * POST /api/patient/otp/request
     */
    public function requestOtp(LegacyRequestOtpRequest $request): JsonResponse
    {
        $clinicId = (int) $request->validated('clinic_id');
        $result = $this->authService->legacyRequestOtp(
            $request->validated('phone'),
            $request->validated('channel') ?? 'whatsapp',
            $clinicId
        );

        $payload = [
            'message' => $result['message'],
        ];

        if (isset($result['otp_debug_code'])) {
            $payload['otp_debug_code'] = $result['otp_debug_code'];
        }

        return $this->moduleApiResponse($payload, $result['status_code']);
    }

    /**
     * Verify OTP code, register new patients automatically, or login existing patients.
     *
     * POST /api/patient/otp/verify
     */
    public function verifyOtp(LegacyVerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authService->legacyVerifyOtp(
            $request->validated('phone'),
            $request->validated('otp_code'),
            (int) $request->validated('clinic_id')
        );

        if (! $result['success']) {
            return $this->moduleApiResponse([
                'message' => $result['message'],
            ], $result['status_code']);
        }

        return $this->moduleApiResponse([
            'message' => $result['message'],
            'is_new_register' => $result['is_new_register'],
            'token' => $result['token'],
            'patient' => new LegacyPatientAuthResource($result['patient']),
        ], 200);
    }

    /**
     * Handle patient logout.
     *
     * POST /api/patient/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $result = $this->authService->logout($request->user());

        return $this->moduleApiResponse([
            'message' => $result['message'],
        ], 200);
    }
}
