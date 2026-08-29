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
use App\Models\PatientGlobalProfile;
use App\Services\OtpSenderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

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
    /**
     * Resolve current clinic ID based on Request context (dynamic workspace or static white-label config).
     */
    protected function resolveCurrentClinicId(?Request $request = null): int
    {
        $request = $request ?? request();

        // مصدر clinic_id يجب أن يكون واضحًا ومباشرًا دائمًا:
        // - تطبيق White-label: clinic_id/X-Clinic-ID ثابت في App Config، ويُرسَل
        //   تلقائيًا مع كل Request (Header أو Body) — لا يوجد سيناريو "غير معروف".
        // - تطبيق My Clinic المشتركة: clinic_id يصل صراحة بعد resolveQrToken()/
        //   resolveShortCode() في الخطوة السابقة مباشرة.
        $clinicId = $request->input('clinic_id')
            ?? $request->route('clinic_id')
            ?? $request->header('X-Clinic-ID');

        if (!$clinicId) {
            // ⚠️ ممنوع تمامًا افتراض "أول عيادة نشطة" كـ Default هنا. غياب
            // clinic_id يعني خطأ حقيقي في التطبيق المستدعي (App Config ناقص،
            // أو QR/الكود لم يُحلّ بعد) ويجب أن يُرفض الطلب صراحةً، وإلا قد
            // يُنسب مريض أو موظف جديد بالخطأ لعيادة عشوائية غير عيادته.
            throw ValidationException::withMessages([
                'clinic_id' => ['لم يتم تحديد العيادة. تأكد من إرسال clinic_id (أو X-Clinic-ID) في كل طلب.'],
            ]);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            throw ValidationException::withMessages([
                'clinic_id' => ['العيادة المحددة غير موجودة أو غير نشطة.'],
            ]);
        }

        return (int) $clinic->id;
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

        // 2. Patient flow
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        $patientExists = false;
        if ($isWorkspace) {
            $patientExists = PatientGlobalProfile::where('phone', $phone)->exists();
        } else {
            $patientExists = Patient::where('phone', $phone)
                ->where('clinic_id', $clinicId)
                ->exists();
        }

        if ($patientExists) {
            return (new CheckPhoneResource([
                'user_type' => 'patient',
                'requires_password' => true,
                'phone' => $phone,
                'clinic_id' => $clinicId,
                'message' => 'رقم الجوال مسجل كحساب مريض. يرجى إدخال كلمة المرور.'
            ]))->response()->setStatusCode(200);
        }

        // Patient does not exist, needs registration
        return (new CheckPhoneResource([
            'user_type' => 'patient',
            'requires_register' => true,
            'phone' => $phone,
            'clinic_id' => $clinicId,
            'message' => 'رقم الجوال غير مسجل. يرجى إتمام عملية التسجيل.'
        ]))->response()->setStatusCode(200);
    }

    /**
     * Helper: Generate & send OTP with rate limiting & security rules.
     */
    protected function generateAndSendOtp(string $phone, string $purpose = 'registration', ?int $staffId = null): JsonResponse
    {
        $dbPurpose = ($purpose === 'registration') ? 'registration' : 'password_reset';

        // Security Rule 1: Hourly max limit check (max 5 OTP attempts per hour)
        $pastHourCount = PatientOtp::where('phone', $phone)
            ->where('purpose', $dbPurpose)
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
            ->where('purpose', $dbPurpose)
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
            'purpose' => $dbPurpose,
            'staff_id' => $staffId,
            'expires_at' => $expiresAt,
            'is_used' => false,
        ]);

        // Send OTP via OtpSenderService if available
        if ($this->otpSenderService) {
            $this->otpSenderService->send($phone, $otpCode, 'sms');
        }

        return response()->json([
            'success' => true,
            'expires_in_seconds' => 300,
            'resend_available_in_seconds' => 60,
            'phone' => $phone,
            'otp_debug_code' => config('app.debug') || config('app.env') === 'testing' ? $otpCode : null,
            'message' => 'تم إرسال كود التحقق بنجاح (صالح لمدة 5 دقائق).'
        ], 200);
    }

    /**
     * Resend OTP code for patient.
     *
     * POST /api/v1/auth/resend-otp
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'purpose' => 'nullable|string|in:registration,password_reset',
        ]);

        $phone = trim($request->phone);
        $purpose = $request->input('purpose', 'registration');

        if ($purpose === 'registration') {
            $cacheKey = "register_temp_" . $phone;
            if (!Cache::has($cacheKey)) {
                return response()->json([
                    'success' => false,
                    'message' => 'انتهت صلاحية جلسة التسجيل. يرجى ملء النموذج مرة أخرى.'
                ], 400);
            }
        }

        return $this->generateAndSendOtp($phone, $purpose);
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

        // Issue Sanctum token with ability guard:staff
        $tokenName = "staff_token_" . $staff->id;
        $abilities = array_merge(['guard:staff'], $permissions);

        $clinic = Clinic::find($staff->clinic_id);
        if ($clinic && $clinic->app_type === 'workspace') {
            $abilities[] = "clinic:{$clinic->id}";
        }

        $expiresAt = $request->boolean('remember_me') ? now()->addYear() : now()->addDays(30);
        $token = $staff->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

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
     * Patient Register - Step 1: Submit details and send OTP
     *
     * POST /api/v1/auth/patient-register-step1
     */
    public function patientRegisterStep1(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'gender' => ['nullable', 'string', 'in:male,female'],
            'terms_accepted' => ['required', 'accepted'],
        ], [
            'terms_accepted.accepted' => 'يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.',
        ]);

        $phone = trim($request->phone);
        $clinicId = $this->resolveCurrentClinicId($request);
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        // Check if phone already exists
        if ($isWorkspace) {
            $exists = PatientGlobalProfile::where('phone', $phone)->exists();
            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'رقم الجوال مسجل بالفعل في الهوية العامة للمشتركين. يرجى تسجيل الدخول.'
                ], 400);
            }
        } else {
            $exists = Patient::where('clinic_id', $clinicId)->where('phone', $phone)->exists();
            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'رقم الجوال مسجل بالفعل في هذه العيادة. يرجى تسجيل الدخول.'
                ], 400);
            }
        }

        // Cache the registration data temporarily for 10 minutes
        $cacheKey = "register_temp_" . $phone;
        Cache::put($cacheKey, [
            'name' => trim($request->name),
            'email' => $request->email ? trim($request->email) : null,
            'password' => $request->password,
            'age' => $request->age,
            'gender' => $request->gender,
            'clinic_id' => $clinicId,
        ], 600); // 10 minutes

        // Send OTP
        return $this->generateAndSendOtp($phone, 'registration');
    }

    /**
     * Patient Register - Step 2: Verify OTP, create records, and auto-login
     *
     * POST /api/v1/auth/patient-register-step2
     */
    public function patientRegisterStep2(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'otp_code' => 'required|string|size:6',
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:android,ios',
            'remember_me' => 'nullable|boolean',
        ]);

        $phone = trim($request->phone);
        $otpCode = trim($request->otp_code);

        $cacheKey = "register_temp_" . $phone;
        $tempData = Cache::get($cacheKey);

        if (!$tempData) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات التسجيل غير موجودة أو انتهت صلاحيتها (صلاحية النموذج 10 دقائق).'
            ], 400);
        }

        // Verify OTP
        $otpRecord = PatientOtp::where('phone', $phone)
            ->where('code', $otpCode)
            ->where('purpose', 'registration')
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

        // Mark OTP as used
        $otpRecord->update(['is_used' => true]);

        $clinicId = $tempData['clinic_id'];
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        $patient = null;
        $abilities = ['guard:patient'];

        if ($isWorkspace) {
            // Create global profile
            $globalProfile = PatientGlobalProfile::create([
                'phone' => $phone,
                'name' => $tempData['name'],
                'email' => $tempData['email'],
                'password' => Hash::make($tempData['password']),
                'age' => $tempData['age'],
                'gender' => $tempData['gender'],
                'terms_accepted_at' => now(),
                'phone_verified_at' => now(),
            ]);

            // Create patient record for the clinic
            $patient = Patient::create([
                'clinic_id' => $clinicId,
                'phone' => $phone,
                'name' => $tempData['name'],
                'email' => $tempData['email'],
                'password' => $globalProfile->password,
                'global_profile_id' => $globalProfile->id,
                'phone_verified_at' => now(),
            ]);

            $abilities[] = "clinic:{$clinicId}";
        } else {
            // White-label mode
            $patient = Patient::create([
                'clinic_id' => $clinicId,
                'phone' => $phone,
                'name' => $tempData['name'],
                'email' => $tempData['email'],
                'password' => Hash::make($tempData['password']),
                'global_profile_id' => null,
                'phone_verified_at' => now(),
            ]);
        }

        // Clear cache
        Cache::forget($cacheKey);

        // Issue Sanctum token
        $tokenName = "patient_token_" . $patient->id;
        $expiresAt = $request->boolean('remember_me') ? now()->addYear() : now()->addDays(30);
        $token = $patient->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

        // Register FCM device token
        if ($request->filled('device_token')) {
            $this->storeDeviceToken($patient, $request->device_token, $request->platform);
        }

        return (new AuthLoginResource([
            'message' => 'تم التسجيل وتفعيل الحساب بنجاح.',
            'guard' => 'patient',
            'is_new_patient' => true,
            'token' => $token,
            'user' => $patient,
        ]))->response()->setStatusCode(200);
    }

    /**
     * Patient Login with Password (OTP-free).
     *
     * POST /api/v1/auth/patient-login
     */
    public function patientLogin(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
            'clinic_id' => 'nullable|integer',
            'device_token' => 'nullable|string',
            'platform' => 'nullable|string',
            'remember_me' => 'nullable|boolean',
        ]);

        $phone = trim($request->phone);
        $clinicId = $this->resolveCurrentClinicId($request);
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        $patient = null;
        $abilities = ['guard:patient'];

        if ($isWorkspace) {
            // Login via patient_global_profiles
            $globalProfile = PatientGlobalProfile::where('phone', $phone)->first();

            if (!$globalProfile || !Hash::check($request->password, $globalProfile->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات الدخول غير صحيحة.'
                ], 401);
            }

            // Get all clinics this patient has joined
            $joinedClinics = Patient::where('global_profile_id', $globalProfile->id)
                ->pluck('clinic_id')
                ->toArray();

            foreach ($joinedClinics as $cId) {
                $abilities[] = "clinic:{$cId}";
            }

            // Pick active patient record based on requested clinic_id
            $targetClinicId = in_array((int)$clinicId, $joinedClinics) ? (int)$clinicId : (reset($joinedClinics) ?: $clinicId);
            $patient = Patient::where('global_profile_id', $globalProfile->id)
                ->where('clinic_id', $targetClinicId)
                ->first();

            if (!$patient) {
                $patient = Patient::where('global_profile_id', $globalProfile->id)->first();
            }
        } else {
            // White-label login
            $patient = Patient::where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->first();

            if (!$patient || !Hash::check($request->password, $patient->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات الدخول غير صحيحة.'
                ], 401);
            }
        }

        if (!$patient) {
            return response()->json([
                'success' => false,
                'message' => 'الحساب غير موجود.'
            ], 404);
        }

        // Issue Sanctum token
        $tokenName = "patient_token_" . $patient->id;
        $expiresAt = $request->boolean('remember_me') ? now()->addYear() : now()->addDays(30);
        $token = $patient->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

        // Register FCM device token
        if ($request->filled('device_token')) {
            $this->storeDeviceToken($patient, $request->device_token, $request->platform);
        }

        return (new AuthLoginResource([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'guard' => 'patient',
            'token' => $token,
            'user' => $patient,
        ]))->response()->setStatusCode(200);
    }

    /**
     * Request Password Reset OTP (Forgot Password).
     *
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'clinic_id' => 'nullable|integer',
        ]);

        $phone = trim($request->phone);
        $clinicId = $this->resolveCurrentClinicId($request);
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        // 1. Search in Staff first
        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        $userType = null;
        $staffId = null;

        if ($staff) {
            if (!$staff->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.'
                ], 403);
            }
            $userType = 'staff';
            $staffId = $staff->id;
        } else {
            // 2. Search in Patients
            if ($isWorkspace) {
                $patientGlobal = PatientGlobalProfile::where('phone', $phone)->first();
                if ($patientGlobal) {
                    $userType = 'patient';
                }
            } else {
                $patient = Patient::where('clinic_id', $clinicId)
                    ->where('phone', $phone)
                    ->first();
                if ($patient) {
                    $userType = 'patient';
                }
            }
        }

        if (!$userType) {
            return response()->json([
                'success' => false,
                'message' => 'رقم الجوال غير مسجل لدينا.'
            ], 404);
        }

        // 3. Send OTP
        return $this->generateAndSendOtp($phone, 'password_reset', $staffId);
    }

    /**
     * Reset Password using OTP.
     *
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'otp_code' => 'required|string|size:6',
            'password' => 'required|string|min:6|confirmed',
            'clinic_id' => 'nullable|integer',
        ]);

        $phone = trim($request->phone);
        $otpCode = trim($request->otp_code);
        $clinicId = $this->resolveCurrentClinicId($request);
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        // Verify OTP
        $otpRecord = PatientOtp::where('phone', $phone)
            ->where('code', $otpCode)
            ->where('purpose', 'password_reset')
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

        // Invalidate OTP
        $otpRecord->update(['is_used' => true]);

        // Find user type & update
        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        if ($staff) {
            $staff->update([
                'password' => Hash::make($request->password),
            ]);
            // Revoke all tokens
            $staff->tokens()->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم تعيين كلمة المرور الجديدة بنجاح للموظف، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.'
            ], 200);
        }

        if ($isWorkspace) {
            $globalProfile = PatientGlobalProfile::where('phone', $phone)->first();
            if ($globalProfile) {
                $hashedPassword = Hash::make($request->password);
                $globalProfile->update([
                    'password' => $hashedPassword,
                ]);

                // Update all patient records
                Patient::where('global_profile_id', $globalProfile->id)->update([
                    'password' => $hashedPassword,
                ]);

                // Revoke all tokens for these patients
                $patients = Patient::where('global_profile_id', $globalProfile->id)->get();
                foreach ($patients as $p) {
                    $p->tokens()->delete();
                }
                $globalProfile->tokens()->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'تم تعيين كلمة المرور الجديدة بنجاح للمريض، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.'
                ], 200);
            }
        } else {
            $patient = Patient::where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->first();

            if ($patient) {
                $patient->update([
                    'password' => Hash::make($request->password),
                ]);
                // Revoke tokens
                $patient->tokens()->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'تم تعيين كلمة المرور الجديدة بنجاح للمريض، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.'
                ], 200);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'لم يتم العثور على الحساب لتعديل كلمة المرور.'
        ], 404);
    }

    /**
     * Join an additional Workspace clinic without registering a new profile.
     *
     * POST /api/v1/auth/workspace/join
     */
    public function joinWorkspaceClinic(Request $request): JsonResponse
    {
        $request->validate([
            'token'      => 'required_without:short_code|string',
            'short_code' => 'required_without:token|string',
        ]);

        $user = $request->user();

        // Ensure user is a patient with a global profile
        if (!$user instanceof Patient || !$user->global_profile_id) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة.'
            ], 403);
        }

        $workspaceService = app(\App\Services\Admin\WorkspaceService::class);

        try {
            // القرار المعتمد (1.7 / 2.0.6): QR Token والكود القصير يؤديان لنفس
            // النتيجة، ويجب دعم الاثنين هنا وليس QR فقط.
            $clinic = $request->filled('token')
                ? $workspaceService->resolveQrToken($request->token)
                : $workspaceService->resolveShortCode($request->short_code);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        $globalProfile = PatientGlobalProfile::find($user->global_profile_id);
        if (!$globalProfile) {
            return response()->json([
                'success' => false,
                'message' => 'الملف الشخصي العام غير موجود.'
            ], 404);
        }

        // Check if patient is already joined to this clinic
        $patientClinic = Patient::where('global_profile_id', $globalProfile->id)
            ->where('clinic_id', $clinic->id)
            ->first();

        if (!$patientClinic) {
            // Create a new patient record by copying global profile info
            $patientClinic = Patient::create([
                'clinic_id' => $clinic->id,
                'phone' => $globalProfile->phone,
                'name' => $globalProfile->name,
                'email' => $globalProfile->email,
                'password' => $globalProfile->password,
                'global_profile_id' => $globalProfile->id,
                'phone_verified_at' => now(),
            ]);
        }

        // Add clinic ability to current active token
        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $abilities = $currentToken->abilities ?? [];
            $clinicAbility = "clinic:{$clinic->id}";

            if (!in_array($clinicAbility, $abilities)) {
                $abilities[] = $clinicAbility;
                $currentToken->abilities = $abilities;
                $currentToken->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => "تم الانضمام إلى عيادة ({$clinic->name}) بنجاح.",
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'doctor_name' => $clinic->doctor_name,
                'logo_url' => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
                'primary_color' => $clinic->primary_color,
            ]
        ], 200);
    }

    /**
     * Step 2B: Patient Verify OTP Code & Register/Login (Legacy).
     *
     * POST /api/v1/auth/patient-verify-otp
     */
    public function patientVerifyOtp(Request $request): JsonResponse
    {
        return $this->patientRegisterStep2($request);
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
