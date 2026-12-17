<?php

declare(strict_types=1);

namespace Modules\Auth\Services;

use App\Models\Clinic;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Models\PatientOtp;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Services\WorkspaceService;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Services\ClinicStaffNotificationService;
use Modules\Patient\Models\Patient;

class UnifiedAuthService
{
    public function __construct(
        protected ?OtpSenderService $otpSenderService = null,
        protected ?WorkspaceService $workspaceService = null,
        protected ?ClinicStaffNotificationService $staffNotificationService = null,
    ) {
        // Honor explicit bindings made through the legacy application service name.
        if (! $this->otpSenderService && app()->bound(\App\Services\OtpSenderService::class)) {
            $legacyOtpSender = app(\App\Services\OtpSenderService::class);
            if ($legacyOtpSender instanceof OtpSenderService) {
                $this->otpSenderService = $legacyOtpSender;
            }
        }

        $this->workspaceService = $workspaceService ?? app(WorkspaceService::class);
        $this->staffNotificationService = $staffNotificationService ?? app(ClinicStaffNotificationService::class);
    }

    /**
     * Resolve current clinic ID based on Request context (dynamic workspace or static white-label config).
     *
     * @throws ValidationException
     */
    public function resolveCurrentClinicId(?Request $request = null): ?int
    {
        $request = $request ?? request();

        $clinicId = $request->input('clinic_id');
        if ($clinicId === null) {
            $clinicId = $request->route('clinic_id');
        }
        if ($clinicId === null) {
            $clinicId = $request->header('X-Clinic-ID');
        }

        if ($clinicId !== null) {
            if (! is_scalar($clinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $clinicId)) {
                throw ValidationException::withMessages([
                    'clinic_id' => [self::isEnglish() ? 'The clinic ID must be a positive integer.' : 'معرف العيادة يجب أن يكون رقماً صحيحاً موجباً.'],
                ]);
            }

            $clinic = Clinic::whereKey((int) $clinicId)->where('status', 'active')->first();
            if (! $clinic) {
                throw ValidationException::withMessages([
                    'clinic_id' => [self::isEnglish() ? 'The selected clinic does not exist or is inactive.' : 'العيادة المحددة غير موجودة أو غير نشطة.'],
                ]);
            }

            return (int) $clinic->id;
        }

        // Only fall back to a default clinic if the app is in dedicated White-Label mode
        $appMode = config('clinicapps.app_mode', 'aggregator');
        if ($appMode === 'white_label') {
            // A dedicated build (or a clinic's own app on the shared server) names its clinic;
            // never fall back to a different clinic then.
            $dedicatedSlug = config('tenancy.dedicated_clinic_slug');
            if (is_string($dedicatedSlug) && $dedicatedSlug !== '') {
                $dedicatedClinic = Clinic::where('slug', $dedicatedSlug)->where('status', 'active')->first();
                if (! $dedicatedClinic) {
                    throw ValidationException::withMessages([
                        'clinic_id' => [self::isEnglish() ? 'The selected clinic does not exist or is inactive.' : 'العيادة المحددة غير موجودة أو غير نشطة.'],
                    ]);
                }

                return (int) $dedicatedClinic->id;
            }

            $whiteLabelClinic = Clinic::where('app_type', 'white_label')->where('status', 'active')->first()
                ?? Clinic::where('status', 'active')->first();
            if ($whiteLabelClinic) {
                return (int) $whiteLabelClinic->id;
            }

            $defaultClinic = Clinic::firstOrCreate(
                ['slug' => 'dlinic-default'],
                [
                    'name' => 'عيادة دلينيك الموحدة',
                    'status' => 'active',
                    'app_type' => 'white_label',
                    'workspace_qr_token' => \Illuminate\Support\Str::random(32),
                    'workspace_short_code' => 'DLINIC-01',
                ]
            );

            return (int) $defaultClinic->id;
        }

        // In workspace/aggregator mode, check if phone belongs to staff or patient with single active clinic
        $phone = $request->input('phone');
        if ($phone) {
            $normPhone = self::normalizePhone($phone);
            // Staff and patients live in the clinic database and clinics in the central one, which are
            // separate databases in production, so check the clinic status in two steps (no whereHas join).
            $activeClinicIds = static fn (array $ids): array => $ids === [] ? [] : Clinic::query()
                ->whereIn('id', $ids)->where('status', 'active')->pluck('id')->map('intval')->all();

            $staffClinicIds = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('phone', $normPhone)->whereNotNull('clinic_id')
                ->pluck('clinic_id')->map('intval')->unique()->values()->all();
            $staffClinicId = $activeClinicIds($staffClinicIds)[0] ?? null;
            if ($staffClinicId !== null) {
                return (int) $staffClinicId;
            }
            $joinedClinics = $activeClinicIds(Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('phone', $normPhone)->whereNotNull('clinic_id')
                ->pluck('clinic_id')->map('intval')->unique()->values()->all());
            if (count($joinedClinics) === 1) {
                return (int) reset($joinedClinics);
            }
        }

        return null;
    }

    /**
     * Check if current request prefers English based on Accept-Language or App locale.
     */
    public static function isEnglish(): bool
    {
        if (! app(\Modules\Clinic\Services\ClinicFeatureService::class)->isMultiLanguageEnabled()) {
            return false;
        }

        $appLocaleHeader = request()?->header('X-App-Locale');
        if ($appLocaleHeader) {
            $appLocaleHeader = strtolower(trim($appLocaleHeader));
            if (str_starts_with($appLocaleHeader, 'en')) {
                return true;
            }
            if (str_starts_with($appLocaleHeader, 'ar')) {
                return false;
            }
        }

        $header = request()?->header('Accept-Language');
        if ($header) {
            $header = strtolower(trim($header));
            // Symfony Request::create() injects 'en-us,en;q=0.5' as default test/CLI placeholder
            if ($header !== 'en-us,en;q=0.5') {
                if (str_starts_with($header, 'en')) {
                    return true;
                }
                if (str_starts_with($header, 'ar')) {
                    return false;
                }
            }
        }

        $query = request()?->query('locale') ?? request()?->query('lang');
        if ($query === 'en') {
            return true;
        }
        if ($query === 'ar') {
            return false;
        }

        try {
            $sessionLocale = session('locale');
            if ($sessionLocale === 'en') {
                return true;
            }
            if ($sessionLocale === 'ar') {
                return false;
            }
        } catch (\Throwable) {
            // Session not initialized in stateless API context
        }

        $cookieLocale = request()?->cookie('mobile_locale');
        if ($cookieLocale === 'en') {
            return true;
        }

        return false;
    }

    /**
     * Build structured error array with error_code and locale-aware message.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function errorResponse(string $errorCode, string $arMessage, string $enMessage, int $statusCode = 400, array $extra = []): array
    {
        return array_merge([
            'success' => false,
            'status_code' => $statusCode,
            'error_code' => $errorCode,
            'message' => self::isEnglish() ? $enMessage : $arMessage,
        ], $extra);
    }

    /**
     * Canonicalize phone number once to digits format, standardizing Egyptian local prefixes.
     */
    public static function normalizePhone(?string $raw): string
    {
        return PhoneNormalizer::normalize($raw);
    }

    /**
     * Guard phone validity at service level, returning structured 422 if invalid.
     *
     * @return array<string, mixed>|null
     */
    protected function guardValidPhone(string $phone): ?array
    {
        if (! PhoneNormalizer::isValid($phone)) {
            return $this->errorResponse(
                'INVALID_PHONE',
                'رقم الهاتف غير صالح. يجب أن يتكون من 11 رقماً ويبدأ بـ 01 (أو بصيغة +20).',
                'Invalid phone number. Must be 11 digits starting with 01 (or in +20 format).',
                422
            );
        }

        return null;
    }

    protected function isPhoneBlocked(string $phone): bool
    {
        // BlockedPhone checks the table on its own (central) connection, never on the default
        // connection, which may have been switched to a tenant database for this request.
        return \Modules\Auth\Models\BlockedPhone::isBlocked($phone);
    }

    /**
     * Get OTP generation lock lease in seconds to ensure the lock remains held across external SMS calls.
     */
    /**
     * Resolve the OTP code. In local/testing only, a fixed test code may be
     * configured to avoid depending on an external SMS provider.
     */
    protected function generateOtpCode(): string
    {
        $testCode = trim((string) config('auth.otp_test_code', ''));

        if ($testCode !== '' && (in_array(app()->environment(), ['local', 'testing'], true) || config('auth.otp_test_code_on_live'))) {
            return $testCode;
        }

        return (string) random_int(100000, 999999);
    }

    protected function getOtpLockSeconds(): int
    {
        return max(30, (int) config('auth.otp_generation_lock_seconds', 30));
    }

    /**
     * Verify OTP code supporting standard Laravel hashes (bcrypt, argon2) with scoped plaintext fallback for legacy rows.
     */
    protected function verifyOtpCode(string $rawCode, string $storedCode): bool
    {
        $info = password_get_info($storedCode);
        if (! empty($info['algo']) || str_starts_with($storedCode, '$2') || str_starts_with($storedCode, '$argon')) {
            try {
                return Hash::check($rawCode, $storedCode);
            } catch (\RuntimeException $e) {
                // If default hasher driver differs from hash algorithm (e.g. Argon2 on default Bcrypt driver), verify via native password_verify
                return password_verify($rawCode, $storedCode);
            }
        }

        // Narrowly scoped plaintext fallback only for existing legacy rows
        return hash_equals($storedCode, $rawCode);
    }

    /**
     * Safely verify password supporting standard hashes with native password_verify fallback.
     */
    protected function verifyPassword(string $plain, ?string $hash): bool
    {
        if (empty($hash)) {
            return false;
        }

        try {
            return Hash::check($plain, $hash);
        } catch (\Throwable) {
            return password_verify($plain, $hash);
        }
    }

    /**
     * Check Phone Number to determine User Type (Staff or Patient).
     *
     * @return array<string, mixed>
     */
    public function checkPhone(string $phone, ?int $clinicId = null): array
    {
        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }

