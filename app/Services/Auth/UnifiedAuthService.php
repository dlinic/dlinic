<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\PatientOtp;
use App\Services\Admin\WorkspaceService;
use App\Services\OtpSenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UnifiedAuthService
{
    public function __construct(
        protected ?OtpSenderService $otpSenderService = null,
        protected ?WorkspaceService $workspaceService = null,
    ) {
        $this->workspaceService = $workspaceService ?? app(WorkspaceService::class);
    }

    /**
     * Resolve current clinic ID based on Request context (dynamic workspace or static white-label config).
     *
     * @throws ValidationException
     */
    public function resolveCurrentClinicId(?Request $request = null): int
    {
        $request = $request ?? request();

        $clinicId = $request->input('clinic_id')
            ?? $request->route('clinic_id')
            ?? $request->header('X-Clinic-ID');

        if (!$clinicId) {
            // في تطبيقات White-label المستقلة، العيادة الافتراضية هي أول عيادة نشطة من نوع white_label
            $whiteLabelClinic = Clinic::where('app_type', 'white_label')->where('status', 'active')->first();
            if ($whiteLabelClinic) {
                return (int) $whiteLabelClinic->id;
            }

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
     * Check Phone Number to determine User Type (Staff or Patient).
     *
     * @return array<string, mixed>
     */
    public function checkPhone(string $phone, int $clinicId): array
    {
        $phone = trim($phone);

        // 1. Staff flow
        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        if ($staff) {
            if (!$staff->is_active) {
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
                ];
            }

            return [
                'success' => true,
                'status_code' => 200,
                'user_type' => 'staff',
                'requires_password' => true,
                'phone' => $phone,
                'clinic_id' => $staff->clinic_id,
                'message' => 'رقم الجوال تابع لطاقم العيادة. يرجى إدخال كلمة المرور.',
            ];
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
            return [
                'success' => true,
                'status_code' => 200,
                'user_type' => 'patient',
                'requires_password' => true,
                'phone' => $phone,
                'clinic_id' => $clinicId,
                'message' => 'رقم الجوال مسجل كحساب مريض. يرجى إدخال كلمة المرور.',
            ];
        }

        // Patient does not exist, needs registration
        return [
            'success' => true,
            'status_code' => 200,
            'user_type' => 'patient',
            'requires_register' => true,
            'phone' => $phone,
            'clinic_id' => $clinicId,
            'message' => 'رقم الجوال غير مسجل. يرجى إتمام عملية التسجيل.',
        ];
    }

    /**
     * Generate & send OTP with rate limiting & security rules.
     *
     * @return array<string, mixed>
     */
    public function generateAndSendOtp(string $phone, string $purpose = 'registration', ?int $staffId = null): array
    {
        $phone = trim($phone);
        $dbPurpose = ($purpose === 'registration') ? 'registration' : 'password_reset';

        // Security Rule 1: Hourly max limit check (max 5 OTP attempts per hour)
        $pastHourCount = PatientOtp::where('phone', $phone)
            ->where('purpose', $dbPurpose)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($pastHourCount >= 5) {
            return [
                'success' => false,
                'status_code' => 429,
                'message' => 'تجاوزت الحد الأقصى لمحاولات إرسال كود التحقق (5 محاولات في الساعة). يرجى المحاولة لاحقاً.',
            ];
        }

        // Security Rule 2: 60 seconds resend lock check
        $recentOtp = PatientOtp::where('phone', $phone)
            ->where('purpose', $dbPurpose)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->first();

        if ($recentOtp) {
            $secondsRemaining = 60 - now()->diffInSeconds($recentOtp->created_at);
            return [
                'success' => false,
                'status_code' => 429,
                'message' => 'يرجى الانتظار 60 ثانية قبل طلب كود جديد.',
                'resend_available_in_seconds' => max(1, $secondsRemaining),
            ];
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

        return [
            'success' => true,
            'status_code' => 200,
            'expires_in_seconds' => 300,
            'resend_available_in_seconds' => 60,
            'phone' => $phone,
            'otp_debug_code' => config('app.debug') || config('app.env') === 'testing' ? $otpCode : null,
            'message' => 'تم إرسال كود التحقق بنجاح (صالح لمدة 5 دقائق).',
        ];
    }

    /**
     * Resend OTP code for patient.
     *
     * @return array<string, mixed>
     */
    public function resendOtp(string $phone, string $purpose = 'registration'): array
    {
        $phone = trim($phone);

        if ($purpose === 'registration') {
            $cacheKey = "register_temp_" . $phone;
            if (!Cache::has($cacheKey)) {
                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => 'انتهت صلاحية جلسة التسجيل. يرجى ملء النموذج مرة أخرى.',
                ];
            }
        }

        return $this->generateAndSendOtp($phone, $purpose);
    }

    /**
     * Staff Login with Password.
     *
     * @return array<string, mixed>
     */
    public function staffLogin(
        string $phone,
        string $password,
        int $clinicId,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false
    ): array {
        $phone = trim($phone);

        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$staff || !Hash::check($password, $staff->password)) {
            return [
                'success' => false,
                'status_code' => 401,
                'message' => 'بيانات الدخول غير صحيحة.',
            ];
        }

        if (!$staff->is_active) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
            ];
        }

        // Update last login timestamp
        $staff->update([
            'last_login_at' => now(),
        ]);

        // Retrieve permissions from associated role
        $permissions = [];
        if ($staff->role) {
            $rolePermissions = $staff->role->permissions()
                ->where('is_active', true)
                ->get(['key', 'feature_id']);

            // Get active feature IDs for the clinic
            $enabledFeatureIds = ClinicFeature::where('clinic_id', $staff->clinic_id)
                ->where('is_enabled', true)
                ->pluck('feature_id')
                ->toArray();

            foreach ($rolePermissions as $perm) {
                if ($perm->feature_id !== null) {
                    if (in_array($perm->feature_id, $enabledFeatureIds, true)) {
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

        $expiresAt = $rememberMe ? now()->addYear() : now()->addDays(30);
        $token = $staff->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

        // Register FCM Device Token if provided
        if ($deviceToken) {
            $this->storeDeviceToken($staff, $deviceToken, $platform);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'guard' => 'staff',
            'token' => $token,
            'user' => $staff,
        ];
    }

    /**
     * Patient Register - Step 1: Submit details and send OTP
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function patientRegisterStep1(array $data, int $clinicId): array
    {
        $phone = trim((string) $data['phone']);
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        // Check if phone already exists
        if ($isWorkspace) {
            $exists = PatientGlobalProfile::where('phone', $phone)->exists();
            if ($exists) {
                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => 'رقم الجوال مسجل بالفعل في الهوية العامة للمشتركين. يرجى تسجيل الدخول.',
                ];
            }
        } else {
            $exists = Patient::where('clinic_id', $clinicId)->where('phone', $phone)->exists();
            if ($exists) {
                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => 'رقم الجوال مسجل بالفعل في هذه العيادة. يرجى تسجيل الدخول.',
                ];
            }
        }

        // Calculate age from birth_date if provided
        $birthDate = !empty($data['birth_date']) ? (string) $data['birth_date'] : null;
        $calculatedAge = $birthDate ? \Carbon\Carbon::parse($birthDate)->age : ($data['age'] ?? null);

        // Cache the registration data temporarily for 10 minutes
        $cacheKey = "register_temp_" . $phone;
        Cache::put($cacheKey, [
            'name' => trim((string) $data['name']),
            'email' => !empty($data['email']) ? trim((string) $data['email']) : null,
            'password' => $data['password'],
            'birth_date' => $birthDate,
            'age' => $calculatedAge,
            'gender' => $data['gender'] ?? null,
            'clinic_id' => $clinicId,
        ], 600); // 10 minutes

        // Send OTP
        return $this->generateAndSendOtp($phone, 'registration');
    }

    /**
     * Patient Register - Step 2: Verify OTP, create records, and auto-login
     *
     * @return array<string, mixed>
     */
    public function patientRegisterStep2(
        string $phone,
        string $otpCode,
        int $clinicId,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false
    ): array {
        $phone = trim($phone);
        $otpCode = trim($otpCode);

        $cacheKey = "register_temp_" . $phone;
        $tempData = Cache::get($cacheKey);

        if (!$tempData) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'بيانات التسجيل غير موجودة أو انتهت صلاحيتها (صلاحية النموذج 10 دقائق).',
            ];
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
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية.',
            ];
        }

        // Mark OTP as used
        $otpRecord->update(['is_used' => true]);

        $resolvedClinicId = $tempData['clinic_id'] ?? $clinicId;
        $clinic = Clinic::find($resolvedClinicId);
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
                'birth_date' => $tempData['birth_date'] ?? null,
                'age' => $tempData['age'] ?? null,
                'gender' => $tempData['gender'] ?? null,
                'terms_accepted_at' => now(),
                'phone_verified_at' => now(),
            ]);

            // Create patient record for the clinic
            $patient = Patient::create([
                'clinic_id' => $resolvedClinicId,
                'phone' => $phone,
                'name' => $tempData['name'],
                'email' => $tempData['email'],
                'password' => $globalProfile->password,
                'birth_date' => $tempData['birth_date'] ?? null,
                'age' => $tempData['age'] ?? null,
                'gender' => $tempData['gender'] ?? null,
                'global_profile_id' => $globalProfile->id,
                'phone_verified_at' => now(),
            ]);

            $abilities[] = "clinic:{$resolvedClinicId}";
        } else {
            // White-label mode
            $patient = Patient::create([
                'clinic_id' => $resolvedClinicId,
                'phone' => $phone,
                'name' => $tempData['name'],
                'email' => $tempData['email'],
                'password' => Hash::make($tempData['password']),
                'birth_date' => $tempData['birth_date'] ?? null,
                'age' => $tempData['age'] ?? null,
                'gender' => $tempData['gender'] ?? null,
                'global_profile_id' => null,
                'phone_verified_at' => now(),
            ]);
        }

        // Clear cache
        Cache::forget($cacheKey);

        // Issue Sanctum token
        $tokenName = "patient_token_" . $patient->id;
        $expiresAt = $rememberMe ? now()->addYear() : now()->addDays(30);
        $token = $patient->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

        // Register FCM device token
        if ($deviceToken) {
            $this->storeDeviceToken($patient, $deviceToken, $platform);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم التسجيل وتفعيل الحساب بنجاح.',
            'guard' => 'patient',
            'is_new_patient' => true,
            'token' => $token,
            'user' => $patient,
        ];
    }

    /**
     * Patient Login with Password (OTP-free).
     *
     * @return array<string, mixed>
     */
    public function patientLogin(
        string $phone,
        string $password,
        int $clinicId,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false
    ): array {
        $phone = trim($phone);
        $clinic = Clinic::find($clinicId);
        $isWorkspace = $clinic && $clinic->app_type === 'workspace';

        $patient = null;
        $abilities = ['guard:patient'];

        if ($isWorkspace) {
            // Login via patient_global_profiles
            $globalProfile = PatientGlobalProfile::where('phone', $phone)->first();

            if (!$globalProfile || !Hash::check($password, $globalProfile->password)) {
                return [
                    'success' => false,
                    'status_code' => 401,
                    'message' => 'بيانات الدخول غير صحيحة.',
                ];
            }

            // Get all clinics this patient has joined
            $joinedClinics = Patient::where('global_profile_id', $globalProfile->id)
                ->pluck('clinic_id')
                ->toArray();

            foreach ($joinedClinics as $cId) {
                $abilities[] = "clinic:{$cId}";
            }

            // Pick active patient record based on requested clinic_id
            $targetClinicId = in_array((int) $clinicId, $joinedClinics, true) ? (int) $clinicId : (reset($joinedClinics) ?: $clinicId);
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

            if (!$patient || !Hash::check($password, $patient->password)) {
                return [
                    'success' => false,
                    'status_code' => 401,
                    'message' => 'بيانات الدخول غير صحيحة.',
                ];
            }
        }

        if (!$patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'الحساب غير موجود.',
            ];
        }

        // Issue Sanctum token
        $tokenName = "patient_token_" . $patient->id;
        $expiresAt = $rememberMe ? now()->addYear() : now()->addDays(30);
        $token = $patient->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

        // Register FCM device token
        if ($deviceToken) {
            $this->storeDeviceToken($patient, $deviceToken, $platform);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'guard' => 'patient',
            'token' => $token,
            'user' => $patient,
        ];
    }

    /**
     * Request Password Reset OTP (Forgot Password).
     *
     * @return array<string, mixed>
     */
    public function forgotPassword(string $phone, int $clinicId): array
    {
        $phone = trim($phone);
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
                return [
                    'success' => false,
                    'status_code' => 403,
                    'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
                ];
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
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'رقم الجوال غير مسجل لدينا.',
            ];
        }

        // 3. Send OTP
        return $this->generateAndSendOtp($phone, 'password_reset', $staffId);
    }

    /**
     * Reset Password using OTP.
     *
     * @return array<string, mixed>
     */
    public function resetPassword(string $phone, string $otpCode, string $password, int $clinicId): array
    {
        $phone = trim($phone);
        $otpCode = trim($otpCode);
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
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية.',
            ];
        }

        // Invalidate OTP
        $otpRecord->update(['is_used' => true]);

        // Find user type & update
        $staff = ClinicStaff::where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        if ($staff) {
            $staff->update([
                'password' => Hash::make($password),
            ]);
            // Revoke all tokens
            $staff->tokens()->delete();

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'تم تعيين كلمة المرور الجديدة بنجاح للموظف، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.',
            ];
        }

        if ($isWorkspace) {
            $globalProfile = PatientGlobalProfile::where('phone', $phone)->first();
            if ($globalProfile) {
                $hashedPassword = Hash::make($password);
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

                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => 'تم تعيين كلمة المرور الجديدة بنجاح للمريض، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.',
                ];
            }
        } else {
            $patient = Patient::where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->first();

            if ($patient) {
                $patient->update([
                    'password' => Hash::make($password),
                ]);
                // Revoke tokens
                $patient->tokens()->delete();

                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => 'تم تعيين كلمة المرور الجديدة بنجاح للمريض، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.',
                ];
            }
        }

        return [
            'success' => false,
            'status_code' => 404,
            'message' => 'لم يتم العثور على الحساب لتعديل كلمة المرور.',
        ];
    }

    /**
     * Join an additional Workspace clinic without registering a new profile.
     *
     * @return array<string, mixed>
     */
    public function joinWorkspaceClinic($user, ?string $token, ?string $shortCode): array
    {
        // Ensure user is a patient with a global profile
        if (!$user instanceof Patient || !$user->global_profile_id) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => 'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة.',
            ];
        }

        try {
            $clinic = !empty($token)
                ? $this->workspaceService->resolveQrToken($token)
                : $this->workspaceService->resolveQrToken($shortCode);
        } catch (ValidationException $e) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => collect($e->errors())->flatten()->first(),
            ];
        }

        $globalProfile = PatientGlobalProfile::find($user->global_profile_id);
        if (!$globalProfile) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'الملف الشخصي العام غير موجود.',
            ];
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
                'birth_date' => $globalProfile->birth_date,
                'age' => $globalProfile->age,
                'gender' => $globalProfile->gender,
                'global_profile_id' => $globalProfile->id,
                'phone_verified_at' => now(),
            ]);
        }

        // Add clinic ability to current active token
        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $abilities = $currentToken->abilities ?? [];
            $clinicAbility = "clinic:{$clinic->id}";

            if (!in_array($clinicAbility, $abilities, true)) {
                $abilities[] = $clinicAbility;
                $currentToken->abilities = $abilities;
                $currentToken->save();
            }
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => "تم الانضمام إلى عيادة ({$clinic->name}) بنجاح.",
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'doctor_name' => $clinic->doctor_name,
                'logo_url' => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
                'primary_color' => $clinic->primary_color,
            ],
        ];
    }

    /**
     * Complete Patient Profile and Medical Record (stored as JSON in notes).
     *
     * @param mixed $user
     * @param array<string, mixed>|string $dataOrName
     * @param string|null $email
     * @return array<string, mixed>
     */
    public function completePatientProfile($user, array|string $dataOrName, ?string $email = null): array
    {
        if (!$user instanceof Patient) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => 'غير مصرح بهذا الإجراء إلا للمرضى.',
            ];
        }

        $data = is_array($dataOrName) ? $dataOrName : ['name' => $dataOrName, 'email' => $email];

        $updates = [];

        // Basic Profile updates (if provided)
        if (!empty($data['name'])) {
            $updates['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('email', $data) && !empty($data['email'])) {
            $updates['email'] = trim((string) $data['email']);
        }

        // Retrieve existing notes array (handling Eloquent cast, string JSON, or empty)
        $currentNotes = is_array($user->notes)
            ? $user->notes
            : (json_decode((string) ($user->notes ?? ''), true) ?: []);

        $medicalKeys = ['blood_type', 'chronic_conditions', 'allergies', 'emergency_contact'];
        $hasMedicalUpdates = false;

        foreach ($medicalKeys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $currentNotes[$key] = $data[$key];
                $hasMedicalUpdates = true;
            }
        }

        // If extra custom notes/fields are passed directly in 'notes'
        if (isset($data['notes']) && is_array($data['notes'])) {
            $currentNotes = array_merge($currentNotes, $data['notes']);
            $hasMedicalUpdates = true;
        }

        if ($hasMedicalUpdates) {
            $currentNotes['updated_at'] = now()->format('Y-m-d H:i:s');
            $updates['notes'] = $currentNotes;
        }

        if (!empty($updates)) {
            $user->update($updates);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم استكمال البيانات بنجاح.',
            'user' => $user->fresh(),
        ];
    }

    /**
     * Register FCM Device Token for notifications.
     *
     * @return array<string, mixed>
     */
    public function registerDeviceToken($user, string $deviceToken, ?string $platform = null): array
    {
        if (!$user) {
            return [
                'success' => false,
                'status_code' => 401,
                'message' => 'غير مسجل الدخول.',
            ];
        }

        $this->storeDeviceToken($user, $deviceToken, $platform);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
        ];
    }

    /**
     * Remove FCM Device Token for notifications.
     *
     * @return array<string, mixed>
     */
    public function removeDeviceToken($user, string $deviceToken): array
    {
        if (!$user) {
            return [
                'success' => false,
                'status_code' => 401,
                'message' => 'غير مسجل الدخول.',
            ];
        }

        DeviceToken::where('token', $deviceToken)
            ->where('tokenable_type', get_class($user))
            ->where('tokenable_id', $user->id)
            ->delete();

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم حذف توكن الجهاز بنجاح.',
        ];
    }

    /**
     * Store polymorphic device token.
     */
    public function storeDeviceToken($user, string $token, ?string $platform = null): void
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
     * Logout authenticated user and revoke active token.
     * Optionally remove device token if provided.
     *
     * @return array<string, mixed>
     */
    public function logout($user, ?string $deviceToken = null): array
    {
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        if ($user && $deviceToken) {
            DeviceToken::where('token', $deviceToken)
                ->where('tokenable_type', get_class($user))
                ->where('tokenable_id', $user->id)
                ->delete();
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'تم تسجيل الخروج بنجاح.',
        ];
    }

    /**
     * Legacy Staff Login with Email and Password.
     *
     * @return array<string, mixed>
     */
    public function legacyStaffLogin(string $email, string $password): array
    {
        $staff = ClinicStaff::where('email', $email)->first();

        if (!$staff || !Hash::check($password, $staff->password)) {
            return [
                'success'     => false,
                'status_code' => 401,
                'message'     => 'بيانات الدخول غير صحيحة.',
            ];
        }

        if (!$staff->is_active) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
            ];
        }

        $tokenName = "staff_token_" . $staff->id;
        $abilities = is_array($staff->permissions) ? $staff->permissions : [];
        $token = $staff->createToken($tokenName, $abilities)->plainTextToken;

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم تسجيل الدخول بنجاح.',
            'token'       => $token,
            'staff'       => $staff,
        ];
    }

    /**
     * Legacy Patient OTP Request.
     *
     * @return array<string, mixed>
     */
    public function legacyRequestOtp(string $phone, string $channel = 'whatsapp'): array
    {
        $otpCode = (string) rand(100000, 999999);

        PatientOtp::create([
            'phone'      => $phone,
            'otp_code'   => $otpCode,
            'channel'    => $channel,
            'expires_at' => now()->addMinutes(10),
        ]);

        $sender = app(\App\Services\OtpSenderService::class);
        $sent = $sender->send($phone, $otpCode, $channel);

        if (!$sent) {
            return [
                'success'     => false,
                'status_code' => 500,
                'message'     => 'عذراً، فشل إرسال كود التحقق. يرجى المحاولة مرة أخرى.',
            ];
        }

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => 'تم إرسال كود التحقق بنجاح.',
        ];
    }

    /**
     * Legacy Patient OTP Verification.
     *
     * @return array<string, mixed>
     */
    public function legacyVerifyOtp(string $phone, string $otpCode, int $clinicId): array
    {
        $otpRecord = PatientOtp::where('phone', $phone)
            ->where('otp_code', $otpCode)
            ->where('expires_at', '>', now())
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (!$otpRecord) {
            return [
                'success'     => false,
                'status_code' => 400,
                'message'     => 'كود التحقق غير صحيح أو منتهي الصلاحية.',
            ];
        }

        $otpRecord->update([
            'verified_at' => now(),
            'is_used'     => true,
        ]);

        $patient = Patient::where('clinic_id', $clinicId)
            ->where('phone', $phone)
            ->first();

        $isNewRegister = false;

        if (!$patient) {
            $patient = Patient::create([
                'clinic_id'         => $clinicId,
                'phone'             => $phone,
                'name'              => 'مريض جديد',
                'phone_verified_at' => now(),
            ]);
            $isNewRegister = true;
        } else {
            if (!$patient->phone_verified_at) {
                $patient->update([
                    'phone_verified_at' => now(),
                ]);
            }
        }

        $tokenName = "patient_token_" . $patient->id;
        $token = $patient->createToken($tokenName)->plainTextToken;

        return [
            'success'         => true,
            'status_code'     => 200,
            'message'         => 'تم تسجيل الدخول بنجاح.',
            'is_new_register' => $isNewRegister,
            'token'           => $token,
            'patient'         => $patient,
        ];
    }
}
