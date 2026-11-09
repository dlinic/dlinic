<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Clinic;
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
        // 1. Skip check for whitelist routes (gateway, clinic selector, settings, logout, preview)
        if ($this->isExemptRoute($request)) {
            return $next($request);
        }

        $clinic = $this->resolveCurrentClinic($request);

        if ($clinic && $clinic->status !== 'active') {
            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'العيادة متوقفة مؤقتاً لمراجعة الحساب.',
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
        if ($request->routeIs(
            'mobile.workspaces',
            'mobile.choose-doctor',
            'mobile.scan-qr',
            'mobile.preferences',
            'mobile.set-locale',
            'mobile.locale',
            'mobile.logout',
            'mobile.clinic-suspended.preview'
        )) {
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
            ?? $request->cookie('active_clinic_id')
            ?? session('active_clinic_id')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? $request->query('clinic_id');

        if (! $clinicId && auth('patient')->check()) {
            $patient = auth('patient')->user();
            if ($patient instanceof \App\Models\Patient) {
                $clinicId = $patient->clinic_id;
            }
        }

        if ($clinicId && is_numeric($clinicId)) {
            return Clinic::find((int) $clinicId);
        }

        return null;
    }
}
