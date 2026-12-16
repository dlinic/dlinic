<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\BlockedPhone;
use App\Models\Clinic;
use App\Services\Mobile\DoctorAdminHubService;
use App\Services\Tenancy\TenantManager;
use App\Support\DoctorAdminAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\Clinic\Models\ClinicStaff;
use Symfony\Component\HttpFoundation\Response;

class EnsureClinicWebAccess
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $clinic = $this->tenantManager->getTenant();
        if (! $clinic instanceof Clinic) {
            abort(404);
        }

        $staff = auth('clinic_web')->user();

        if (! $staff instanceof ClinicStaff) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('يجب تسجيل الدخول للمتابعة.'),
                ], 401);
            }

            return redirect()->guest(route('clinic.login'));
        }

        if ((int) $staff->clinic_id !== (int) $clinic->id) {
            \App\Support\ClinicWebApiToken::revoke($request);
            auth('clinic_web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('غير مصرح بالوصول إلى بيانات هذه العيادة.'),
                ], 403);
            }

            abort(403, __('غير مصرح بالوصول إلى بيانات هذه العيادة.'));
        }

        if (! $staff->is_active) {
            \App\Support\ClinicWebApiToken::revoke($request);
            auth('clinic_web')->logout();
            abort(403, __('حساب الموظف غير نشط.'));
        }

        if (BlockedPhone::isBlocked((string) $staff->phone)) {
            \App\Support\ClinicWebApiToken::revoke($request);
            auth('clinic_web')->logout();
            abort(403, __('تعذر استخدام النظام بهذا الرقم. يرجى التواصل مع الدعم.'));
        }

        if ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved') {
            \App\Support\ClinicWebApiToken::revoke($request);
            auth('clinic_web')->logout();
            abort(403, __('لا يمكن للطبيب استخدام لوحة العيادة قبل اعتماد ترخيص مزاولة المهنة.'));
        }

        if ((bool) $staff->must_change_password && ! $request->routeIs('clinic.password.force*', 'clinic.logout', 'clinic.locale')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'PASSWORD_CHANGE_REQUIRED',
                    'message' => __('يجب تغيير كلمة المرور المؤقتة قبل المتابعة.'),
                ], 403);
            }

            return redirect()->route('clinic.password.force');
        }

        // Synchronize active staff/session context so existing services work without modification
        auth()->shouldUse('clinic_web');
        auth('staff')->setUser($staff);
        $this->tenantManager->setTenant($clinic);

        if ($request->hasSession()) {
            $sessionData = ['active_clinic_id' => $clinic->id];
            if ($staff->staff_type === 'doctor') {
                $sessionData['active_doctor_id'] = $staff->id;
            } else {
                $sessionData['active_staff_id'] = $staff->id;
            }
            $request->session()->put($sessionData);

            if (empty($request->session()->get('clinic_web_api_token'))) {
                try {
                    $plainToken = $staff->createToken('clinic-web-session', [
                        'guard:clinic_staff',
                        'clinic:'.$clinic->id,
                    ])->plainTextToken;
                    $request->session()->put('clinic_web_api_token', $plainToken);
                } catch (\Throwable) {
                    // Ignore if token issuance is unavailable in lightweight contexts
                }
            }
        }

        if ($staff->staff_type === 'doctor') {
            app(DoctorAdminHubService::class)->setActiveDoctorContext($clinic, $staff);
        }

        View::share('currentStaff', $staff);
        View::share('currentClinic', $clinic);
        View::share('clinic', $clinic);

        $routeName = $request->route()?->getName();
        if (! DoctorAdminAccess::allows($staff, $routeName)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('غير مصرح: ليس لديك الصلاحية المطلوبة لفتح هذه الصفحة.'),
                ], 403);
            }

            abort(403, __('غير مصرح: ليس لديك الصلاحية المطلوبة لفتح هذه الصفحة.'));
        }

        return $next($request);
    }
}
