<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Models\PersonalAccessToken;
use App\Services\Mobile\MobileBrowserSession;
use App\Services\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces 7-day trial mode restrictions across web and API mutating routes.
 *
 * Read requests (GET/HEAD/OPTIONS) remain open so the doctor can preview all features.
 * Mutating requests (POST/PUT/PATCH/DELETE) are blocked unless explicitly listed in
 * config/trial.php (auth, device tokens, notification reads, telemetry, subscription & KYC,
 * and basic clinic preparation: branches, working schedules, services/pricing, profile).
 */
class EnforceTrialRestrictions
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Central admin, public landing/join, health checks and read-only HTTP verbs are never blocked here.
        if (in_array(strtoupper($request->getMethod()), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if ($request->is('admin*') || $request->routeIs('admin.*')
            || $request->is('up') || $request->is('health*')
            || $request->is('join*') || $request->is('landing*')
            || $request->routeIs('landing.*')) {
            return $next($request);
        }

        $clinic = $this->resolveCurrentClinic($request);
        if (! $clinic || ! $clinic->isTrial()) {
            return $next($request);
        }

        if ($this->isAllowedDuringTrial($request)) {
            return $next($request);
        }

        $daysRemaining = $clinic->trialDaysRemaining();
        $onClinicWeb = $request->routeIs('clinic.*');
        $subscriptionUrl = route($onClinicWeb ? 'clinic.subscription' : 'mobile.doctor-admin.subscription');
        $message = $daysRemaining !== null && $daysRemaining > 0
            ? __('أنت في وضع التجربة المجانية (متبقي :days يوم). يمكنك استعراض المنصة وتجهيز بيانات العيادة فقط؛ لتفعيل الحجوزات والدفع وكافة العمليات يرجى الاشتراك في باقة الآن.', ['days' => $daysRemaining])
            : __('هذا الإجراء غير متاح في الحساب التجريبي. اشترك في إحدى باقات المنصة لتفعيل عيادتك بالكامل.');

        if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'code' => 'TRIAL_RESTRICTED',
                'message' => $message,
                'subscription_url' => $subscriptionUrl,
                'trial_days_remaining' => $daysRemaining,
            ], 403);
        }

        if ($onClinicWeb) {
            // The web dashboard shows flash errors as an alert, not the app's trial modal.
            return redirect()
                ->back(fallback: route('clinic.dashboard'))
                ->with('error', $message);
        }

        return redirect()
            ->back(fallback: route('mobile.doctor-admin.dashboard'))
            ->with('trial_blocked', $message)
            ->with('trial_subscription_url', $subscriptionUrl);
    }

    protected function isAllowedDuringTrial(Request $request): bool
    {
        $allowedRouteNames = config('trial.allowed_route_names', []);
        if (is_array($allowedRouteNames) && $allowedRouteNames !== [] && $request->routeIs(...$allowedRouteNames)) {
            return true;
        }

        $allowedPaths = config('trial.allowed_paths', []);
        if (is_array($allowedPaths) && $allowedPaths !== [] && $request->is(...$allowedPaths)) {
            return true;
        }

        return false;
    }

    protected function resolveCurrentClinic(Request $request): ?Clinic
    {
        $tenant = $this->tenantManager->getTenant();
        if ($tenant instanceof Clinic) {
            return $tenant;
        }

        $clinicId = null;

        if (auth('staff')->check()) {
            $staff = auth('staff')->user();
            if ($staff instanceof ClinicStaff && $staff->clinic_id) {
                $clinicId = $staff->clinic_id;
            }
        }

        if (! $clinicId && auth('patient')->check()) {
            $patient = auth('patient')->user();
            if ($patient instanceof Patient && $patient->clinic_id) {
                $clinicId = $patient->clinic_id;
            }
        }

        if (! $clinicId && auth('sanctum')->check()) {
            $sanctumUser = auth('sanctum')->user();
            if ($sanctumUser && isset($sanctumUser->clinic_id) && $sanctumUser->clinic_id) {
                $clinicId = $sanctumUser->clinic_id;
            }
        }

        if (! $clinicId && $request->bearerToken()) {
            try {
                $accessToken = PersonalAccessToken::findToken($request->bearerToken());
                if ($accessToken && (! $accessToken->expires_at || ! $accessToken->expires_at->isPast())) {
                    $tokenable = $accessToken->tokenable;
                    if (($tokenable instanceof Patient || $tokenable instanceof ClinicStaff) && $tokenable->clinic_id) {
                        $clinicId = $tokenable->clinic_id;
                    }
                }
            } catch (\Throwable) {
            }
        }

        if (! $clinicId) {
            $clinicId = $request->header('X-Clinic-ID')
                ?? $request->cookie('active_clinic_id')
                ?? session('active_clinic_id')
                ?? session(MobileBrowserSession::CLINIC_ID_KEY)
                ?? $request->route('clinic_id')
                ?? $request->input('clinic_id')
                ?? $request->query('clinic_id');
        }

        if ($clinicId && is_numeric($clinicId)) {
            return Clinic::find((int) $clinicId);
        }

        return null;
    }
}