        // Deliberately return a uniform response; never reveal account type or state.
        return [
            'success' => true,
            'status_code' => 200,
            'user_type' => 'unknown',
            'requires_authentication' => true,
            'phone' => $phone,
            // Echo only the explicitly supplied context; never infer or expose
            // account existence, staff type, or clinic metadata from the phone.
            'clinic_id' => $clinicId,
            'message' => self::isEnglish() ? 'Continue with your credentials to sign in.' : 'أكمل بيانات الدخول للمتابعة.',
        ];

    }

    /**
     * Generate & send OTP with rate limiting & security rules.
     *
     * @return array<string, mixed>
     */
    public function generateAndSendOtp(
        string $phone,
        string $purpose = 'registration',
        ?int $staffId = null,
        ?int $clinicId = null,
        ?int $patientId = null,
        bool $deliverAsync = false
    ): array {
        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $dbPurpose = ($purpose === 'registration') ? 'registration' : 'password_reset';

        // Scope lock by normalized phone + clinic_id + purpose + account context
        $clinicContext = $clinicId ? (string) $clinicId : 'none';
        $accountContext = $staffId ? "staff_{$staffId}" : ($patientId ? "patient_{$patientId}" : 'none');
        $lockKey = "otp_gen_lock_{$phone}_{$clinicContext}_{$dbPurpose}_{$accountContext}";

        $lock = Cache::lock($lockKey, $this->getOtpLockSeconds());
        if (! $lock->get()) {
            return $this->errorResponse(
                'OTP_IN_PROGRESS',
                'يرجى الانتظار، جاري معالجة طلب كود سابق.',
                'Please wait, a previous code request is in progress.',
                429
            );
        }

        try {
            // Security Rule 1: Hourly max limit check (max 5 OTP attempts per hour) scoped to clinic & account
            $pastHourQuery = PatientOtp::where('phone', $phone)
                ->where('purpose', $dbPurpose)
                ->where('created_at', '>=', now()->subHour());

            if ($clinicId !== null) {
                $pastHourQuery->where('clinic_id', $clinicId);
            }
            if ($staffId !== null) {
                $pastHourQuery->where('staff_id', $staffId);
            } elseif ($patientId !== null) {
                $pastHourQuery->where('patient_id', $patientId);
            }

            if ($pastHourQuery->count() >= 5) {
                return $this->errorResponse(
                    'MAX_OTP_ATTEMPTS',
                    'تجاوزت الحد الأقصى لمحاولات إرسال كود التحقق (5 محاولات في الساعة). يرجى المحاولة لاحقاً.',
                    'Maximum OTP requests exceeded (5 per hour). Please try again later.',
                    429
                );
            }

            // Security Rule 2: 60 seconds resend lock check scoped to clinic & account
            $recentQuery = PatientOtp::where('phone', $phone)
                ->where('purpose', $dbPurpose)
                ->where('created_at', '>=', now()->subSeconds(60));

            if ($clinicId !== null) {
                $recentQuery->where('clinic_id', $clinicId);
            }
            if ($staffId !== null) {
                $recentQuery->where('staff_id', $staffId);
            } elseif ($patientId !== null) {
                $recentQuery->where('patient_id', $patientId);
            }

            $recentOtp = $recentQuery->first();

            if ($recentOtp) {
                $secondsRemaining = 60 - now()->diffInSeconds($recentOtp->created_at);

                return $this->errorResponse(
                    'OTP_COOLDOWN',
                    'يرجى الانتظار 60 ثانية قبل طلب كود جديد.',
                    'Please wait 60 seconds before requesting a new code.',
                    429,
                    ['resend_available_in_seconds' => max(1, $secondsRemaining)]
                );
            }

            // Generate 6-digit cryptographically secure code with 5 minutes validity
            $otpCode = $this->generateOtpCode();
            $otpTtlMinutes = max(1, (int) config('auth.otp_ttl_minutes', 5));
            $expiresAt = now()->addMinutes($otpTtlMinutes);

            // Store OTP code as cryptographic hash (never plaintext)
            $activeOtp = PatientOtp::create([
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'staff_id' => $staffId,
                'phone' => $phone,
                'code' => Hash::make($otpCode),
                'purpose' => $dbPurpose,
                'expires_at' => $expiresAt,
                'is_used' => false,
            ]);

            // Send OTP via OtpSenderService if available (outside DB transaction)
            if ($this->otpSenderService) {
                try {
                    if ($deliverAsync) {
                        // Queue the provider call so the HTTP response time does
                        // not depend on external SMS/WhatsApp latency (timing
                        // oracle prevention for password-reset requests).
                        \Modules\Auth\Jobs\SendOtpMessageJob::dispatch($phone, $otpCode, 'sms');
                        $sent = true;
                    } else {
                        $sent = $this->otpSenderService->send($phone, $otpCode, 'sms');
                    }
                    if (! $sent) {
                        $activeOtp->update(['is_used' => true]);

                        return $this->errorResponse(
                            'SMS_SEND_FAILED',
                            'عذراً، فشل إرسال كود التحقق عبر الرسائل النصية. يرجى المحاولة مرة أخرى.',
                            'Failed to send verification code via SMS. Please try again.',
                            500
                        );
                    }
                } catch (\Throwable $e) {
                    $activeOtp->update(['is_used' => true]);

                    return $this->errorResponse(
                        'OTP_SEND_ERROR',
                        'حدث خطأ أثناء إرسال كود التحقق. يرجى المحاولة مرة أخرى.',
                        'An error occurred while sending the verification code. Please try again.',
                        500
                    );
                }
            }

            // Debug OTP: only in the automated testing environment; never expose it in local, staging, QA, demo, or production.
            $showDebugCode = app()->environment('testing');

            return [
                'success' => true,
                'status_code' => 200,
                'expires_in_seconds' => $otpTtlMinutes * 60,
                'resend_available_in_seconds' => 60,
                'phone' => $phone,
                'otp_debug_code' => $showDebugCode ? $otpCode : null,
                'message' => self::isEnglish()
                    ? "Verification code sent successfully (valid for {$otpTtlMinutes} minutes)."
                    : "تم إرسال كود التحقق بنجاح (صالح لمدة {$otpTtlMinutes} دقائق).",
            ];
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Resend OTP code for patient.
     *
     * @return array<string, mixed>
     */
    public function resendOtp(string $phone, string $purpose = 'registration', ?int $clinicId = null): array
    {
        if ($purpose === 'password_reset') {
            return $this->errorResponse(
                'RESEND_NOT_ALLOWED_FOR_RESET',
                'إعادة إرسال كود التحقق متاح فقط للتسجيل. لاستعادة كلمة المرور يرجى استخدام نسيت كلمة المرور.',
                'Resending code is only available for registration. For password recovery, please use forgot password.',
                422
            );
        }

        if ($purpose !== 'registration') {
            return $this->errorResponse(
                'INVALID_OTP_PURPOSE',
                'الغرض المحدد لإعادة الإرسال غير صالح.',
                'Invalid OTP resend purpose specified.',
                422
            );
        }

        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }

        $clinicContext = $clinicId ? "{$clinicId}_" : '';
        $cacheKey = "register_temp_{$clinicContext}{$phone}";

        if (! Cache::has($cacheKey)) {
            return $this->errorResponse(
                'REGISTRATION_EXPIRED',
                'انتهت صلاحية جلسة التسجيل. يرجى ملء النموذج مرة أخرى.',
                'Registration session expired. Please fill out the form again.',
                400
            );
        }

        return $this->generateAndSendOtp($phone, $purpose, null, $clinicId);
    }

    /**
     * Staff Login with Password.
     *
     * @return array<string, mixed>
     */
    public function staffLogin(
        string $phone,
        string $password,
        ?int $clinicId,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false,
        ?string $locale = null,
        ?string $themeMode = null
    ): array {
        return $this->withLoginLockout($phone, fn () => $this->attemptStaffLogin($phone, $password, $clinicId, $deviceToken, $platform, $rememberMe, $locale, $themeMode));
    }

    /**
     * Five wrong passwords lock the account's sign-in for 15 minutes (App\Support\LoginLockout);
     * a right one clears the count.
     *
     * @param  callable(): array<string, mixed>  $attempt
     * @return array<string, mixed>
     */
    private function withLoginLockout(string $login, callable $attempt): array
    {
        $account = \App\Support\LoginLockout::account($login);
        if (\App\Support\LoginLockout::secondsLeft($account) > 0) {
            return $this->errorResponse(
                'LOGIN_LOCKED',
                \App\Support\LoginLockout::messageAr($account),
                \App\Support\LoginLockout::messageEn($account),
                429,
                ['retry_after' => \App\Support\LoginLockout::secondsLeft($account)]
            );
        }

        $result = $attempt();
        if (($result['error_code'] ?? null) === 'INVALID_CREDENTIALS') {
            \App\Support\LoginLockout::failed($account);
        } elseif (($result['success'] ?? false) === true) {
            \App\Support\LoginLockout::clear($account);
        }

        return $result;
    }

    protected function attemptStaffLogin(
        string $phone,
        string $password,
        ?int $clinicId,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false,
        ?string $locale = null,
        ?string $themeMode = null
    ): array {
        $phone = self::normalizePhone($phone);
        if ($this->isPhoneBlocked($phone)) {
            return $this->errorResponse('PHONE_BLOCKED', __('تعذر تسجيل الدخول بهذا الرقم. يرجى التواصل مع الدعم.'), 'This phone number is blocked.', 403);
        }
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }

        // The app remembers the last clinic used on the device. When this phone has
        // no account in that clinic (e.g. another clinic's doctor signs in on a
        // shared phone), find the account by phone and password instead.
        // A suspended or missing clinic keeps its own refusal below.
        if ($clinicId
            && Clinic::whereKey($clinicId)->where('status', 'active')->exists()
            && ! ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->exists()) {
            $clinicId = null;
        }

        // Dynamically resolve clinic context from phone if not provided
        if (! $clinicId) {
            $matchingStaff = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->where('phone', $phone)
                ->get();
            if ($matchingStaff->isEmpty()) {
                return $this->errorResponse(
                    'INVALID_CREDENTIALS',
                    'بيانات الدخول غير صحيحة.',
                    'Invalid login credentials.',
                    401
                );
            }

            $validStaff = $matchingStaff->filter(fn ($s) => $this->verifyPassword($password, $s->password));
            if ($validStaff->isEmpty()) {
                return $this->errorResponse(
                    'INVALID_CREDENTIALS',
                    'بيانات الدخول غير صحيحة.',
                    'Invalid login credentials.',
                    401
                );
            }

            $selectedStaff = $validStaff->firstWhere('is_active', true) ?? $validStaff->first();
            $clinicId = (int) $selectedStaff->clinic_id;
        }

        $clinic = Clinic::find($clinicId);
        $isSelfServiceRecoverable = $clinic
            && ! \App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
            && ($clinic->isTrial() || $clinic->isAwaitingKycActivation() || $clinic->subscription_suspended_at !== null)
            // Only a doctor gets into a stopped clinic (to renew it); every other account stays out.
            && ($clinic->status === 'active' || $this->isClinicDoctorPhone($clinic, $phone));

        if (! $clinic || ($clinic->status !== 'active' && ! $isSelfServiceRecoverable)) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }

        $staff = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        if (! $staff || ! $this->verifyPassword($password, $staff->password)) {
            $this->logAuthEvent('auth.login.denied', $clinicId, 'staff', null, 'invalid_credentials');

            return $this->errorResponse(
                'INVALID_CREDENTIALS',
                'بيانات الدخول غير صحيحة.',
                'Invalid login credentials.',
                401
            );
        }

        if (! $staff->is_active) {
            $this->logAuthEvent('auth.login.denied', $clinicId, 'staff', $staff->id, 'disabled_account');

            return $this->errorResponse(
                'ACCOUNT_DISABLED',
                'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
                'Sorry, this account is currently disabled by administration.',
                403
            );
        }

        if ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved'
            && ! $clinic->isTrial()
            && ! $clinic->isAwaitingKycActivation()) {
            return $this->errorResponse('DOCTOR_KYC_REQUIRED', __('لا يمكن للطبيب استخدام التطبيق قبل اعتماد ترخيص مزاولة المهنة.'), 'Doctor license verification is required.', 403);
        }

        $prefUpdates = [
            'last_login_at' => now(),
        ];
        if ($locale && in_array($locale, ['ar', 'en'], true)) {
            $prefUpdates['locale'] = $locale;
        }
        if ($themeMode && in_array($themeMode, ['light', 'dark'], true)) {
            $prefUpdates['theme_mode'] = $themeMode;
        }

        // Update last login timestamp and preferences
        try {
            $staff->update($prefUpdates);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to update staff preferences on login: '.$e->getMessage());
            try {
                $staff->update(['last_login_at' => now()]);
            } catch (\Throwable $e2) {
                // Ignore fallback failure to ensure login proceeds
            }
        }

        // Resolve staff permissions and issue either a restricted or full Sanctum token
        $tokenContext = $this->resolveStaffTokenContext($staff, $clinic);
        $enabledFeatureIds = $tokenContext['enabled_feature_ids'];
        $tokenName = 'staff_token_'.$staff->id;
        $mustChangePassword = (bool) $staff->must_change_password;

        $expiresAt = $mustChangePassword
            ? now()->addHour()
            : ($rememberMe ? now()->addYear() : now()->addDays(30));
        $token = $staff->createToken($tokenName, $tokenContext['abilities'], $expiresAt)->plainTextToken;

        // Register FCM Device Token only after password onboarding is completed
        if ($deviceToken && ! $mustChangePassword) {
            $this->storeDeviceToken($staff, $deviceToken, $platform);
        }

        $this->logAuthEvent('auth.login.success', $clinicId, 'staff', $staff->id, $mustChangePassword ? 'force_password_change' : 'success');

        return [
            'success' => true,
            'status_code' => 200,
            'message' => $mustChangePassword
                ? (self::isEnglish() ? 'Please change your temporary password to continue.' : 'يرجى تغيير كلمة المرور المؤقتة للمتابعة.')
                : (self::isEnglish() ? 'Login successful.' : 'تم تسجيل الدخول بنجاح.'),
            'guard' => 'staff',
            'token' => $token,
            'user' => $staff,
            'must_change_password' => $mustChangePassword,
            'enabled_feature_ids' => $enabledFeatureIds,
        ];
    }

    /**
     * Resolve enabled features, role permissions, and Sanctum token abilities for a staff member.
     *
     * @return array{enabled_feature_ids: array<int, int>, permissions: array<int, string>, abilities: array<int, string>}
     */
    protected function resolveStaffTokenContext(ClinicStaff $staff, ?Clinic $clinic): array
    {
        $permissions = [];
        $enabledFeatureIds = [];

        if ($staff->role) {
            $staff->loadMissing(['role.permissions']);
            $rolePermissions = $staff->role->permissions->where('is_active', true);

            $enabledFeatureIds = ClinicFeature::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('clinic_id', $staff->clinic_id)
                ->where('is_enabled', true)
                ->pluck('feature_id')
                ->toArray();

            foreach ($rolePermissions as $perm) {
                if ($perm->feature_id === null || in_array($perm->feature_id, $enabledFeatureIds, true)) {
                    $permissions[] = $perm->key;
                }
            }
        }

        if ($staff->must_change_password) {
            $abilities = ['guard:staff', 'auth:force-password-change'];
            if ($clinic) {
                $abilities[] = "clinic:{$clinic->id}";
            }

            return [
                'enabled_feature_ids' => $enabledFeatureIds,
                'permissions' => $permissions,
                'abilities' => $abilities,
            ];
        }

        $abilities = array_merge(['guard:staff'], $permissions);
        if ($staff->staff_type === 'doctor' && ! in_array('role:doctor', $abilities, true)) {
            $abilities[] = 'role:doctor';
        }
        if ($clinic) {
            $abilities[] = "clinic:{$clinic->id}";
        }

        return [
            'enabled_feature_ids' => $enabledFeatureIds,
            'permissions' => $permissions,
            'abilities' => $abilities,
        ];
    }

    /**
     * Patient Register - Step 1: Submit details and send OTP
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function patientRegisterStep1(array $data, ?int $clinicId = null): array
    {
        $phone = self::normalizePhone((string) ($data['phone'] ?? ''));
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $data['phone'] = $phone;
        $appMode = config('clinicapps.app_mode', 'aggregator');
        if ($clinicId) {
            $clinic = Clinic::find($clinicId);
            // A trial clinic (or one waiting for its papers) has no patients yet.
            if (! $clinic || $clinic->status !== 'active' || $clinic->isHiddenFromPatients()) {
                return $this->errorResponse(
                    'CLINIC_INACTIVE',
                    'العيادة المحددة غير موجودة أو معطلة حالياً.',
                    'Specified clinic does not exist or is inactive.',
                    422
                );
            }
        } else {
            $clinic = null;
        }
        $isWorkspace = ($appMode === 'aggregator') || ($clinic && $clinic->app_type === 'workspace');

        // Check if phone already exists
        $familyProfileOnPhone = null;
        if ($isWorkspace) {
            $onPhone = PatientGlobalProfile::where('phone', $phone)->first();
            if ($onPhone && $onPhone->isManagedOnly()) {
                $familyProfileOnPhone = $onPhone; // added by the family with this number: may be taken over below
            }
            $exists = $onPhone !== null && ! $familyProfileOnPhone;
            if ($exists) {
                return $this->errorResponse(
                    'PHONE_ALREADY_REGISTERED',
                    'رقم الجوال مسجل بالفعل في الهوية العامة للمشتركين. يرجى تسجيل الدخول.',
                    'This phone number is already registered. Please log in.',
                    400
                );
            }
        } else {
            $exists = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('phone', $phone)
                ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                ->exists();
            if ($exists) {
                return $this->errorResponse(
                    'PHONE_ALREADY_REGISTERED',
                    'رقم الجوال مسجل بالفعل في هذه العيادة. يرجى تسجيل الدخول.',
                    'This phone number is already registered in this clinic. Please log in.',
                    400
                );
            }
        }

        // National ID / passport: one app account per document.
        $idType = ($data['id_document_type'] ?? null) === \App\Support\NationalId::TYPE_PASSPORT
            ? \App\Support\NationalId::TYPE_PASSPORT : \App\Support\NationalId::TYPE_NATIONAL_ID;
        $idNumber = \App\Support\NationalId::normalize($data['national_id'] ?? null);
        // A family member signing up takes over the profile the family made for them (same file,
        // history and bookings). The OTP goes to the number on that profile; a different number
        // must first be added by the family (their consent), so knowing an ID is not enough.
        $claimProfile = null;
        if ($isWorkspace) {
            $byId = $idNumber !== '' ? PatientGlobalProfile::where('national_id_hash', \App\Support\NationalId::hash($idType, $idNumber))->first() : null;
            $familyProfile = ($byId && $byId->isManagedOnly()) ? $byId : $familyProfileOnPhone;
            if ($familyProfile) {
                $claimError = $this->familyClaimError($familyProfile, $phone, $idType, $idNumber);
                if ($claimError) {
                    return $claimError;
                }
                $claimProfile = $familyProfile;
            }
        }
        if ($idNumber !== '' && $isWorkspace && ! $claimProfile
            && PatientGlobalProfile::where('national_id_hash', \App\Support\NationalId::hash($idType, $idNumber))->exists()) {
            return $this->errorResponse(
                'NATIONAL_ID_ALREADY_REGISTERED',
                $idType === \App\Support\NationalId::TYPE_PASSPORT
                    ? 'رقم جواز السفر مسجل بحساب آخر. سجّل الدخول بهذا الحساب أو تواصل مع الدعم.'
                    : 'الرقم القومي مسجل بحساب آخر. سجّل الدخول بهذا الحساب أو تواصل مع الدعم.',
                'This ID is already registered with another account. Log in to it or contact support.',
                400
            );
        }
        // The national ID says the birth date and gender.
        if ($idNumber !== '' && $idType === \App\Support\NationalId::TYPE_NATIONAL_ID && ($parsedId = \App\Support\NationalId::parse($idNumber))) {
            $data['birth_date'] = $parsedId['birth_date']->toDateString();
            $data['gender'] = $parsedId['gender'];
        }

        // Calculate age from birth_date if provided
        $birthDate = ! empty($data['birth_date']) ? (string) $data['birth_date'] : null;
        $calculatedAge = $birthDate ? \Carbon\Carbon::parse($birthDate)->age : ($data['age'] ?? null);

        // Cache registration data with clinic context and normalized phone
        $cacheKey = $clinicId ? "register_temp_{$clinicId}_{$phone}" : "register_temp_{$phone}";
        $cachePayload = [
            'name' => trim((string) $data['name']),
            'email' => ! empty($data['email']) ? trim((string) $data['email']) : null,
            'password_hash' => Hash::make($data['password']),
            'birth_date' => $birthDate,
            'age' => $calculatedAge,
            'gender' => $data['gender'] ?? null,
            'clinic_id' => $clinicId,
            'phone' => $phone,
            'id_document_type' => $idNumber !== '' ? $idType : null,
            'national_id_encrypted' => $idNumber !== '' ? \Illuminate\Support\Facades\Crypt::encryptString($idNumber) : null,
            'claim_profile_id' => $claimProfile?->id,
        ];
        Cache::put($cacheKey, $cachePayload, 600); // 10 minutes

        // Send OTP bound to this clinic (or null for workspace)
        return $this->generateAndSendOtp($phone, 'registration', null, $clinicId);
    }

    /**
     * Patient Register - Step 2: Verify OTP, create records, and auto-login
     *
     * @return array<string, mixed>
     */
    /**
     * Why this sign-up cannot take over the family profile (null when it can).
     */
    private function familyClaimError(PatientGlobalProfile $profile, string $phone, string $idType, string $idNumber): ?array
    {
        $guardianName = optional(\App\Support\Family\FamilyAccess::guardianLinksOf((int) $profile->id)->first()?->guardian)->name;
        $guardianFirst = \Illuminate\Support\Str::before(trim((string) $guardianName).' ', ' ') ?: (self::isEnglish() ? 'your family' : 'عيلتك');

        if (! $profile->hasIdentityDocument()) {
            return $this->errorResponse('FAMILY_PROFILE_NEEDS_ID',
                "الرقم ده مسجل لفرد في حساب عائلة {$guardianFirst} من غير رقم قومي. اطلب من {$guardianFirst} يضيف رقمك القومي من «أفراد العائلة»، وبعدها سجّل برقمك القومي.",
                'This number belongs to a family member added without a national ID. Ask the family account to add your national ID first, then sign up with it.', 400);
        }
        if ($idNumber === '' || ! hash_equals((string) $profile->national_id_hash, \App\Support\NationalId::hash($idType, $idNumber))) {
            return $this->errorResponse('FAMILY_PROFILE_ID_MISMATCH',
                'رقم الموبايل ده مسجل لفرد في عائلة على التطبيق برقم قومي مختلف. سجّل برقمك القومي الصحيح.',
                'This phone belongs to a family member with a different national ID. Sign up with your own national ID.', 400);
        }
        if (\App\Support\PhoneNormalizer::normalize($profile->phone) !== $phone) {
            return $this->errorResponse('FAMILY_PROFILE_NEEDS_PHONE',
                "ملفك متسجل في حساب عائلة {$guardianFirst} برقم موبايل تاني أو من غير رقم. اطلب من {$guardianFirst} يكتب رقمك ده في بياناتك من «أفراد العائلة»، وبعدها كمّل التسجيل وهتستلم ملفك.",
                'Your file is in a family account with another or no phone number. Ask them to add this number to your details under Family members, then sign up to take over your file.', 400);
        }
        $birth = \App\Support\NationalId::parse($idNumber)['birth_date'] ?? null;
        if ($birth && $birth->age < \App\Services\Patient\FamilyMemberService::CHILD_AGE) {
            return $this->errorResponse('FAMILY_PROFILE_TOO_YOUNG',
                'سنك لسه أقل من 16 سنة، فملفك بيفضل مع أهلك على حساب العيلة.',
                'You are under 16, so your file stays with your family account.', 400);
        }

        return null;
    }

    public function patientRegisterStep2(
        string $phone,
        string $otpCode,
        ?int $clinicId = null,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false,
        ?string $locale = null,
        ?string $themeMode = null
    ): array {
        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $otpCode = trim($otpCode);

        $cacheKey = $clinicId ? "register_temp_{$clinicId}_{$phone}" : "register_temp_{$phone}";
        $tempData = Cache::get($cacheKey);

        if (! $tempData) {
            if ($clinicId !== null) {
                $hasRegistrationInAnotherClinic = PatientOtp::where('phone', $phone)
                    ->where('purpose', 'registration')
                    ->where('expires_at', '>', now())
                    ->where('is_used', false)
                    ->where(function ($query) use ($clinicId) {
                        $query->whereNull('clinic_id')->orWhere('clinic_id', '!=', $clinicId);
                    })
                    ->exists();

                if ($hasRegistrationInAnotherClinic) {
                    return $this->errorResponse(
                        'CLINIC_CONTEXT_MISMATCH',
                        'بيانات التسجيل غير مطابقة لسياق العيادة الحالي.',
                        'Registration data does not match the current clinic context.',
                        403
                    );
                }
            }

            return $this->errorResponse(
                'REGISTRATION_EXPIRED',
                'بيانات التسجيل غير موجودة أو انتهت صلاحيتها (صلاحية النموذج 10 دقائق).',
                'Registration session not found or expired (valid for 10 minutes).',
                400
            );
        }

        // Strict clinic verification if clinic_id was explicitly provided in both
        if ($clinicId !== null && (int) ($tempData['clinic_id'] ?? 0) !== (int) $clinicId) {
            return $this->errorResponse(
                'CLINIC_CONTEXT_MISMATCH',
                'بيانات التسجيل غير مطابقة لسياق العيادة الحالي.',
                'Registration data does not match the current clinic context.',
                403
            );
        }

        // Verify OTP with rate limiting & security rules
        $activeOtpQuery = PatientOtp::where('phone', $phone)
            ->where('purpose', 'registration')
            ->where('expires_at', '>', now())
            ->where('is_used', false);

        if ($clinicId) {
            $activeOtp = (clone $activeOtpQuery)->where('clinic_id', $clinicId)->latest()->first();
        } else {
            $activeOtp = (clone $activeOtpQuery)->latest()->first();
        }

        if (! $activeOtp) {
            return $this->errorResponse(
                'INVALID_OTP',
                'كود التحقق غير صحيح أو منتهي الصلاحية.',
                'Invalid or expired verification code.',
                400
            );
        }

        $attemptsKey = "otp_attempts_".(int) $activeOtp->clinic_id."_{$activeOtp->id}";
        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= 3) {
            PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

            return $this->errorResponse(
                'MAX_OTP_ATTEMPTS',
                'تم تجاوز الحد الأقصى للمحاولات الخاطئة. تم إبطال الكود، يرجى طلب كود جديد.',
                'Maximum incorrect attempts exceeded. Code invalidated, please request a new code.',
                429
            );
        }

        // Check code using centralized verification helper (supports bcrypt, argon2, and plaintext fallback)
        $codeMatches = $this->verifyOtpCode($otpCode, $activeOtp->code);

        if (! $codeMatches) {
            Cache::add($attemptsKey, 0, $activeOtp->expires_at);
            $newAttempts = (int) Cache::increment($attemptsKey);

            if ($newAttempts >= 3) {
                PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

                return $this->errorResponse(
                    'MAX_OTP_ATTEMPTS',
                    'تم تجاوز الحد الأقصى للمحاولات الخاطئة (3 محاولات). تم إبطال الكود، يرجى طلب كود جديد.',
                    'Maximum incorrect attempts exceeded (3 attempts). Code invalidated, please request a new code.',
                    429
                );
            }

            $remaining = max(0, 3 - $newAttempts);

            return $this->errorResponse(
                'INCORRECT_OTP',
                "كود التحقق غير صحيح. متبقي لديك {$remaining} محاولات.",
                "Incorrect verification code. {$remaining} attempts remaining.",
                400
            );
        }

        // OTP matches: Clear attempts tracker
        Cache::forget($attemptsKey);

        $resolvedClinicId = $tempData['clinic_id'] ?? $clinicId;
        $appMode = config('clinicapps.app_mode', 'aggregator');
        $clinic = $resolvedClinicId ? Clinic::find($resolvedClinicId) : null;
        $isWorkspace = ($appMode === 'aggregator') || ($clinic && $clinic->app_type === 'workspace');

        // Safe resolution of password hash preventing double-hashing
        $hashedPassword = $tempData['password_hash']
            ?? (isset($tempData['password'])
                ? (str_starts_with($tempData['password'], '$2y$') || str_starts_with($tempData['password'], '$argon2')
                    ? $tempData['password']
                    : Hash::make($tempData['password']))
                : null);

        // Atomic transaction: prevents orphan records and ensures consistency
        $result = DB::transaction(function () use (
            $tempData, $phone, $activeOtp, $resolvedClinicId, $isWorkspace, $hashedPassword, $rememberMe, $deviceToken, $platform, $locale, $themeMode
        ) {
            // Atomically mark OTP as used inside transaction (returning 409 on conflict rather than throwing RuntimeException)
            $updated = PatientOtp::where('id', $activeOtp->id)
                ->where('is_used', false)
                ->update(['is_used' => true]);

            if (! $updated) {
                return $this->errorResponse(
                    'OTP_ALREADY_USED',
                    'كود التحقق تم استخدامه بالفعل.',
                    'Verification code has already been used.',
                    409
                );
            }

            $abilities = ['guard:patient'];
            // The new account keeps the language and theme the device already uses.
            $preferences = array_filter([
                'locale' => in_array($locale, ['ar', 'en'], true) ? $locale : null,
                'theme_mode' => in_array($themeMode, ['light', 'dark'], true) ? $themeMode : null,
            ]);
            $identity = ! empty($tempData['national_id_encrypted'])
                ? Patient::identityAttributes($tempData['id_document_type'] ?? null, \Illuminate\Support\Facades\Crypt::decryptString($tempData['national_id_encrypted']))
                : [];

            if ($isWorkspace) {
                $accountAttributes = [
                    'phone' => $phone,
                    'name' => $tempData['name'],
                    'email' => $tempData['email'] ?? null,
                    'password' => $hashedPassword,
                    'birth_date' => $tempData['birth_date'] ?? null,
                    'age' => $tempData['age'] ?? null,
                    'gender' => $tempData['gender'] ?? null,
                    'terms_accepted_at' => now(),
                    'phone_verified_at' => now(),
                ] + $identity + $preferences;

                $claimed = ! empty($tempData['claim_profile_id'])
                    ? PatientGlobalProfile::whereKey($tempData['claim_profile_id'])->whereNull('password')->lockForUpdate()->first()
                    : null;
                if ($claimed) {
                    // The family member takes over the profile the family made: same files and history.
                    $claimed->forceFill(array_merge($accountAttributes, ['password' => $hashedPassword]))->save();
                    $globalProfile = $claimed;
                    app(\App\Services\Patient\FamilyMemberService::class)->markIndependent($globalProfile, $phone);
                } else {
                    $globalProfile = PatientGlobalProfile::create($accountAttributes);
                }

                // Clinic files reception already made on this (now verified) phone become this account's.
                $linkedFiles = app(\App\Services\Patient\PatientAccountLinker::class)->linkExistingClinicFiles($globalProfile);

                if ($resolvedClinicId) {
                    // The clinic's existing file when reception made one, otherwise a new one.
                    $patient = $linkedFiles->first(fn ($file) => (int) $file->clinic_id === (int) $resolvedClinicId)
                        ?? Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('clinic_id', $resolvedClinicId)->where('global_profile_id', $globalProfile->id)->first()
                        ?? Patient::create([
                        'clinic_id' => $resolvedClinicId,
                        'phone' => $phone,
                        'name' => $tempData['name'],
                        'email' => $tempData['email'] ?? null,
                        'password' => $globalProfile->password,
                        'birth_date' => $tempData['birth_date'] ?? null,
                        'age' => $tempData['age'] ?? null,
                        'gender' => $tempData['gender'] ?? null,
                        'global_profile_id' => $globalProfile->id,
                        'phone_verified_at' => now(),
                    ] + $identity + $preferences);

                    if ($preferences && ! $patient->wasRecentlyCreated) {
                        $patient->forceFill($preferences)->save(); // a linked reception file
                    }
                    $abilities[] = "clinic:{$resolvedClinicId}";
                    $tokenSubject = $patient;
                    $tokenName = 'patient_token_'.$patient->id;
                } else {
                    $tokenSubject = $globalProfile;
                    $tokenName = 'patient_global_token_'.$globalProfile->id;
                }
            } else {
                // Dedicated White-label mode
                $patient = Patient::create([
                    'clinic_id' => $resolvedClinicId,
                    'phone' => $phone,
                    'name' => $tempData['name'],
                    'email' => $tempData['email'] ?? null,
                    'password' => $hashedPassword,
                    'birth_date' => $tempData['birth_date'] ?? null,
                    'age' => $tempData['age'] ?? null,
                    'gender' => $tempData['gender'] ?? null,
                    'global_profile_id' => null,
                    'phone_verified_at' => now(),
                ] + $identity + $preferences);
                $tokenSubject = $patient;
                $tokenName = 'patient_token_'.$patient->id;
            }

            // Issue Sanctum token
            $expiresAt = $rememberMe ? now()->addYear() : now()->addDays(30);
            $token = $tokenSubject->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

            // Register FCM device token
            if ($deviceToken) {
                $this->storeDeviceToken($tokenSubject, $deviceToken, $platform);
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => self::isEnglish() ? 'Account registered and activated successfully.' : 'تم التسجيل وتفعيل الحساب بنجاح.',
                'guard' => 'patient',
                'is_new_patient' => true,
                'clinic_id' => $resolvedClinicId,
                'token' => $token,
                'user' => $tokenSubject,
            ];
        });

        if (! $result['success']) {
            return $result;
        }

        // Notify clinic doctor & staff of the newly registered patient
        if (! empty($result['user']) && $result['user'] instanceof Patient && ! empty($result['is_new_patient'])) {
            $this->staffNotificationService->notifyNewPatientJoined($result['user'], 'registration');
        }

        // Clear cache strictly AFTER transaction commits successfully
        Cache::forget($cacheKey);

        return $result;
    }

    /**
     * Patient Login with Password (OTP-free).
     *
     * @return array<string, mixed>
     */
    public function patientLogin(
        string $phone,
        string $password,
        ?int $clinicId = null,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false,
        ?string $locale = null,
        ?string $themeMode = null
    ): array {
        return $this->withLoginLockout($phone, fn () => $this->attemptPatientLogin($phone, $password, $clinicId, $deviceToken, $platform, $rememberMe, $locale, $themeMode));
    }

    protected function attemptPatientLogin(
        string $phone,
        string $password,
        ?int $clinicId = null,
        ?string $deviceToken = null,
        ?string $platform = null,
        bool $rememberMe = false,
        ?string $locale = null,
        ?string $themeMode = null
    ): array {
        $phone = self::normalizePhone($phone);
        if ($this->isPhoneBlocked($phone)) {
            return $this->errorResponse('PHONE_BLOCKED', __('تعذر تسجيل الدخول بهذا الرقم. يرجى التواصل مع الدعم.'), 'This phone number is blocked.', 403);
        }
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $appMode = config('clinicapps.app_mode', 'aggregator');
        if ($clinicId) {
            $clinic = Clinic::find($clinicId);
            // A trial clinic (or one waiting for its papers) has no patients yet.
            if (! $clinic || $clinic->status !== 'active' || $clinic->isHiddenFromPatients()) {
                return $this->errorResponse(
                    'CLINIC_INACTIVE',
                    'العيادة المحددة غير موجودة أو معطلة حالياً.',
                    'Specified clinic does not exist or is inactive.',
                    422
                );
            }
        } else {
            $clinic = null;
        }
        $isWorkspace = ($appMode === 'aggregator') || ($clinic && $clinic->app_type === 'workspace');

        $patient = null;
        $globalProfile = null;
        $abilities = ['guard:patient'];

        if ($isWorkspace) {
            // Login via patient_global_profiles
            $globalProfile = PatientGlobalProfile::where('phone', $phone)->first();

            if (! $globalProfile) {
                // Auto-sync local patient record to global profile
                $localPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('phone', $phone)
                    ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                    ->first();
                if ($localPatient && $localPatient->password && $this->verifyPassword($password, $localPatient->password)) {
                    $globalProfile = PatientGlobalProfile::create([
                        'phone' => $phone,
                        'name' => $localPatient->name,
                        'password' => $localPatient->password,
                        'gender' => $localPatient->gender ?? 'male',
                        'birth_date' => $localPatient->birth_date,
                    ]);
                    $localPatient->update(['global_profile_id' => $globalProfile->id]);
                }
            }

            if (! $globalProfile || ! $this->verifyPassword($password, $globalProfile->password)) {
                $this->logAuthEvent('auth.login.denied', $clinicId, 'patient', null, 'invalid_credentials');

                return $this->errorResponse(
                    'INVALID_CREDENTIALS',
                    'بيانات الدخول غير صحيحة.',
                    'Invalid login credentials.',
                    401
                );
            }

            // Get all clinics this patient has joined
            $joinedClinics = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $globalProfile->id)
                ->pluck('clinic_id')
                ->filter()
                ->unique()
                ->toArray();

            foreach ($joinedClinics as $cId) {
                $abilities[] = "clinic:{$cId}";
            }

            if (! empty($joinedClinics)) {
                // Pick active patient record based on requested clinic_id
                $targetClinicId = ($clinicId && in_array((int) $clinicId, $joinedClinics, true))
                    ? (int) $clinicId
                    : (reset($joinedClinics) ?: $clinicId);

                $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $globalProfile->id)
                    ->where('clinic_id', $targetClinicId)
                    ->first()
                    ?? Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $globalProfile->id)->first();
            } else {
                $patient = null;
            }
        } else {
            // White-label login
            $patient = Patient::when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                ->where('phone', $phone)
                ->first();

            if (! $patient || ! $this->verifyPassword($password, $patient->password)) {
                $this->logAuthEvent('auth.login.denied', $clinicId, 'patient', null, 'invalid_credentials');

                return $this->errorResponse(
                    'INVALID_CREDENTIALS',
                    'بيانات الدخول غير صحيحة.',
                    'Invalid login credentials.',
                    401
                );
            }
        }

        $tokenSubject = $patient ?? $globalProfile;

        if (! $tokenSubject) {
            return $this->errorResponse(
                'ACCOUNT_NOT_FOUND',
                'الحساب غير موجود.',
                'Account not found.',
                404
            );
        }

        // Issue Sanctum token
        $tokenName = $patient ? ('patient_token_'.$patient->id) : ('patient_global_token_'.$globalProfile->id);
        $expiresAt = $rememberMe ? now()->addYear() : now()->addDays(30);
        $token = $tokenSubject->createToken($tokenName, $abilities, $expiresAt)->plainTextToken;

        // Save user preferences if provided
        $prefUpdates = [];
        if ($locale && in_array($locale, ['ar', 'en'], true)) {
            $prefUpdates['locale'] = $locale;
        }
        if ($themeMode && in_array($themeMode, ['light', 'dark'], true)) {
            $prefUpdates['theme_mode'] = $themeMode;
        }
        if (! empty($prefUpdates)) {
            try {
                if ($patient) {
                    $patient->update($prefUpdates);
                }
                if (isset($globalProfile) && $globalProfile) {
                    $globalProfile->update($prefUpdates);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to update patient preferences on login: '.$e->getMessage());
            }
        }

        // Register FCM device token
        if ($deviceToken) {
            $this->storeDeviceToken($tokenSubject, $deviceToken, $platform);
        }

        $freshUser = $tokenSubject->fresh();
        if ($freshUser instanceof Patient) {
            $freshUser->loadMissing('globalProfile');
        }

        $this->logAuthEvent('auth.login.success', $patient?->clinic_id ?: $clinicId, 'patient', $tokenSubject->id, 'success');

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? 'Login successful.' : 'تم تسجيل الدخول بنجاح.',
            'guard' => 'patient',
            'token' => $token,
            'clinic_id' => $patient?->clinic_id ?: $clinicId,
            'user' => $freshUser,
        ];
    }

    /**
     * Request Password Reset OTP (Forgot Password).
     *
     * @return array<string, mixed>
     */
    /**
     * The app sends the last clinic opened on the device. A staff member whose account is in
     * another clinic (a new trial doctor on a patient's phone) is reset in that clinic, the
     * same way sign-in finds it. Kept as sent when this clinic knows the phone, or when the
     * phone is staff in more than one clinic.
     */
    private function resolvePasswordResetClinicId(string $phone, int $clinicId): int
    {
        $staffInClinic = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('clinic_id', $clinicId)
            ->where('phone', $phone)
            ->exists();
        if ($staffInClinic) {
            return $clinicId;
        }

        $clinic = Clinic::find($clinicId);
        $patientInClinic = $clinic && ($clinic->app_type === 'workspace'
            ? PatientGlobalProfile::where('phone', $phone)->whereNotNull('password')->exists()
            : Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('clinic_id', $clinicId)->where('phone', $phone)->exists());
        if ($patientInClinic) {
            return $clinicId;
        }

        $staffClinicIds = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('phone', $phone)
            ->where('is_active', true)
            ->distinct()
            ->pluck('clinic_id');

        return $staffClinicIds->count() === 1 ? (int) $staffClinicIds->first() : $clinicId;
    }

    /** True when the phone belongs to an active doctor of this clinic. */
    private function isClinicDoctorPhone(Clinic $clinic, string $phone): bool
    {
        return ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('clinic_id', $clinic->id)
            ->where('phone', $phone)
            ->where('staff_type', 'doctor')
            ->where('is_active', true)
            ->exists();
    }

    public function forgotPassword(string $phone, int $clinicId): array
    {
        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $clinicId = $this->resolvePasswordResetClinicId($phone, $clinicId);
        $clinic = Clinic::find($clinicId);
        $isSelfServiceRecoverable = $clinic
            && ! \App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
            && ($clinic->isTrial() || $clinic->isAwaitingKycActivation() || $clinic->subscription_suspended_at !== null)
            // Only a doctor gets into a stopped clinic (to renew it); every other account stays out.
            && ($clinic->status === 'active' || $this->isClinicDoctorPhone($clinic, $phone));

        if (! $clinic || ($clinic->status !== 'active' && ! $isSelfServiceRecoverable)) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }
        $isWorkspace = $clinic->app_type === 'workspace';

        // 1. Search in Staff first
        $staff = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        $userType = null;
        $staffId = null;
        $patientId = null;

        if ($staff) {
            if ($staff->is_active) {
                $userType = 'staff';
                $staffId = $staff->id;
            }
        } else {
            // 2. Search in Patients
            if ($isWorkspace) {
                $patientGlobal = PatientGlobalProfile::where('phone', $phone)->whereNotNull('password')->first(); // a profile the family added has no password to reset: it is taken over at sign-up
                if ($patientGlobal) {
                    $userType = 'patient';
                    $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $patientGlobal->id)
                        ->where('clinic_id', $clinicId)
                        ->first() ?? Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $patientGlobal->id)->first();
                    $patientId = $patient?->id;
                }
            } else {
                $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('clinic_id', $clinicId)
                    ->where('phone', $phone)
                    ->first();
                if ($patient) {
                    $userType = 'patient';
                    $patientId = $patient->id;
                }
            }
        }

        if (! $userType) {
            return [
                'success' => true,
                'status_code' => 200,
                'phone' => $phone,
                'message' => self::isEnglish() ? 'If an account exists, a verification code will be sent.' : 'إذا كان الرقم مرتبطاً بحساب، فسيتم إرسال كود التحقق.',
            ];
        }

        // 3. Send OTP bound to account context, but keep the public response
        // indistinguishable from the unknown-account response. This prevents
        // delivery failures, cooldowns, and account state from becoming a
        // phone-enumeration oracle.
        $delivery = $this->generateAndSendOtp($phone, 'password_reset', $staffId, $clinicId, $patientId, deliverAsync: true);

        $response = [
            'success' => true,
            'status_code' => 200,
            'phone' => $phone,
            'message' => self::isEnglish()
                ? 'If an account exists, a verification code will be sent.'
                : 'إذا كان الرقم مرتبطاً بحساب، فسيتم إرسال كود التحقق.',
        ];

        // Keep test-only diagnostics available without exposing internal
        // delivery details or OTP values in non-testing environments.
        if (app()->environment('testing') && ($delivery['success'] ?? false)) {
            $response['otp_debug_code'] = $delivery['otp_debug_code'] ?? null;
            $response['expires_in_seconds'] = $delivery['expires_in_seconds'] ?? null;
        }

        return $response;
    }

    /**
     * Verify Password Reset OTP code before allowing password change.
     *
     * @return array<string, mixed>
     */
    public function verifyResetOtp(string $phone, string $otpCode, int $clinicId): array
    {
        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $otpCode = trim($otpCode);
        $clinicId = $this->resolvePasswordResetClinicId($phone, $clinicId);
        $clinic = Clinic::find($clinicId);
        $isSelfServiceRecoverable = $clinic
            && ! \App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
            && ($clinic->isTrial() || $clinic->isAwaitingKycActivation() || $clinic->subscription_suspended_at !== null)
            // Only a doctor gets into a stopped clinic (to renew it); every other account stays out.
            && ($clinic->status === 'active' || $this->isClinicDoctorPhone($clinic, $phone));

        if (! $clinic || ($clinic->status !== 'active' && ! $isSelfServiceRecoverable)) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }
        $isWorkspace = $clinic->app_type === 'workspace';

        $activeOtp = PatientOtp::where('phone', $phone)
            ->where('purpose', 'password_reset')
            ->where('clinic_id', $clinicId)
            ->where('expires_at', '>', now())
            ->where('is_used', false)
            ->latest()
            ->first();

        if (! $activeOtp) {
            $otherOtp = PatientOtp::where('phone', $phone)
                ->where('purpose', 'password_reset')
                ->where('expires_at', '>', now())
                ->where('is_used', false)
                ->latest()
                ->first();

            if ($otherOtp) {
                return $this->errorResponse(
                    'OTP_CLINIC_MISMATCH',
                    'كود التحقق غير مخصص لهذه العيادة.',
                    'Verification code is not intended for this clinic.',
                    403
                );
            }

            return $this->errorResponse(
                'INVALID_OTP',
                'كود التحقق غير صحيح أو منتهي الصلاحية.',
                'Invalid or expired verification code.',
                400
            );
        }

        // Account context validation
        $targetStaff = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        $targetPatient = null;
        $targetType = null;

        if ($targetStaff) {
            $targetType = 'staff';
        } else {
            if ($isWorkspace) {
                $targetGlobalProfile = PatientGlobalProfile::where('phone', $phone)->whereNotNull('password')->first(); // a profile the family added has no password to reset: it is taken over at sign-up
                if ($targetGlobalProfile) {
                    $targetType = 'patient';
                    $targetPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $targetGlobalProfile->id)
                        ->where('clinic_id', $clinicId)
                        ->first() ?? Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $targetGlobalProfile->id)->first();
                }
            } else {
                $targetPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('clinic_id', $clinicId)
                    ->where('phone', $phone)
                    ->first();
                if ($targetPatient) {
                    $targetType = 'patient';
                }
            }
        }

        if (! $targetType) {
            return $this->errorResponse(
                'ACCOUNT_NOT_FOUND',
                'الحساب غير موجود.',
                'Account not found.',
                404
            );
        }

        if ($targetType === 'staff') {
            if ($activeOtp->staff_id === null || (int) $activeOtp->staff_id !== (int) $targetStaff->id) {
                return $this->errorResponse(
                    'ACCOUNT_MISMATCH',
                    'كود التحقق غير مخصص لهذا الحساب.',
                    'Verification code does not belong to this account.',
                    403
                );
            }
        } elseif ($targetType === 'patient') {
            if ($activeOtp->staff_id !== null) {
                return $this->errorResponse(
                    'ACCOUNT_MISMATCH',
                    'كود التحقق غير مخصص لهذا الحساب.',
                    'Verification code does not belong to this account.',
                    403
                );
            }
            if ($activeOtp->patient_id !== null && $targetPatient && (int) $activeOtp->patient_id !== (int) $targetPatient->id) {
                return $this->errorResponse(
                    'ACCOUNT_MISMATCH',
                    'كود التحقق غير مخصص لهذا الحساب.',
                    'Verification code does not belong to this account.',
                    403
                );
            }
        }

        $attemptsKey = "otp_attempts_".(int) $activeOtp->clinic_id."_{$activeOtp->id}";
        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= 3) {
            PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

            return $this->errorResponse(
                'MAX_OTP_ATTEMPTS',
                'تم تجاوز الحد الأقصى للمحاولات الخاطئة. تم إبطال الكود، يرجى طلب كود جديد.',
                'Maximum incorrect attempts exceeded. Code invalidated, please request a new code.',
                429
            );
        }

        $codeMatches = $this->verifyOtpCode($otpCode, $activeOtp->code);

        if (! $codeMatches) {
            Cache::add($attemptsKey, 0, $activeOtp->expires_at);
            $newAttempts = (int) Cache::increment($attemptsKey);

            if ($newAttempts >= 3) {
                PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

                return $this->errorResponse(
                    'MAX_OTP_ATTEMPTS',
                    'تم تجاوز الحد الأقصى للمحاولات الخاطئة (3 محاولات). تم إبطال الكود، يرجى طلب كود جديد.',
                    'Maximum incorrect attempts exceeded (3 attempts). Code invalidated, please request a new code.',
                    429
                );
            }

            $remaining = max(0, 3 - $newAttempts);

            return $this->errorResponse(
                'INCORRECT_OTP',
                "كود التحقق غير صحيح. متبقي لديك {$remaining} محاولات.",
                "Incorrect verification code. {$remaining} attempts remaining.",
                400
            );
        }

        Cache::forget($attemptsKey);

        $resetToken = Str::random(64);
        Cache::put("password_reset_token_{$resetToken}", [
            'phone' => $phone,
            'clinic_id' => $clinicId,
            'otp_id' => $activeOtp->id,
        ], now()->addMinutes(max(1, (int) config('auth.otp_ttl_minutes', 5))));

        return [
            'success' => true,
            'status_code' => 200,
            'reset_token' => $resetToken,
            'message' => self::isEnglish() ? 'Verification code verified successfully.' : 'تم تأكيد كود التحقق بنجاح! يرجى إدخال كلمة المرور الجديدة 🔒',
        ];
    }

    /**
     * Reset Password using OTP or Reset Token.
     *
     * @return array<string, mixed>
     */
    public function resetPassword(string $phone, ?string $otpCode, string $password, int $clinicId, ?string $resetToken = null): array
    {
        $result = $this->performResetPassword($phone, $otpCode, $password, $clinicId, $resetToken);
        if (($result['success'] ?? false) === true) {
            // A new password opens a locked sign-in at once.
            \App\Support\LoginLockout::clear(\App\Support\LoginLockout::account($phone));
        }

        return $result;
    }

    protected function performResetPassword(string $phone, ?string $otpCode, string $password, int $clinicId, ?string $resetToken = null): array
    {
        $phone = self::normalizePhone($phone);
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $otpCode = $otpCode ? trim($otpCode) : null;
        $clinicId = $this->resolvePasswordResetClinicId($phone, $clinicId);
        $clinic = Clinic::find($clinicId);
        $isSelfServiceRecoverable = $clinic
            && ! \App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
            && ($clinic->isTrial() || $clinic->isAwaitingKycActivation() || $clinic->subscription_suspended_at !== null)
            // Only a doctor gets into a stopped clinic (to renew it); every other account stays out.
            && ($clinic->status === 'active' || $this->isClinicDoctorPhone($clinic, $phone));

        if (! $clinic || ($clinic->status !== 'active' && ! $isSelfServiceRecoverable)) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }
        $isWorkspace = $clinic->app_type === 'workspace';

        $isPreVerified = false;
        $tokenKey = null;
        if ($resetToken) {
            $tokenKey = "password_reset_token_{$resetToken}";
            $tokenData = Cache::get($tokenKey);
            if ($tokenData && $tokenData['phone'] === $phone && (int) $tokenData['clinic_id'] === (int) $clinicId) {
                $isPreVerified = true;
                if (isset($tokenData['otp_id'])) {
                    $activeOtp = PatientOtp::find($tokenData['otp_id']);
                }
            } elseif (! $otpCode) {
                return $this->errorResponse(
                    'INVALID_RESET_TOKEN',
                    'رمز استعادة الحساب غير صحيح أو منتهي الصلاحية، يرجى إعادة طلب كود التحقق.',
                    'Invalid or expired password reset token. Please request a new verification code.',
                    400
                );
            }
        }

        // A reset token is only valid while its bound OTP row still exists,
        // belongs to the password-reset flow, is unexpired, and is unused.
        // This prevents a stale cache token from bypassing OTP consumption.
        if ($isPreVerified && (
            ! isset($activeOtp)
            || ! $activeOtp
            || $activeOtp->purpose !== 'password_reset'
            || $activeOtp->is_used
            || ! $activeOtp->expires_at
            || $activeOtp->expires_at->isPast()
        )) {
            $isPreVerified = false;
            unset($activeOtp);
            if (! $otpCode) {
                return $this->errorResponse(
                    'INVALID_RESET_TOKEN',
                    'رمز استعادة الحساب غير صحيح أو منتهي الصلاحية، يرجى إعادة طلب كود التحقق.',
                    'Invalid or expired password reset token. Please request a new verification code.',
                    400
                );
            }
        }

        // 1. Constrain query by clinic_id BEFORE latest() to prevent cross-clinic masking
        if (! isset($activeOtp) || ! $activeOtp) {
            $activeOtp = PatientOtp::where('phone', $phone)
                ->where('purpose', 'password_reset')
                ->where('clinic_id', $clinicId)
                ->where('expires_at', '>', now())
                ->where('is_used', false)
                ->latest()
                ->first();
        }

        if (! $activeOtp && ! $isPreVerified) {
            $otherOtp = PatientOtp::where('phone', $phone)
                ->where('purpose', 'password_reset')
                ->where('expires_at', '>', now())
                ->where('is_used', false)
                ->latest()
                ->first();

            if ($otherOtp) {
                return $this->errorResponse(
                    'OTP_CLINIC_MISMATCH',
                    'كود التحقق غير مخصص لهذه العيادة.',
                    'Verification code is not intended for this clinic.',
                    403
                );
            }

            return $this->errorResponse(
                'INVALID_OTP',
                'كود التحقق غير صحيح أو منتهي الصلاحية.',
                'Invalid or expired verification code.',
                400
            );
        }

        // 2. Resolve target account
        $targetStaff = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('phone', $phone)
            ->where('clinic_id', $clinicId)
            ->first();

        $targetPatient = null;
        $targetGlobalProfile = null;
        $targetType = null;

        if ($targetStaff) {
            $targetType = 'staff';
        } else {
            if ($isWorkspace) {
                $targetGlobalProfile = PatientGlobalProfile::where('phone', $phone)->whereNotNull('password')->first(); // a profile the family added has no password to reset: it is taken over at sign-up
                if ($targetGlobalProfile) {
                    $targetType = 'patient';
                    $targetPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                        ->where('global_profile_id', $targetGlobalProfile->id)
                        ->where('clinic_id', $clinicId)
                        ->first() ?? Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                        ->where('global_profile_id', $targetGlobalProfile->id)
                        ->first();
                }
            } else {
                $targetPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                    ->where('clinic_id', $clinicId)
                    ->where('phone', $phone)
                    ->first();
                if ($targetPatient) {
                    $targetType = 'patient';
                }
            }
        }

        if (! $targetType) {
            return $this->errorResponse(
                'ACCOUNT_NOT_FOUND',
                'الحساب غير موجود.',
                'Account not found.',
                404
            );
        }

        // Account Binding: Verify OTP belongs strictly to the target account
        if ($targetType === 'staff') {
            if ($activeOtp->staff_id === null || (int) $activeOtp->staff_id !== (int) $targetStaff->id) {
                return $this->errorResponse(
                    'ACCOUNT_MISMATCH',
                    'كود التحقق غير مخصص لهذا الحساب.',
                    'Verification code does not belong to this account.',
                    403
                );
            }
        } elseif ($targetType === 'patient') {
            // Cannot use staff OTP to reset patient password
            if ($activeOtp->staff_id !== null) {
                return $this->errorResponse(
                    'ACCOUNT_MISMATCH',
                    'كود التحقق غير مخصص لهذا الحساب.',
                    'Verification code does not belong to this account.',
                    403
                );
            }
            if ($activeOtp->patient_id !== null && $targetPatient && (int) $activeOtp->patient_id !== (int) $targetPatient->id) {
                return $this->errorResponse(
                    'ACCOUNT_MISMATCH',
                    'كود التحقق غير مخصص لهذا الحساب.',
                    'Verification code does not belong to this account.',
                    403
                );
            }
        }

        if (! $isPreVerified) {
            $attemptsKey = "otp_attempts_".(int) $activeOtp->clinic_id."_{$activeOtp->id}";
            $attempts = (int) Cache::get($attemptsKey, 0);

            if ($attempts >= 3) {
                PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

                return $this->errorResponse(
                    'MAX_OTP_ATTEMPTS',
                    'تم تجاوز الحد الأقصى للمحاولات الخاطئة. تم إبطال الكود، يرجى طلب كود جديد.',
                    'Maximum incorrect attempts exceeded. Code invalidated, please request a new code.',
                    429
                );
            }

            $codeMatches = $this->verifyOtpCode($otpCode, $activeOtp->code);

            if (! $codeMatches) {
                Cache::add($attemptsKey, 0, $activeOtp->expires_at);
                $newAttempts = (int) Cache::increment($attemptsKey);

                if ($newAttempts >= 3) {
                    PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

                    return $this->errorResponse(
                        'MAX_OTP_ATTEMPTS',
                        'تم تجاوز الحد الأقصى للمحاولات الخاطئة (3 محاولات). تم إبطال الكود، يرجى طلب كود جديد.',
                        'Maximum incorrect attempts exceeded (3 attempts). Code invalidated, please request a new code.',
                        429
                    );
                }

                $remaining = max(0, 3 - $newAttempts);

                return $this->errorResponse(
                    'INCORRECT_OTP',
                    "كود التحقق غير صحيح. متبقي لديك {$remaining} محاولات.",
                    "Incorrect verification code. {$remaining} attempts remaining.",
                    400
                );
            }

            Cache::forget($attemptsKey);
        }

        return DB::transaction(function () use ($activeOtp, $password, $targetType, $targetStaff, $targetGlobalProfile, $targetPatient, $isWorkspace, $tokenKey) {
            // Atomically invalidate OTP
            if ($activeOtp) {
                $updated = PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);
                if ((int) $updated !== 1) {
                    return $this->errorResponse(
                        'OTP_ALREADY_USED',
                        'كود التحقق تم استخدامه بالفعل أو قيد المعالجة.',
                        'Verification code has already been used or is being processed.',
                        409
                    );
                }
            }
            if ($tokenKey) {
                Cache::forget($tokenKey);
            }

            if ($targetType === 'staff' && $targetStaff) {
                $targetStaff->update([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                ]);
                $targetStaff->tokens()->delete();

                return [
                    'success' => true,
                    'status_code' => 200,
                    'message' => self::isEnglish() ? 'Password reset successfully. You have been logged out of all other devices for security.' : 'تم تعيين كلمة المرور الجديدة بنجاح للموظف، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.',
                ];
            }

            if ($targetType === 'patient') {
                $hashedPassword = Hash::make($password);
                if ($isWorkspace && $targetGlobalProfile) {
                    $targetGlobalProfile->update([
                        'password' => $hashedPassword,
                    ]);

                    Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $targetGlobalProfile->id)->update([
                        'password' => $hashedPassword,
                    ]);

                    $patients = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $targetGlobalProfile->id)->get();
                    foreach ($patients as $p) {
                        $p->tokens()->delete();
                    }
                    $targetGlobalProfile->tokens()->delete();

                    return [
                        'success' => true,
                        'status_code' => 200,
                        'message' => self::isEnglish() ? 'Password reset successfully. You have been logged out of all other devices for security.' : 'تم تعيين كلمة المرور الجديدة بنجاح للمريض، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.',
                    ];
                } elseif ($targetPatient) {
                    $targetPatient->update([
                        'password' => $hashedPassword,
                    ]);
                    $targetPatient->tokens()->delete();

                    return [
                        'success' => true,
                        'status_code' => 200,
                        'message' => self::isEnglish() ? 'Password reset successfully. You have been logged out of all other devices for security.' : 'تم تعيين كلمة المرور الجديدة بنجاح للمريض، وتم تسجيل الخروج من كافة الأجهزة الأخرى لدواعي الأمان.',
                    ];
                }
            }

            return $this->errorResponse(
                'ACCOUNT_NOT_FOUND',
                'لم يتم العثور على الحساب لتعديل كلمة المرور.',
                'Account not found to update password.',
                404
            );
        });
    }

    /**
     * Join an additional Workspace clinic without registering a new profile.
     *
     * @return array<string, mixed>
     */
    public function joinWorkspaceClinic($user, ?string $token, ?string $shortCode): array
    {
        // Ensure user is a patient with a global profile
        $isPatient = $user instanceof Patient;
        $isGlobal = ($user instanceof PatientGlobalProfile) || ($user instanceof \Modules\Auth\Models\PatientGlobalProfile);

        if (! $isPatient && ! $isGlobal) {
            return $this->errorResponse(
                'PATIENT_ONLY_ACTION',
                'غير مصرح بهذا الإجراء إلا لمرضى المنصة المشتركة.',
                'This action is only authorized for workspace patients.',
                403
            );
        }

        try {
            $clinic = ! empty($token)
                ? $this->workspaceService->resolveQrToken($token)
                : $this->workspaceService->resolveQrToken($shortCode);
        } catch (ValidationException $e) {
            $errorMessage = collect($e->errors())->flatten()->first();

            return $this->errorResponse(
                'VALIDATION_ERROR',
                $errorMessage ?: 'بيانات غير صالحة.',
                self::isEnglish() ? ($errorMessage ?: 'Validation failed.') : ($errorMessage ?: 'بيانات غير صالحة.'),
                422
            );
        }

        if ($clinic->isHiddenFromPatients()) {
            return $this->errorResponse(
                'CLINIC_UNAVAILABLE',
                'هذه العيادة غير متاحة حالياً للمرضى.',
                'This clinic is currently unavailable for patients.',
                403
            );
        }

        $globalProfile = $isGlobal ? $user : PatientGlobalProfile::find($user->global_profile_id);
        if (! $globalProfile) {
            return $this->errorResponse(
                'PROFILE_NOT_FOUND',
                'الملف الشخصي العام غير موجود.',
                'Global profile not found.',
                404
            );
        }

        // A blocked number cannot add clinics, as it cannot sign in.
        if ($this->isPhoneBlocked(self::normalizePhone((string) $globalProfile->phone))) {
            return $this->errorResponse(
                'PHONE_BLOCKED',
                'تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.',
                'This phone number cannot use the app. Please contact support.',
                403
            );
        }

        // Check if patient is already joined to this clinic
        $patientClinic = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $globalProfile->id)
            ->where('clinic_id', $clinic->id)
            ->first();

        // A file reception already made on this phone (a visit before the app) becomes theirs.
        $patientClinic ??= app(\App\Services\Patient\PatientAccountLinker::class)->claimClinicFile($globalProfile, (int) $clinic->id);

        $isNewlyJoined = false;
        if (! $patientClinic) {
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
            ] + ($globalProfile->national_id_hash ? Patient::identityAttributes($globalProfile->id_document_type, $globalProfile->national_id) : []));
            $isNewlyJoined = true;
        }

        // Notify clinic doctor & staff of patient joining via QR scan/code
        if ($isNewlyJoined && $patientClinic instanceof Patient) {
            $this->staffNotificationService->notifyNewPatientJoined($patientClinic, 'qr_scan');
        }

        // Add clinic ability to current active token
        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $abilities = $currentToken->abilities ?? [];
            $clinicAbility = "clinic:{$clinic->id}";

            if (! in_array($clinicAbility, $abilities, true)) {
                $abilities[] = $clinicAbility;
                $currentToken->abilities = $abilities;
                $currentToken->save();
            }
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? "Successfully joined clinic ({$clinic->name})." : "تم الانضمام إلى عيادة ({$clinic->name}) بنجاح.",
            'clinic' => [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'doctor_name' => $clinic->doctor_name,
                'logo_url' => $clinic->logo ? asset('storage/'.$clinic->logo) : null,
                'primary_color' => $clinic->primary_color,
            ],
        ];
    }

    /**
     * Complete Patient Profile and Medical Record (stored as JSON in notes).
     *
     * @param  mixed  $user
     * @param  array<string, mixed>|string  $dataOrName
     * @return array<string, mixed>
     */
    public function completePatientProfile($user, array|string $dataOrName, ?string $email = null): array
    {
        if (! $user instanceof Patient) {
            return $this->errorResponse(
                'PATIENT_ONLY_ACTION',
                'غير مصرح بهذا الإجراء إلا للمرضى.',
                'This action is only authorized for patients.',
                403
            );
        }

        $data = is_array($dataOrName) ? $dataOrName : ['name' => $dataOrName, 'email' => $email];

        $updates = [];

        // Basic Profile updates (if provided)
        if (! empty($data['name'])) {
            $updates['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('email', $data) && ! empty($data['email'])) {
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

        if (! empty($updates)) {
            $user->update($updates);
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? 'Profile details updated successfully.' : 'تم استكمال البيانات بنجاح.',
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
        if (! $user) {
            return $this->errorResponse(
                'UNAUTHENTICATED',
                'غير مسجل الدخول.',
                'Unauthenticated.',
                401
            );
        }

        $this->storeDeviceToken($user, $deviceToken, $platform);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? 'Device token registered successfully.' : 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
        ];
    }

    /**
     * Remove FCM Device Token for notifications.
     *
     * @return array<string, mixed>
     */
    public function removeDeviceToken($user, string $deviceToken): array
    {
        if (! $user) {
            return $this->errorResponse(
                'UNAUTHENTICATED',
                'غير مسجل الدخول.',
                'Unauthenticated.',
                401
            );
        }

        DeviceToken::where('token', $deviceToken)
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->id)
            ->delete();

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? 'Device token removed successfully.' : 'تم حذف توكن الجهاز بنجاح.',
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
                'tokenable_type' => $user->getMorphClass(),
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
                ->where('tokenable_type', $user->getMorphClass())
                ->where('tokenable_id', $user->id)
                ->delete();
        }

        $this->logAuthEvent('auth.logout', $user?->clinic_id, $user ? (str_contains(get_class($user), 'ClinicStaff') ? 'staff' : 'patient') : null, $user?->id, 'success');

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? 'Logged out successfully.' : 'تم تسجيل الخروج بنجاح.',
        ];
    }

    private function logAuthEvent(string $action, ?int $clinicId, ?string $role, ?int $actorId, string $result): void
    {
        try {
            app(\App\Services\ActivityLogService::class)->log($clinicId, $action, "Authentication event: {$role}", null, $role, $actorId, $result, ['role' => $role]);
        } catch (\Throwable) {
            // Authentication must remain available when audit storage is unavailable.
        }
    }

    /**
     * Legacy Staff Login with Email and Password.
     *
     * @return array<string, mixed>
     */
    public function legacyStaffLogin(string $email, string $password): array
    {
        return $this->withLoginLockout($email, fn () => $this->attemptLegacyStaffLogin($email, $password));
    }

    protected function attemptLegacyStaffLogin(string $email, string $password): array
    {
        // Runs before any clinic is known; the email itself identifies the account.
        $staff = ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('email', $email)
            ->first();

        if (! $staff || ! $this->verifyPassword($password, $staff->password)) {
            return $this->errorResponse(
                'INVALID_CREDENTIALS',
                'بيانات الدخول غير صحيحة.',
                'Invalid login credentials.',
                401
            );
        }

        if (! $staff->is_active) {
            return $this->errorResponse(
                'ACCOUNT_DISABLED',
                'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
                'Sorry, this account is currently disabled by administration.',
                403
            );
        }

        // A platform-blocked phone must not re-authenticate through the legacy path.
        if ($this->isPhoneBlocked((string) $staff->phone)) {
            return $this->errorResponse(
                'PHONE_BLOCKED',
                'تعذر تسجيل الدخول بهذا الرقم. يرجى التواصل مع الدعم.',
                'This phone number is blocked.',
                403
            );
        }

        $clinic = Clinic::find($staff->clinic_id);
        $isSelfServiceRecoverable = $clinic
            && ! \App\Support\ClinicSuspension::isStoppedByAdmin($clinic)
            && ($clinic->isTrial() || $clinic->isAwaitingKycActivation() || $clinic->subscription_suspended_at !== null)
            // Only a doctor gets into a stopped clinic (to renew it); every other account stays out.
            && $staff->staff_type === 'doctor';

        if ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved'
            && (! $clinic || (! $clinic->isTrial() && ! $clinic->isAwaitingKycActivation()))) {
            return $this->errorResponse(
                'DOCTOR_KYC_REQUIRED',
                'لا يمكن للطبيب استخدام التطبيق قبل اعتماد ترخيص مزاولة المهنة.',
                'Doctor license verification is required.',
                403
            );
        }

        if (! $clinic || ($clinic->status !== 'active' && ! $isSelfServiceRecoverable)) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }

        $tokenContext = $this->resolveStaffTokenContext($staff, $clinic);
        $tokenName = 'staff_token_'.$staff->id;
        $mustChangePassword = (bool) $staff->must_change_password;
        // Legacy tokens must expire like every other staff token; no eternal access.
        $expiresAt = $mustChangePassword ? now()->addHour() : now()->addDays(30);
        $token = $staff->createToken($tokenName, $tokenContext['abilities'], $expiresAt)->plainTextToken;

        return [
            'success' => true,
            'status_code' => 200,
            'message' => $mustChangePassword
                ? (self::isEnglish() ? 'Please change your temporary password to continue.' : 'يرجى تغيير كلمة المرور المؤقتة للمتابعة.')
                : (self::isEnglish() ? 'Login successful.' : 'تم تسجيل الدخول بنجاح.'),
            'token' => $token,
            'staff' => $staff,
            'must_change_password' => $mustChangePassword,
        ];
    }

    /**
     * Change password for an authenticated user (enforces first-login password change for staff).
     *
     * @return array<string, mixed>
     */
    public function changePassword($user, string $currentPassword, string $newPassword): array
    {
        if (! $user) {
            return $this->errorResponse(
                'AUTHENTICATION_REQUIRED',
                'يرجى تسجيل الدخول للمتابعة.',
                'Authentication required.',
                401
            );
        }

        if (! $this->verifyPassword($currentPassword, $user->password)) {
            return $this->errorResponse(
                'INVALID_CURRENT_PASSWORD',
                'كلمة المرور الحالية غير صحيحة.',
                'Current password is incorrect.',
                422,
                ['errors' => ['current_password' => [self::isEnglish() ? 'Current password is incorrect.' : 'كلمة المرور الحالية غير صحيحة.']]]
            );
        }

        if ($this->verifyPassword($newPassword, $user->password)) {
            return $this->errorResponse(
                'PASSWORD_REUSE_NOT_ALLOWED',
                'يجب اختيار كلمة مرور جديدة مختلفة عن كلمة المرور الحالية/المؤقتة.',
                'The new password must differ from your current/temporary password.',
                422,
                ['errors' => ['password' => [self::isEnglish() ? 'The new password must differ from your current password.' : 'يجب اختيار كلمة مرور جديدة مختلفة عن كلمة المرور الحالية.']]]
            );
        }

        $hashedPassword = Hash::make($newPassword);

        if ($user instanceof ClinicStaff || $user instanceof \App\Models\ClinicStaff) {
            $clinic = Clinic::find($user->clinic_id);
            if (! $clinic || $clinic->status !== 'active') {
                return $this->errorResponse(
                    'CLINIC_INACTIVE',
                    'العيادة المحددة غير موجودة أو معطلة حالياً.',
                    'Specified clinic does not exist or is inactive.',
                    422
                );
            }

            if (! $user->is_active) {
                return $this->errorResponse(
                    'ACCOUNT_DISABLED',
                    'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
                    'Sorry, this account is currently disabled by administration.',
                    403
                );
            }

            $freshStaff = DB::transaction(function () use ($user, $hashedPassword) {
                $user->update([
                    'password' => $hashedPassword,
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                ]);

                // Revoke all temporary or previous tokens before issuing full-privilege credentials
                $user->tokens()->delete();

                return $user->fresh();
            });

            $tokenContext = $this->resolveStaffTokenContext($freshStaff, $clinic);
            $token = $freshStaff->createToken('staff_token_'.$freshStaff->id, $tokenContext['abilities'], now()->addDays(30))->plainTextToken;

            $this->logAuthEvent('auth.password.changed', (int) $clinic->id, 'staff', (int) $freshStaff->id, 'success');

            return [
                'success' => true,
                'status_code' => 200,
                'message' => self::isEnglish() ? 'Password changed successfully.' : 'تم تغيير كلمة المرور بنجاح.',
                'guard' => 'staff',
                'token' => $token,
                'user' => $freshStaff,
                'clinic_id' => (int) $clinic->id,
                'must_change_password' => false,
                'enabled_feature_ids' => $tokenContext['enabled_feature_ids'],
            ];
        }

        // Patient or PatientGlobalProfile password change
        $isGlobal = ($user instanceof PatientGlobalProfile) || ($user instanceof \App\Models\PatientGlobalProfile);
        if ($isGlobal || $user instanceof Patient || $user instanceof \App\Models\Patient) {
            DB::transaction(function () use ($user, $hashedPassword, $isGlobal) {
                $user->update(['password' => $hashedPassword]);

                if ($isGlobal) {
                    Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $user->id)->update(['password' => $hashedPassword]);
                    foreach (Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $user->id)->get() as $p) {
                        $p->tokens()->delete();
                    }
                } elseif (! empty($user->global_profile_id)) {
                    PatientGlobalProfile::whereKey($user->global_profile_id)->update(['password' => $hashedPassword]);
                    Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $user->global_profile_id)->update(['password' => $hashedPassword]);
                    // The new password applies everywhere, so every other sign-in ends too:
                    // the shared profile and this patient's files at other clinics.
                    PatientGlobalProfile::whereKey($user->global_profile_id)->first()?->tokens()->delete();
                    foreach (Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $user->global_profile_id)->whereKeyNot($user->getKey())->get() as $p) {
                        $p->tokens()->delete();
                    }
                }

                $user->tokens()->delete();
            });

            $globalProfileId = $isGlobal ? (int) $user->getKey() : (int) ($user->global_profile_id ?? 0);
            if ($globalProfileId > 0) {
                $this->applyPatientPasswordInEveryClinicDatabase($globalProfileId, $hashedPassword);
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => self::isEnglish() ? 'Password changed successfully.' : 'تم تغيير كلمة المرور بنجاح.',
            ];
        }

        return $this->errorResponse(
            'UNSUPPORTED_ACCOUNT_TYPE',
            'نوع الحساب غير مدعوم لتغيير كلمة المرور.',
            'Unsupported account type for password change.',
            403
        );
    }

    /**
     * With a database per clinic, the patient's files (and their sign-ins) at other clinics live in
     * other databases: give them the new password and end their sign-ins there too.
     */
    private function applyPatientPasswordInEveryClinicDatabase(int $globalProfileId, string $hashedPassword): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        if (! $tenantManager->isMultiDatabaseEnabled()) {
            return; // one shared database: already done above
        }

        $tenantManager->forEachDatabase(function () use ($globalProfileId, $hashedPassword): void {
            $files = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('global_profile_id', $globalProfileId)->get();
            foreach ($files as $file) {
                $file->forceFill(['password' => $hashedPassword])->saveQuietly();
                $file->tokens()->delete();
            }
        });
    }

    /**
     * Legacy Patient OTP Request.
     *
     * @return array<string, mixed>
     */
    public function legacyRequestOtp(string $phone, string $channel = 'whatsapp', ?int $clinicId = null): array
    {
        if (! $clinicId) {
            return $this->errorResponse(
                'MISSING_CLINIC_ID',
                'معرف العيادة مطلوب لإرسال كود التحقق.',
                'Clinic ID is required to send verification code.',
                422
            );
        }

        $clinic = Clinic::find($clinicId);
        if (! $clinic || $clinic->status !== 'active' || $clinic->isHiddenFromPatients()) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }

        $phone = self::normalizePhone($phone);
        if ($this->isPhoneBlocked($phone)) {
            return $this->errorResponse('PHONE_BLOCKED', __('تعذر تسجيل الدخول بهذا الرقم. يرجى التواصل مع الدعم.'), 'This phone number is blocked.', 403);
        }
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $lockKey = "otp_gen_lock_{$phone}_{$clinicId}_registration_none";
        $lock = Cache::lock($lockKey, $this->getOtpLockSeconds());

        // Universal atomic owner-safe lock
        if (! $lock->get()) {
            return $this->errorResponse(
                'OTP_IN_PROGRESS',
                'جاري معالجة طلب كود سابق، يرجى الانتظار بضع ثوانٍ.',
                'A previous code request is in progress, please wait a few seconds.',
                429
            );
        }

        try {
            // Security Rule 1: Max 5 OTP requests per phone per hour scoped to clinic
            $pastHourCount = PatientOtp::where('phone', $phone)
                ->where('purpose', 'registration')
                ->where('clinic_id', $clinicId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($pastHourCount >= 5) {
                return $this->errorResponse(
                    'MAX_OTP_ATTEMPTS',
                    'تجاوزت الحد الأقصى لمحاولات إرسال كود التحقق (5 محاولات في الساعة). يرجى المحاولة لاحقاً.',
                    'Maximum OTP requests exceeded (5 per hour). Please try again later.',
                    429
                );
            }

            // Security Rule 2: 60 seconds resend lock check scoped to clinic
            $recentOtp = PatientOtp::where('phone', $phone)
                ->where('purpose', 'registration')
                ->where('clinic_id', $clinicId)
                ->where('created_at', '>=', now()->subSeconds(60))
                ->first();

            if ($recentOtp) {
                $secondsRemaining = 60 - now()->diffInSeconds($recentOtp->created_at);

                return $this->errorResponse(
                    'OTP_COOLDOWN',
                    'يرجى الانتظار 60 ثانية قبل طلب كود جديد.',
                    'Please wait 60 seconds before requesting a new code.',
                    429,
                    ['resend_available_in_seconds' => max(1, $secondsRemaining)]
                );
            }

            // Generate 6-digit cryptographically secure random code
            $otpCode = $this->generateOtpCode();

            // Store OTP in database with 10 minutes expiry using real columns and hashed code
            $activeOtp = PatientOtp::create([
                'clinic_id' => $clinicId,
                'phone' => $phone,
                'code' => Hash::make($otpCode),
                'purpose' => 'registration',
                'expires_at' => now()->addMinutes(max(1, (int) config('auth.otp_ttl_minutes', 5))),
                'is_used' => false,
            ]);

            // Send OTP code via the sender service outside transaction
            $sent = false;
            if ($this->otpSenderService) {
                try {
                    $sent = $this->otpSenderService->send($phone, $otpCode, $channel);
                } catch (\Throwable $e) {
                    $sent = false;
                }
            } else {
                $sender = app(\Modules\Auth\Services\OtpSenderService::class);
                try {
                    $sent = $sender->send($phone, $otpCode, $channel);
                } catch (\Throwable $e) {
                    $sent = false;
                }
            }

            if (! $sent) {
                $activeOtp->update(['is_used' => true]);

                return $this->errorResponse(
                    'SMS_SEND_FAILED',
                    'عذراً، فشل إرسال كود التحقق. يرجى المحاولة مرة أخرى.',
                    'Failed to send verification code. Please try again.',
                    500
                );
            }

            // Debug OTP: only in the automated testing environment; never expose it in local, staging, QA, demo, or production.
            $showDebugCode = app()->environment('testing');

            return [
                'success' => true,
                'status_code' => 200,
                'message' => self::isEnglish() ? 'Verification code sent successfully.' : 'تم إرسال كود التحقق بنجاح.',
                'otp_debug_code' => $showDebugCode ? $otpCode : null,
            ];
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Legacy Patient OTP Verification.
     *
     * @return array<string, mixed>
     */
    public function legacyVerifyOtp(string $phone, string $otpCode, int $clinicId): array
    {
        $clinic = Clinic::find($clinicId);
        if (! $clinic || $clinic->status !== 'active' || $clinic->isHiddenFromPatients()) {
            return $this->errorResponse(
                'CLINIC_INACTIVE',
                'العيادة المحددة غير موجودة أو معطلة حالياً.',
                'Specified clinic does not exist or is inactive.',
                422
            );
        }

        $phone = self::normalizePhone($phone);
        if ($this->isPhoneBlocked($phone)) {
            return $this->errorResponse('PHONE_BLOCKED', __('تعذر تسجيل الدخول بهذا الرقم. يرجى التواصل مع الدعم.'), 'This phone number is blocked.', 403);
        }
        if ($phoneError = $this->guardValidPhone($phone)) {
            return $phoneError;
        }
        $otpCode = trim($otpCode);

        // Find active OTP with tenancy isolation: constrained by clinic_id before latest()
        $activeOtp = PatientOtp::where('phone', $phone)
            ->where('purpose', 'registration')
            ->where('clinic_id', $clinicId)
            ->where('expires_at', '>', now())
            ->where('is_used', false)
            ->latest()
            ->first();

        if (! $activeOtp) {
            $otherOtp = PatientOtp::where('phone', $phone)
                ->where('purpose', 'registration')
                ->where('expires_at', '>', now())
                ->where('is_used', false)
                ->latest()
                ->first();

            if ($otherOtp) {
                return $this->errorResponse(
                    'OTP_CLINIC_MISMATCH',
                    'كود التحقق غير مخصص لهذه العيادة.',
                    'Verification code is not intended for this clinic.',
                    403
                );
            }

            return $this->errorResponse(
                'INVALID_OTP',
                'كود التحقق غير صحيح أو منتهي الصلاحية.',
                'Invalid or expired verification code.',
                400
            );
        }

        $attemptsKey = "otp_attempts_legacy_".(int) $activeOtp->clinic_id."_{$activeOtp->id}";
        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= 3) {
            PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

            return $this->errorResponse(
                'MAX_OTP_ATTEMPTS',
                'تم تجاوز الحد الأقصى للمحاولات الخاطئة. تم إبطال الكود، يرجى طلب كود جديد.',
                'Maximum incorrect attempts exceeded. Code invalidated, please request a new code.',
                429
            );
        }

        $codeMatches = $this->verifyOtpCode($otpCode, $activeOtp->code);

        if (! $codeMatches) {
            Cache::add($attemptsKey, 0, $activeOtp->expires_at);
            $newAttempts = (int) Cache::increment($attemptsKey);

            if ($newAttempts >= 3) {
                PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update(['is_used' => true]);

                return $this->errorResponse(
                    'MAX_OTP_ATTEMPTS',
                    'تم تجاوز الحد الأقصى للمحاولات الخاطئة (3 محاولات). تم إبطال الكود، يرجى طلب كود جديد.',
                    'Maximum incorrect attempts exceeded (3 attempts). Code invalidated, please request a new code.',
                    429
                );
            }

            $remaining = max(0, 3 - $newAttempts);

            return $this->errorResponse(
                'INCORRECT_OTP',
                "كود التحقق غير صحيح. متبقي لديك {$remaining} محاولات.",
                "Incorrect verification code. {$remaining} attempts remaining.",
                400
            );
        }

        Cache::forget($attemptsKey);

        return DB::transaction(function () use ($activeOtp, $clinicId, $phone) {
            $updated = PatientOtp::where('id', $activeOtp->id)->where('is_used', false)->update([
                'is_used' => true,
            ]);

            if (! $updated) {
                return $this->errorResponse(
                    'OTP_ALREADY_USED',
                    'كود التحقق تم استخدامه بالفعل أو قيد المعالجة.',
                    'Verification code has already been used or is being processed.',
                    409
                );
            }

            $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->first();

            $isNewRegister = false;

            if (! $patient) {
                $patient = Patient::create([
                    'clinic_id' => $clinicId,
                    'phone' => $phone,
                    'name' => 'مريض جديد',
                    'phone_verified_at' => now(),
                ]);
                $isNewRegister = true;
            } else {
                if (! $patient->phone_verified_at) {
                    $patient->update([
                        'phone_verified_at' => now(),
                    ]);
                }
            }

            $tokenName = 'patient_token_'.$patient->id;
            // Same limits as the normal sign-in: this clinic only, and it expires.
            $token = $patient->createToken($tokenName, ['guard:patient', "clinic:{$clinicId}"], now()->addDays(30))->plainTextToken;

            if ($isNewRegister && $patient instanceof Patient) {
                $this->staffNotificationService->notifyNewPatientJoined($patient, 'registration');
            }

            return [
                'success' => true,
                'status_code' => 200,
                'message' => self::isEnglish() ? 'Login successful.' : 'تم تسجيل الدخول بنجاح.',
                'is_new_register' => $isNewRegister,
                'token' => $token,
                'patient' => $patient,
            ];
        });
    }

    /**
     * Updates locale and theme_mode preferences for an authenticated user/patient/staff.
     *
     * @param  mixed  $user
     * @return array<string, mixed>
     */
    public function updateUserPreferences($user, ?string $locale = null, ?string $themeMode = null): array
    {
        if (! $user) {
            return [
                'success' => false,
                'status_code' => 401,
                'message' => 'Unauthenticated.',
            ];
        }

        $updates = [];
        if ($locale && in_array($locale, ['ar', 'en'], true)) {
            $updates['locale'] = $locale;
        }
        if ($themeMode && in_array($themeMode, ['light', 'dark'], true)) {
            $updates['theme_mode'] = $themeMode;
        }

        if (! empty($updates)) {
            try {
                if (method_exists($user, 'update')) {
                    $user->update($updates);
                }
                if (isset($user->globalProfile) && $user->globalProfile) {
                    $user->globalProfile->update($updates);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to update preferences: '.$e->getMessage());
            }
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => self::isEnglish() ? 'Preferences updated successfully.' : 'تم تحديث التفضيلات بنجاح.',
            'locale' => $user->locale ?? ($user->globalProfile?->locale ?? 'ar'),
            'theme_mode' => $user->theme_mode ?? ($user->globalProfile?->theme_mode ?? 'light'),
        ];
    }
}
