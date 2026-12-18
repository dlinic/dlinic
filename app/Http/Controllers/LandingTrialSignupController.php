<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Services\LandingPageService;
use App\Services\Mobile\MobileBrowserSession;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Auth\Models\BlockedPhone;
use Modules\Auth\Services\OtpSenderService;
use Modules\Clinic\Models\Specialty;
use Modules\Clinic\Services\ClinicService;
use Modules\Clinic\Services\SpecialtyService;

class LandingTrialSignupController extends Controller
{
    public const OTP_CACHE_PREFIX = 'landing_trial_otp:';

    public const OTP_MAX_VERIFY_ATTEMPTS = 5;

    public function __construct(
        private readonly LandingPageService $landingPageService,
        private readonly ClinicService $clinicService,
        private readonly OtpSenderService $otpSenderService,
    ) {}

    public function show(Request $request): View
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        $settings = $this->landingPageService->getSettings();
        $specialties = app(SpecialtyService::class)->getAllActive();

        return view('landing.join', [
            'settings' => $settings,
            'specialties' => $specialties,
            'locale' => $locale,
            'isAr' => $locale === 'ar',
        ]);
    }

    /**
     * Send a phone verification OTP before any trial clinic can be provisioned.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        // Silent honeypot for bots
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json([
                'success' => true,
                'message' => __('تم إرسال رمز التحقق بنجاح.'),
            ]);
        }

        $rawPhone = (string) $request->input('doctor_phone', '');
        $phone = PhoneNormalizer::normalize($rawPhone);

        if ($phone === '' || ! preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_PHONE',
                'message' => __('يرجى إدخال رقم موبايل صحيح.'),
            ], 422);
        }

        if (BlockedPhone::isBlocked($phone)) {
            return response()->json([
                'success' => false,
                'code' => 'PHONE_BLOCKED',
                'message' => __('تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.'),
            ], 403);
        }

        $phoneRateKey = 'landing_trial_otp_phone:'.sha1($phone);
        $ipRateKey = 'landing_trial_otp_ip:'.sha1((string) $request->ip());

        if (RateLimiter::tooManyAttempts($phoneRateKey, 5) || RateLimiter::tooManyAttempts($ipRateKey, 10)) {
            $seconds = max(RateLimiter::availableIn($phoneRateKey), RateLimiter::availableIn($ipRateKey));

            return response()->json([
                'success' => false,
                'code' => 'TOO_MANY_ATTEMPTS',
                'message' => __('تم تجاوز الحد المسموح لمحاولات إرسال الرمز. يرجى المحاولة بعد :seconds ثانية.', ['seconds' => $seconds]),
            ], 429);
        }

        if (Clinic::query()->where('doctor_phone', $phone)->exists()) {
            return response()->json([
                'success' => false,
                'code' => 'PHONE_TAKEN',
                'message' => __('رقم الموبايل مسجل بالفعل لعيادة أخرى على المنصة.'),
            ], 422);
        }

        // A number whose earlier free trial ended and was deleted cannot start another one.
        if (\App\Models\TrialPhoneBlock::isBlocked($phone)) {
            return response()->json([
                'success' => false,
                'code' => 'TRIAL_ALREADY_USED',
                'message' => __('هذا الرقم استخدم التجربة المجانية من قبل. للاشتراك في المنصة تواصل معنا وسنساعدك.'),
            ], 422);
        }

        RateLimiter::hit($phoneRateKey, 900);
        RateLimiter::hit($ipRateKey, 900);

        $code = $this->generateOtpCode();
        $ttlMinutes = max(1, (int) config('auth.otp_ttl_minutes', 5));

        Cache::put(self::OTP_CACHE_PREFIX.$phone, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes)->timestamp,
        ], now()->addMinutes($ttlMinutes));

        $dispatched = $this->otpSenderService->send($phone, $code, 'sms');
        if (! $dispatched) {
            $dispatched = $this->otpSenderService->send($phone, $code, 'whatsapp');
        }

        if (! $dispatched) {
            Cache::forget(self::OTP_CACHE_PREFIX.$phone);

            return response()->json([
                'success' => false,
                'code' => 'OTP_DISPATCH_FAILED',
                'message' => __('تعذر إرسال رمز التحقق حالياً، يرجى المحاولة بعد قليل.'),
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => __('تم إرسال رمز التحقق المكون من 6 أرقام إلى رقم موبايلك بنجاح.'),
        ]);
    }

    /**
     * Verify OTP and create a self-service 7-day trial workspace clinic.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        // Silent honeypot for bots (creates nothing)
        if (trim((string) $request->input('website', '')) !== '') {
            return $request->expectsJson()
                ? response()->json(['success' => true])
                : redirect()->route('landing.join');
        }

        $rawPhone = (string) $request->input('doctor_phone', '');
        $phone = PhoneNormalizer::normalize($rawPhone);
        $request->merge(['doctor_phone' => $phone]);

        if ($phone !== '' && BlockedPhone::isBlocked($phone)) {
            $blockedMsg = __('تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.');
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'code' => 'PHONE_BLOCKED',
                    'message' => $blockedMsg,
                ], 403);
            }

            return back()
                ->withErrors(['doctor_phone' => $blockedMsg])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        $ipRateKey = 'landing_trial_submit_ip:'.sha1((string) $request->ip());
        $phoneRateKey = 'landing_trial_submit_phone:'.sha1($phone);
        if (RateLimiter::tooManyAttempts($ipRateKey, 10) || RateLimiter::tooManyAttempts($phoneRateKey, 5)) {
            $msg = __('تم تجاوز الحد المسموح لمحاولات التسجيل. يرجى المحاولة لاحقاً.');
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'code' => 'TOO_MANY_ATTEMPTS', 'message' => $msg], 429);
            }

            return back()->withErrors(['otp_code' => $msg])->withInput($request->except(['password', 'password_confirmation']));
        }
        RateLimiter::hit($ipRateKey, 900);
        RateLimiter::hit($phoneRateKey, 900);

        $validated = $request->validate([
            'doctor_name' => ['required', 'string', 'min:2', 'max:255'],
            'doctor_phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/', Rule::unique(Clinic::class, 'doctor_phone'),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (\App\Models\TrialPhoneBlock::isBlocked((string) $value)) {
                        $fail(__('هذا الرقم استخدم التجربة المجانية من قبل. للاشتراك في المنصة تواصل معنا وسنساعدك.'));
                    }
                }],
            'doctor_email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'specialty_id' => ['required', Rule::exists(Specialty::class, 'id')],
            'otp_code' => ['required', 'string', 'size:6'],
        ], [
            'doctor_name.required' => __('اسم الطبيب إجباري.'),
            'doctor_phone.required' => __('رقم الموبايل إجباري.'),
            'doctor_phone.regex' => __('صيغة رقم الموبايل غير صحيحة.'),
            'doctor_phone.unique' => __('رقم الموبايل مسجل بالفعل لعيادة أخرى على المنصة.'),
            'doctor_email.required' => __('البريد الإلكتروني إجباري.'),
            'doctor_email.email' => __('يرجى إدخال بريد إلكتروني صحيح.'),
            'password.required' => __('كلمة المرور إجبارية.'),
            'password.min' => __('كلمة المرور يجب ألا تقل عن 8 أحرف.'),
            'password.confirmed' => __('تأكيد كلمة المرور غير مطابق.'),
            'name.required' => __('اسم العيادة إجباري.'),
            'specialty_id.required' => __('يرجى اختيار التخصص الطبي.'),
            'otp_code.required' => __('يرجى إدخال كود التأكيد المرسل على موبايلك.'),
            'otp_code.size' => __('كود التأكيد يجب أن يكون مكوناً من 6 أرقام.'),
        ]);

        // Strictly verify OTP BEFORE creating any clinic or doctor record
        $cacheKey = self::OTP_CACHE_PREFIX.$phone;
        $otpRecord = Cache::get($cacheKey);
        if (! is_array($otpRecord) || empty($otpRecord['hash']) || now()->timestamp > (int) ($otpRecord['expires_at'] ?? 0)) {
            $errMsg = __('كود التأكيد غير موجود أو انتهت صلاحيته. يرجى طلب كود جديد.');

            return $request->expectsJson()
                ? response()->json(['success' => false, 'code' => 'OTP_EXPIRED', 'message' => $errMsg], 422)
                : back()->withErrors(['otp_code' => $errMsg])->withInput($request->except(['password', 'password_confirmation']));
        }

        $attempts = (int) ($otpRecord['attempts'] ?? 0);
        if ($attempts >= self::OTP_MAX_VERIFY_ATTEMPTS) {
            Cache::forget($cacheKey);
            $errMsg = __('تم تجاوز عدد محاولات إدخال الكود. يرجى طلب كود جديد.');

            return $request->expectsJson()
                ? response()->json(['success' => false, 'code' => 'OTP_LOCKED', 'message' => $errMsg], 429)
                : back()->withErrors(['otp_code' => $errMsg])->withInput($request->except(['password', 'password_confirmation']));
        }

        if (! Hash::check(trim($validated['otp_code']), (string) $otpRecord['hash'])) {
            $otpRecord['attempts'] = $attempts + 1;
            $remainingTtl = max(30, ((int) $otpRecord['expires_at']) - now()->timestamp);
            Cache::put($cacheKey, $otpRecord, $remainingTtl);
            $errMsg = __('كود التأكيد غير صحيح. يرجى المحاولة مرة أخرى.');

            return $request->expectsJson()
                ? response()->json(['success' => false, 'code' => 'OTP_INVALID', 'message' => $errMsg], 422)
                : back()->withErrors(['otp_code' => $errMsg])->withInput($request->except(['password', 'password_confirmation']));
        }

        // Consume OTP atomically before provisioning
        Cache::forget($cacheKey);

        $created = $this->clinicService->createSelfServiceTrialClinic([
            'doctor_name' => $validated['doctor_name'],
            'doctor_phone' => $phone,
            'doctor_email' => $validated['doctor_email'],
            'password' => $validated['password'],
            'name' => $validated['name'],
            'specialty_id' => (int) $validated['specialty_id'],
        ]);

        /** @var Clinic $clinic */
        $clinic = $created['clinic'];
        $doctor = $created['doctor'];

        // Bridge a clinic-scoped revocable Sanctum token into the browser session so the doctor
        // can enter their trial clinic dashboard immediately after signup.
        $tokenResult = $doctor->createToken(
            'landing_trial_session_'.$doctor->id,
            ['clinic:'.$clinic->id, 'role:doctor'],
            now()->addDays(7)
        );
        // New session id for the signed-in doctor (no session fixation from the signup page).
        $request->session()->regenerate();
        auth('staff')->setUser($doctor);
        session([
            'active_clinic_id' => $clinic->id,
            'active_doctor_id' => $doctor->id,
            MobileBrowserSession::GUARD_KEY => 'staff',
            MobileBrowserSession::TOKEN_ID_KEY => $tokenResult->accessToken->getKey(),
            MobileBrowserSession::CLINIC_ID_KEY => $clinic->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'clinic_id' => $clinic->id,
                'workspace_code' => $clinic->workspace_short_code,
                'trial_ends_at' => $clinic->trial_ends_at?->toDateString(),
                'redirect_url' => route('mobile.doctor-admin.dashboard'),
            ], 201);
        }

        return redirect()
            ->route('landing.join')
            ->with('trial_created', [
                'clinic_name' => $clinic->name,
                'doctor_name' => $clinic->doctor_name,
                'workspace_code' => $clinic->workspace_short_code,
                'trial_ends_at' => $clinic->trial_ends_at?->format('Y-m-d'),
                'dashboard_url' => route('mobile.doctor-admin.dashboard'),
                'subscription_url' => route('mobile.doctor-admin.subscription'),
            ]);
    }

    private function generateOtpCode(): string
    {
        if ((in_array(app()->environment(), ['local', 'testing'], true) || config('auth.otp_test_code_on_live'))
            && preg_match('/^[0-9]{6}$/', trim((string) config('auth.otp_test_code', '')))) {
            return trim((string) config('auth.otp_test_code'));
        }

        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function resolveLocale(Request $request): string
    {
        $queryLang = $request->query('lang');
        if (in_array($queryLang, ['ar', 'en'], true)) {
            session(['landing_locale' => $queryLang]);
            cookie()->queue('landing_locale', $queryLang, 60 * 24 * 365);

            return $queryLang;
        }

        $sessionLang = session('landing_locale') ?? $request->cookie('landing_locale');

        return in_array($sessionLang, ['ar', 'en'], true) ? $sessionLang : 'ar';
    }
}
