<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\CheckPhoneRequest;
use App\Http\Requests\Api\Auth\CompletePatientProfileRequest;
use App\Http\Requests\Api\Auth\PatientVerifyOtpRequest;
use App\Http\Requests\Api\Auth\RegisterDeviceTokenRequest;
use App\Http\Requests\Api\Auth\ResendOtpRequest;
use App\Http\Requests\Api\Auth\StaffLoginRequest;
use App\Http\Resources\Api\Auth\AuthLoginResource;
use App\Http\Resources\Api\Auth\CheckPhoneResource;
use App\Http\Resources\Api\Auth\ClinicStaffResource;
use App\Http\Resources\Api\Auth\PatientResource;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\PatientOtp;
use App\Services\OtpSenderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UnifiedAuthController extends Controller
{
    protected ?OtpSenderService $otpSenderService;

    public function __construct(?OtpSenderService $otpSenderService = null)
    {
        $this->otpSenderService = $otpSenderService;
    }

    /**
     * Resolve current clinic ID based on Request context (dynamic workspace or static white-label config).
     */
    protected function resolveCurrentClinicId(?Request $request = null): int
    {
        $request = $request ?? request();

        // 1. Check if clinic_id is provided in the Request (body, query, route param, or headers)
        $clinicId = $request->input('clinic_id')
            ?? $request->route('clinic_id')
            ?? $request->header('X-Clinic-ID');

        if ($clinicId) {
            $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();
            if ($clinic) {
                return (int) $clinic->id;
            }
        }

        // 2. Fallback to White-label config: Get the first active white_label clinic
        $whiteLabelClinic = Clinic::where('status', 'active')
            ->where('app_type', 'white_label')
            ->first();

        if ($whiteLabelClinic) {
            return (int) $whiteLabelClinic->id;
        }

        // 3. Absolute fallback to the first active clinic
        $fallbackClinic = Clinic::where('status', 'active')->first();
        return $fallbackClinic ? (int) $fallbackClinic->id : 1;
    }

    /**
     * Step 1: Check Phone Number to determine User Type (Staff or Patient).
     * 
     * POST /api/v1/auth/check-phone
     */
    public function checkPhone(CheckPhoneRequest $request): JsonResponse
    {
        $phone = trim($request->validated('phone'));
        $clinicId = $this->resolveCurrentClinicId($request);

        // Find staff user by phone scoped to the resolved clinic_id
        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        // 1. Staff flow
        if ($staff) {
            if (!$staff->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.'
                ], 403);
            }

            return (new CheckPhoneResource([
                'user_type' => 'staff',
                'requires_password' => true,
                'phone' => $phone,
                'clinic_id' => $staff->clinic_id,
                'message' => 'رقم الجوال تابع لطاقم العيادة. يرجى إدخال كلمة المرور.'
            ]))->response()->setStatusCode(200);
        }

        // 2. Patient flow — Automatic OTP generation & sending
        return $this->generateAndSendOtp($phone);
    }

    /**
     * Helper: Generate & send OTP with rate limiting & security rules.
     */
    protected function generateAndSendOtp(string $phone): JsonResponse
    {
        // Security Rule 1: Hourly max limit check (max 5 OTP attempts per hour)
        $pastHourCount = PatientOtp::where('phone', $phone)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($pastHourCount >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'تجاوزت الحد الأقصى لمحاولات إرسال كود التحقق (5 محاولات في الساعة). يرجى المحاولة لاحقاً.'
            ], 429);
        }

        // Security Rule 2: 60 seconds resend lock check
        $recentOtp = PatientOtp::where('phone', $phone)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->first();

        if ($recentOtp) {
            $secondsRemaining = 60 - now()->diffInSeconds($recentOtp->created_at);
            return response()->json([
                'success' => false,
                'message' => 'يرجى الانتظار 60 ثانية قبل طلب كود جديد.',
                'resend_available_in_seconds' => max(1, $secondsRemaining)
            ], 429);
        }

        // Generate 6-digit code with 5 minutes validity
        $otpCode = (string) rand(100000, 999999);
        $expiresAt = now()->addMinutes(5);

        PatientOtp::create([
            'phone' => $phone,
            'code' => $otpCode,
            'expires_at' => $expiresAt,
            'is_used' => false,
        ]);

        // Send OTP via OtpSenderService if available
        if ($this->otpSenderService) {
            $this->otpSenderService->send($phone, $otpCode, 'sms');
        }

        return (new CheckPhoneResource([
            'user_type' => 'patient',
            'requires_otp' => true,
            'expires_in_seconds' => 300,
            'resend_available_in_seconds' => 60,
            'phone' => $phone,
            'otp_debug_code' => config('app.debug') ? $otpCode : null,
            'message' => 'تم إرسال كود التحقق بنجاح (صالح لمدة 5 دقائق).'
        ]))->response()->setStatusCode(200);
    }

    /**
     * Resend OTP code for patient.
     * 
     * POST /api/v1/auth/resend-otp
     */
    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        return $this->generateAndSendOtp(trim($request->validated('phone')));
    }

    /**
     * Step 2A: Staff Login with Password.
     * 
     * POST /api/v1/auth/staff-login
     */
    public function staffLogin(StaffLoginRequest $request): JsonResponse
    {
        $phone = trim($request->validated('phone'));
        $clinicId = $this->resolveCurrentClinicId($request);

        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$staff || !Hash::check($request->password, $staff->password)) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة.'
            ], 401);
        }

        if (!$staff->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.'
            ], 403);
        }

        // Update last login timestamp
        $staff->update([
            'last_login_at' => now()
        ]);

        // Retrieve permissions from associated role
        $permissions = [];
        if ($staff->role) {
            $rolePermissions = $staff->role->permissions()
                ->where('is_active', true)
                ->get(['key', 'feature_id']);

            // Get active feature IDs for the clinic
            $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $staff->clinic_id)
                ->where('is_enabled', true)
                ->pluck('feature_id')
                ->toArray();

            $permissions = [];
            foreach ($rolePermissions as $perm) {
                if ($perm->feature_id !== null) {
                    if (in_array($perm->feature_id, $enabledFeatureIds)) {
                        $permissions[] = $perm->key;
                    }
                } else {
                    $permissions[] = $perm->key;
                }
            }
        }

        // Issue Sanctum token with ability guard:staff (valid for 1 year)
        $tokenName = "staff_token_" . $staff->id;
        $abilities = array_merge(['guard:staff'], $permissions);

        $clinic = Clinic::find($staff->clinic_id);
        if ($clinic && $clinic->app_type === 'workspace') {
            $abilities[] = "clinic:{$clinic->id}";
        }

        $token = $staff->createToken($tokenName, $abilities, now()->addYear())->plainTextToken;

        // Register FCM Device Token if provided
        if ($request->filled('device_token')) {
            $this->storeDeviceToken($staff, $request->device_token, $request->platform);
        }

        return (new AuthLoginResource([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'guard' => 'staff',
            'token' => $token,
            'user' => $staff,
        ]))->response()->setStatusCode(200);
    }

    /**
     * Step 2B: Patient Verify OTP Code & Register/Login.
     * 
     * POST /api/v1/auth/patient-verify-otp
     */
    public function patientVerifyOtp(PatientVerifyOtpRequest $request): JsonResponse
    {
        $phone = trim($request->validated('phone'));
        $otpCode = trim($request->validated('otp_code'));

        // Verify latest unexpired and unused OTP
        $otpRecord = PatientOtp::where('phone', $phone)
            ->where('code', $otpCode)
            ->where('expires_at', '>', now())
            ->where('is_used', false)
            ->latest()
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'success' => false,
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية.'
            ], 400);
        }

        // Invalidate OTP code immediately upon first successful use
        $otpRecord->update([
            'is_used' => true,
        ]);

        // Resolve Clinic ID server-side
        $clinicId = $this->resolveCurrentClinicId($request);

        // First or create Patient account
        $patient = Patient::where('clinic_id', $clinicId)
            ->where('phone', $phone)
            ->first();

        $isNewPatient = false;

        if (!$patient) {
            $patient = Patient::create([
                'clinic_id' => $clinicId,
                'phone' => $phone,
                'name' => 'مريض جديد',
            ]);
            $isNewPatient = true;
        } else if ($patient->name === 'مريض جديد' || empty($patient->name)) {
            $isNewPatient = true;
        }

        // Issue Sanctum token with ability guard:patient (valid for 1 year)
        $tokenName = "patient_token_" . $patient->id;
        $abilities = ['guard:patient'];

        $clinic = Clinic::find($clinicId);
        if ($clinic && $clinic->app_type === 'workspace') {
            $abilities[] = "clinic:{$clinic->id}";
        }

        $token = $patient->createToken($tokenName, $abilities, now()->addYear())->plainTextToken;

        // Register FCM Device Token if provided
        if ($request->filled('device_token')) {
            $this->storeDeviceToken($patient, $request->device_token, $request->platform);
        }

        return (new AuthLoginResource([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'guard' => 'patient',
            'is_new_patient' => $isNewPatient,
            'token' => $token,
            'user' => $patient,
        ]))->response()->setStatusCode(200);
    }

    /**
     * Step 3: Complete Patient Profile (for new patients).
     * 
     * POST /api/v1/auth/patient-complete-profile
     */
    public function completePatientProfile(CompletePatientProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!$user instanceof Patient) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا للمرضى.'
            ], 403);
        }

        $user->update([
            'name' => trim($request->validated('name')),
            'email' => $request->filled('email') ? trim($request->validated('email')) : $user->email,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم استكمال البيانات بنجاح.',
            'user' => new PatientResource($user),
        ], 200);
    }

    /**
     * Register FCM Device Token for notifications.
     * 
     * POST /api/v1/auth/device-token
     */
    public function registerDeviceToken(RegisterDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'غير مسجل الدخول.'
            ], 401);
        }

        $this->storeDeviceToken($user, $request->validated('device_token'), $request->validated('platform'));

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.'
        ], 200);
    }

    /**
     * Store polymorphic device token.
     */
    protected function storeDeviceToken($user, string $token, ?string $platform = null): void
    {
        DeviceToken::updateOrCreate(
            [
                'token' => $token,
            ],
            [
                'tokenable_type' => get_class($user),
                'tokenable_id' => $user->id,
                'platform' => $platform ?: 'android',
            ]
        );
    }

    /**
     * Logout authenticated staff or patient.
     * 
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        if ($request->user() && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح.'
        ], 200);
    }
}
