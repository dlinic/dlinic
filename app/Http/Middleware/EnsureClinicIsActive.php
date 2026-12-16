<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff; // App\Models\ClinicStaff extends it; app sign-ins come back as this class
use Modules\Patient\Models\Patient; // App\Models\Patient extends it; app sign-ins come back as this class
use App\Models\PersonalAccessToken;
use App\Services\Mobile\MobileBrowserSession;
use App\Services\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClinicIsActive
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    /**
     * Intercept requests to suspended or inactive clinics with a clear user-facing screen or JSON response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clinic = $this->resolveCurrentClinic($request);

        // Enforce write freeze even on webhook/callback routes so in-flight payments retry cleanly (503) instead of writing during migration.
        if ($clinic && $clinic->isWriteFrozen() && ! $request->is('admin*') && ! $request->routeIs('admin.*')) {
            $isMutatingMethod = ! in_array(strtoupper($request->getMethod()), ['GET', 'HEAD', 'OPTIONS'], true);
            $isWebhookOrCallback = $request->is('*webhook*') || $request->is('*callback*');

            if ($isMutatingMethod || $isWebhookOrCallback) {
                $message = __('العيادة قيد الترقية والصيانة المؤقتة، يرجى المحاولة بعد قليل.');
                if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'code' => 'CLINIC_MIGRATING',
                    ], 503, ['Retry-After' => '30']);
                }

                return response($message, 503, ['Retry-After' => '30']);
            }
        }

        // 1. Skip check for whitelist routes (gateway, clinic selector, settings, logout, preview, telemetry)
        if ($this->isExemptRoute($request)) {
            return $next($request);
        }

        if ($clinic && $clinic->status !== 'active') {
            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => __('العيادة متوقفة مؤقتاً لمراجعة الحساب.'),
                    'code' => 'CLINIC_SUSPENDED',
                    'status' => $clinic->status,
                ], 403);
            }

            return response()->view('mobile.clinic-suspended', [
                'clinic' => $clinic,
            ], 403);
        }

        return $next($request);
    }

    /**
     * Check if the incoming request matches an exempt route that should remain accessible when suspended.
     */
    protected function isExemptRoute(Request $request): bool
    {
        // Central web admin routes should always remain accessible
        if ($request->is('admin*') || $request->routeIs('admin.*')) {
            return true;
        }

        // System health and framework ping
        if ($request->is('up') || $request->is('health*')) {
            return true;
        }

        // Payment webhooks, callbacks, and processing must proceed to finalize in-flight payments
        if ($request->is('*webhook*') || $request->is('*callback*') ||
            $request->is('api/v1/payments/webhook*') ||
            $request->is('mobile/payments/callback*') ||
            $request->is('api/v1/payments/callback*')) {
            return true;
        }

        // App version check and crash/telemetry reports must remain functional
        if ($request->is('api/v1/app/version-check*') ||
            $request->is('api/v1/telemetry/*') ||
            $request->is('api/v1/clinic-app/telemetry*') ||
            $request->is('api/v1/clinic-app/crash-report*')) {
            return true;
        }

        // Signing in and out, device tokens, and the platform billing return page stay open so the clinic
        // can be reached and its subscription renewed.
        if ($request->is('api/v1/auth/*') || $request->is('api/staff/*') || $request->is('api/patient/*')
            || $request->is('api/v1/billing/*') || $request->is('api/health')
            || $request->is('api/v1/notifications/device-token*')
            || $request->is('mobile/device-token*')) {
            return true;
        }

        // Cross-workspace discovery and switching routes operate across clinics
        if ($request->is('api/v1/workspace/*') || $request->is('api/v1/auth/workspace/*')) {
            return true;
        }

        if ($request->routeIs(
            'mobile.workspaces',
            'mobile.choose-doctor',
            'mobile.scan-qr',
            'mobile.preferences',
            'mobile.set-locale',
            'mobile.locale',
            'mobile.logout',
            'mobile.clinic-suspended.preview',
            'mobile.doctor-admin.subscription*'
        ) || $request->is('mobile/doctor-admin/subscription*')) {
            return true;
        }

        return $request->is(
            'mobile/workspaces*',
            'mobile/choose-doctor*',
            'mobile/scan-qr*',
            'mobile/preferences*',
            'mobile/set-locale*',
            'mobile/locale*',
            'mobile/logout*',
            'mobile/suspended-preview*'
        );
    }

    /**
     * Resolve the active clinic for the incoming request.
     */
    protected function resolveCurrentClinic(Request $request): ?Clinic
    {
        $tenant = $this->tenantManager->getTenant();
        if ($tenant instanceof Clinic) {
            return $tenant;
        }

        $clinicId = $request->header('X-Clinic-ID')
            // The server-side session first; the cookie (which the browser can change) only as a fallback.
            ?? session('active_clinic_id')
            ?? session(MobileBrowserSession::CLINIC_ID_KEY)
            ?? $request->cookie('active_clinic_id')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? $request->query('clinic_id');

        if (! $clinicId && auth('patient')->check()) {
            $patient = auth('patient')->user();
            if ($patient instanceof Patient) {
                $clinicId = $patient->clinic_id;
            }
        }

        if (! $clinicId && auth('staff')->check()) {
            $staff = auth('staff')->user();
            if ($staff instanceof ClinicStaff) {
                $clinicId = $staff->clinic_id;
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
                    if ($tokenable instanceof Patient || $tokenable instanceof ClinicStaff) {
                        $clinicId = $tokenable->clinic_id;
                    }
                }
            } catch (\Throwable) {}
        }

        if (! $clinicId && config('clinicapps.app_mode') === 'white_label') {
            try {
                // A dedicated build (or a clinic's own app on the shared server) names its clinic.
                $dedicatedSlug = config('tenancy.dedicated_clinic_slug');
                $whiteLabelClinic = is_string($dedicatedSlug) && $dedicatedSlug !== ''
                    ? Clinic::where('slug', $dedicatedSlug)->first()
                    : (Clinic::where('app_type', 'white_label')->first() ?? Clinic::first());
                if ($whiteLabelClinic) {
                    return $whiteLabelClinic;
                }
            } catch (\Throwable) {}
        }

        if ($clinicId && is_numeric($clinicId)) {
            return Clinic::find((int) $clinicId);
        }

        return null;
    }
}
