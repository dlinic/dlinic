<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Auth\Http\Requests\ChangePasswordRequest;
use Modules\Auth\Http\Requests\CheckPhoneRequest;
use Modules\Auth\Http\Requests\CompletePatientProfileRequest;
use Modules\Auth\Http\Requests\ForgotPasswordRequest;
use Modules\Auth\Http\Requests\JoinWorkspaceClinicRequest;
use Modules\Auth\Http\Requests\PatientLoginRequest;
use Modules\Auth\Http\Requests\PatientRegisterStep1Request;
use Modules\Auth\Http\Requests\PatientRegisterStep2Request;
use Modules\Auth\Http\Requests\RegisterDeviceTokenRequest;
use Modules\Auth\Http\Requests\RemoveDeviceTokenRequest;
use Modules\Auth\Http\Requests\ResendOtpRequest;
use Modules\Auth\Http\Requests\ResetPasswordRequest;
use Modules\Auth\Http\Requests\VerifyResetOtpRequest;
use Modules\Auth\Http\Requests\UpdateUserPreferencesRequest;
use Modules\Auth\Http\Requests\StaffLoginRequest;
use Modules\Auth\Http\Resources\AuthLoginResource;
use Modules\Auth\Http\Resources\CheckPhoneResource;
use Modules\Auth\Http\Resources\PatientResource;
use Modules\Auth\Services\UnifiedAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class UnifiedAuthController
 *
 * Implements Thin Controller pattern: acts purely as an HTTP layer gateway,
 * delegating all authentication logic, token lifecycle, OTP management,
 * and data manipulation to UnifiedAuthService.
 */
