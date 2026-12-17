<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Models\BlockedPhone;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Services\Tenancy\TenantManager;
use App\Support\ClinicWebApiToken;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    public function index(): RedirectResponse
    {
        if (auth('clinic_web')->check()) {
            return redirect()->route('clinic.dashboard');
        }

        return redirect()->route('clinic.login');
    }

    public function showLogin(): View|RedirectResponse
    {
        if (auth('clinic_web')->check()) {
            return redirect()->route('clinic.dashboard');
        }

        $clinic = $this->tenantManager->getTenant();
        abort_unless($clinic instanceof Clinic, 404);

        return view('clinic.auth.login', [
            'clinic' => $clinic,
            'currentClinic' => $clinic,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $clinic = $this->tenantManager->getTenant();
        abort_unless($clinic instanceof Clinic, 404);

        $validated = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'login.required' => __('يرجى إدخال رقم الهاتف أو البريد الإلكتروني.'),
            'password.required' => __('يرجى إدخال كلمة المرور.'),
        ]);

        $rawLogin = trim($validated['login']);
        $normalizedPhone = PhoneNormalizer::normalize($rawLogin);

        // Five wrong passwords lock this account's sign-in for 15 minutes (app and web alike).
        $lockAccount = \App\Support\LoginLockout::account($rawLogin);
        if (\App\Support\LoginLockout::secondsLeft($lockAccount) > 0) {
            return back()
                ->withErrors(['login' => app()->getLocale() === 'en'
                    ? \App\Support\LoginLockout::messageEn($lockAccount)
                    : \App\Support\LoginLockout::messageAr($lockAccount)])
                ->withInput($request->only('login', 'remember'));
        }

        $staff = ClinicStaff::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where(function ($query) use ($rawLogin, $normalizedPhone): void {
                $query->where('email', $rawLogin)
                    ->orWhere('phone', $rawLogin);
                if ($normalizedPhone !== '') {
                    $query->orWhere('phone', $normalizedPhone);
                }
            })
            ->first();

        if (! $staff || ! Hash::check($validated['password'], (string) $staff->password)) {
            \App\Support\LoginLockout::failed($lockAccount);

            return back()
                ->withErrors(['login' => __('بيانات الدخول غير صحيحة لهذه العيادة.')])
                ->withInput($request->only('login', 'remember'));
        }

        if (! $staff->is_active) {
            return back()
                ->withErrors(['login' => __('عذراً، هذا الحساب معطل حالياً من قِبل إدارة العيادة.')])
                ->withInput($request->only('login'));
        }

        if (BlockedPhone::isBlocked((string) $staff->phone)) {
            return back()
                ->withErrors(['login' => __('تعذر تسجيل الدخول بهذا الرقم. يرجى التواصل مع الدعم.')])
                ->withInput($request->only('login'));
        }

        if ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved') {
            return back()
                ->withErrors(['login' => __('لا يمكن للطبيب تسجيل الدخول قبل اعتماد ترخيص مزاولة المهنة.')])
                ->withInput($request->only('login'));
        }

        // Signing in again on the same browser replaces the old session token instead of piling up.
        ClinicWebApiToken::revoke($request);
        \App\Support\LoginLockout::clear($lockAccount);
        auth('clinic_web')->login($staff, $request->boolean('remember'));
        $request->session()->regenerate();

        try {
            $staff->forceFill(['last_login_at' => now()])->saveQuietly();
        } catch (\Throwable) {
        }

        $sessionPayload = ['active_clinic_id' => $clinic->id];
        if ($staff->staff_type === 'doctor') {
            $sessionPayload['active_doctor_id'] = $staff->id;
            $sessionPayload['active_staff_id'] = null;
        } else {
            $sessionPayload['active_staff_id'] = $staff->id;
            $sessionPayload['active_doctor_id'] = null;
        }
        $request->session()->put($sessionPayload);

        try {
            $plainToken = $staff->createToken('clinic-web-session', [
                'guard:clinic_staff',
                'clinic:'.$clinic->id,
            ])->plainTextToken;
            $request->session()->put('clinic_web_api_token', $plainToken);
        } catch (\Throwable) {
        }

        if ((bool) $staff->must_change_password) {
            return redirect()->route('clinic.password.force')
                ->with('warning', __('يرجى تغيير كلمة المرور المؤقتة للمتابعة.'));
        }

        return redirect()->intended(route('clinic.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        ClinicWebApiToken::revoke($request);
        auth('clinic_web')->logout();
        if ($request->hasSession()) {
            $request->session()->forget([
                'clinic_web_api_token',
                'active_clinic_id',
                'active_doctor_id',
                'active_staff_id',
            ]);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('clinic.login')->with('status', __('تم تسجيل الخروج بنجاح.'));
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        if (in_array($locale, ['ar', 'en'], true) && $request->hasSession()) {
            $request->session()->put('clinic_web_locale', $locale);
        }

        return back();
    }

    public function showForcePasswordChange(): View|RedirectResponse
    {
        $staff = auth('clinic_web')->user();
        if (! $staff instanceof ClinicStaff) {
            return redirect()->route('clinic.login');
        }

        if (! $staff->must_change_password) {
            return redirect()->route('clinic.dashboard');
        }

        return view('clinic.auth.force-change-password', [
            'staff' => $staff,
        ]);
    }

    public function updateForcePasswordChange(Request $request): RedirectResponse
    {
        $staff = auth('clinic_web')->user();
        abort_unless($staff instanceof ClinicStaff, 401);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => __('يرجى إدخال كلمة المرور المؤقتة الحالية.'),
            'password.required' => __('يرجى إدخال كلمة المرور الجديدة.'),
            'password.min' => __('كلمة المرور الجديدة يجب أن لا تقل عن 8 أحرف.'),
            'password.confirmed' => __('تأكيد كلمة المرور غير مطابق.'),
            'password.different' => __('كلمة المرور الجديدة يجب أن تختلف عن كلمة المرور المؤقتة.'),
        ]);

        if (! Hash::check($validated['current_password'], (string) $staff->password)) {
            return back()->withErrors(['current_password' => __('كلمة المرور الحالية غير صحيحة.')]);
        }

        $staff->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        return redirect()->route('clinic.dashboard')->with('status', __('تم تحديث كلمة المرور بنجاح.'));
    }
}