class UnifiedAuthController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected UnifiedAuthService $authService
    ) {
        app()->setLocale(UnifiedAuthService::isEnglish() ? 'en' : 'ar');
    }

    /**
     * Step 1: Check Phone Number to determine User Type (Staff or Patient).
     *
     * POST /api/v1/auth/check-phone
     */
    public function checkPhone(CheckPhoneRequest $request): JsonResponse
    {
        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->checkPhone($request->validated('phone'), $clinicId);

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 400);
        }

        return (new CheckPhoneResource($result))->response()->setStatusCode(200);
    }

    /**
     * Resend OTP code for patient.
     *
     * POST /api/v1/auth/resend-otp
     */
    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->resendOtp(
            (string) $request->validated('phone'),
            (string) $request->input('purpose', 'registration'),
            $clinicId
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Step 2A: Staff Login with Password.
     *
     * POST /api/v1/auth/staff-login
     */
    public function staffLogin(StaffLoginRequest $request): JsonResponse
    {
        $clinicId = $request->filled('clinic_id')
            ? $this->authService->resolveCurrentClinicId($request)
            : null;
        $result = $this->authService->staffLogin(
            $request->validated('phone'),
            $request->validated('password'),
            $clinicId,
            $request->validated('device_token'),
            $request->validated('platform'),
            $request->boolean('remember_me'),
            $request->validated('locale'),
            $request->validated('theme_mode')
        );

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 400);
        }

        return (new AuthLoginResource($result))->response()->setStatusCode(200);
    }

    /**
     * Patient Register - Step 1: Submit details and send OTP.
     *
     * POST /api/v1/auth/patient-register-step1
     */
    public function patientRegisterStep1(PatientRegisterStep1Request $request): JsonResponse
    {
        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->patientRegisterStep1($request->validated(), $clinicId);

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Patient Register - Step 2: Verify OTP, create records, and auto-login.
     *
     * POST /api/v1/auth/patient-register-step2
     */
    public function patientRegisterStep2(PatientRegisterStep2Request $request): JsonResponse
    {
        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->patientRegisterStep2(
            (string) $request->validated('phone'),
            (string) $request->validated('otp_code'),
            $clinicId,
            $request->validated('device_token'),
            $request->validated('platform'),
            $request->boolean('remember_me'),
            $request->validated('locale'),
            $request->validated('theme_mode')
        );

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 400);
        }

        return (new AuthLoginResource($result))->response()->setStatusCode(200);
    }

    /**
     * Step 2B: Patient Verify OTP Code (Legacy alias).
     *
     * POST /api/v1/auth/patient-verify-otp
     */
    public function patientVerifyOtp(PatientRegisterStep2Request $request): JsonResponse
    {
        return $this->patientRegisterStep2($request);
    }

    /**
     * Patient Login with Password (OTP-free).
     *
     * POST /api/v1/auth/patient-login
     */
    public function patientLogin(PatientLoginRequest $request): JsonResponse
    {
        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->patientLogin(
            (string) $request->validated('phone'),
            (string) $request->validated('password'),
            $clinicId,
            $request->validated('device_token'),
            $request->validated('platform'),
            $request->boolean('remember_me'),
            $request->validated('locale'),
            $request->validated('theme_mode')
        );

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 400);
        }

        return (new AuthLoginResource($result))->response()->setStatusCode(200);
    }

    /**
     * Request Password Reset OTP (Forgot Password).
     *
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->forgotPassword(
            (string) $request->validated('phone'),
            $clinicId
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Verify Password Reset OTP code before setting new password.
     *
     * POST /api/v1/auth/verify-reset-otp
     */
    public function verifyResetOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $clinicId = $this->authService->resolveCurrentClinicId($request);
        $result = $this->authService->verifyResetOtp(
            (string) $validated['phone'],
            (string) $validated['otp_code'],
            $clinicId
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Reset Password using OTP.
     *
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $clinicId = $this->authService->resolveCurrentClinicId($request);
            $result = $this->authService->resetPassword(
                (string) $request->validated('phone'),
                $request->validated('otp_code') ? (string) $request->validated('otp_code') : null,
                (string) $request->validated('password'),
                $clinicId,
                $request->validated('reset_token') ? (string) $request->validated('reset_token') : null
            );

            return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
        } catch (\Throwable $e) {
            \Log::error('[UnifiedAuthController] resetPassword exception: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return $this->moduleApiResponse([
                'success' => false,
                'status_code' => 500,
                'message' => \Modules\Auth\Services\UnifiedAuthService::isEnglish()
                    ? 'An unexpected error occurred while updating your password. Please try again later.'
                    : 'حدث خطأ أثناء تحديث كلمة المرور، يرجى المحاولة مرة أخرى لاحقاً.',
            ], 500);
        }
    }

    /**
     * Join an additional Workspace clinic without registering a new profile.
     *
     * POST /api/v1/auth/workspace/join
     */
    public function joinWorkspaceClinic(JoinWorkspaceClinicRequest $request): JsonResponse
    {
        $result = $this->authService->joinWorkspaceClinic(
            $request->user(),
            $request->validated('token'),
            $request->validated('short_code')
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Complete Patient Profile (for new patients).
     *
     * POST /api/v1/auth/patient-complete-profile
     */
    public function completePatientProfile(CompletePatientProfileRequest $request): JsonResponse
    {
        $result = $this->authService->completePatientProfile(
            $request->user(),
            $request->validated()
        );

        if (! $result['success']) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 400);
        }

        return $this->moduleApiResponse([
            'success' => true,
            'message' => $result['message'],
            'user' => new PatientResource($result['user']),
        ], 200);
    }

    /**
     * Register FCM Device Token for notifications.
     *
     * POST /api/v1/auth/device-token
     */
    public function registerDeviceToken(RegisterDeviceTokenRequest $request): JsonResponse
    {
        $result = $this->authService->registerDeviceToken(
            $request->user(),
            (string) $request->validated('device_token'),
            $request->validated('platform')
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Remove FCM Device Token for notifications.
     *
     * DELETE /api/v1/auth/device-token
     */
    public function removeDeviceToken(RemoveDeviceTokenRequest $request): JsonResponse
    {
        $result = $this->authService->removeDeviceToken(
            $request->user(),
            (string) $request->validated('device_token')
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Logout authenticated staff or patient.
     *
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $deviceToken = $request->input('device_token');
        $result = $this->authService->logout($request->user(), $deviceToken ? (string) $deviceToken : null);

        return $this->moduleApiResponse($result, 200);
    }

    /**
     * Update locale and theme preferences for authenticated user.
     *
     * POST /api/v1/auth/user-preferences
     */
    public function updatePreferences(UpdateUserPreferencesRequest $request): JsonResponse
    {
        $user = $request->user();
        $result = $this->authService->updateUserPreferences(
            $user,
            $request->validated('locale'),
            $request->validated('theme_mode')
        );

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }

    /**
     * Change password for the authenticated user (including first-login forced password change).
     *
     * POST /api/v1/auth/change-password
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $result = $this->authService->changePassword(
            $request->user(),
            (string) $request->validated('current_password'),
            (string) $request->validated('password')
        );

        if (! ($result['success'] ?? false)) {
            return $this->moduleApiResponse($result, $result['status_code'] ?? 422);
        }

        if (($result['guard'] ?? null) === 'staff' && ! empty($result['token'])) {
            return (new AuthLoginResource($result))->response()->setStatusCode(200);
        }

        return $this->moduleApiResponse($result, $result['status_code'] ?? 200);
    }
}
