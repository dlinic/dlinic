<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use App\Support\RequestPath;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * IdentifyTenant
 * ──────────────
 * Resolves the current clinic (tenant) for every incoming request and
 * stores it in the TenantManager singleton, before any controller or
 * global scope runs.
 *
 * Resolution strategy (in order of priority):
 *
 * ┌─ Dedicated Mode ─────────────────────────────────────────────────┐
 * │  Lock to the clinic defined in DEDICATED_CLINIC_SLUG.            │
 * │  No dynamic resolution needed.                                   │
 * └──────────────────────────────────────────────────────────────────┘
 *
 * ┌─ Hub Mode ───────────────────────────────────────────────────────┐
 * │  1. Super Admin (auth guard 'web' / User model) → Central Bypass │
 * │  2. Header X-Clinic-ID → resolve by ID                           │
 * │  3. Authenticated user (ClinicStaff / Patient) → user→clinic_id  │
 * │  4. Public / unauthenticated routes → no tenant (Scopes skip)    │
 * └──────────────────────────────────────────────────────────────────┘
 */
class IdentifyTenant
{
    public function __construct(
        protected TenantManager $tenantManager,
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // NativePHP raw-body normalization now runs earlier, as the global
        // NormalizeNativeRequestBody middleware. This middleware runs inside the
        // web/api groups (after StartSession) so the web guard user is visible here.

        // ── Dedicated Mode: lock to a single clinic ────────────────
        if ($this->tenantManager->isDedicatedMode()) {
            $this->resolveDedicatedTenant();
        } else {
            // ── Hub Mode ───────────────────────────────────────────────
            $this->resolveHubTenant($request);
        }

        $resolvedClinic = $this->tenantManager->getTenant();
        if ($resolvedClinic instanceof Clinic && ! RequestPath::isAdmin($request) && ! $request->routeIs('admin.*')) {
            if ($this->shouldBlockWriteFrozenRequest($request, $resolvedClinic)) {
                return $this->buildMigrationFrozenResponse($request);
            }

            $this->tenantManager->trackInflightRequestStart((int) $resolvedClinic->id);
            $request->attributes->set('_tracked_inflight_clinic_id', (int) $resolvedClinic->id);
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $clinicId = $request->attributes->get('_tracked_inflight_clinic_id');
        if ($clinicId) {
            $request->attributes->remove('_tracked_inflight_clinic_id');
            $this->tenantManager->trackInflightRequestEnd((int) $clinicId);
        }
    }

    protected function shouldBlockWriteFrozenRequest(Request $request, Clinic $clinic): bool
    {
        if (! $clinic->isWriteFrozen()) {
            return false;
        }

        $isMutatingMethod = ! in_array(strtoupper($request->getMethod()), ['GET', 'HEAD', 'OPTIONS'], true);
        $isWebhookOrCallback = $request->is('*webhook*') || $request->is('*callback*');

        return $isMutatingMethod || $isWebhookOrCallback;
    }

    protected function buildMigrationFrozenResponse(Request $request): Response
    {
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

    /**
     * In dedicated mode, lock the tenant to the configured clinic slug.
     */
    protected function resolveDedicatedTenant(): void
    {
        $this->tenantManager->forget();

        $slug = config('tenancy.dedicated_clinic_slug');

        if (! $slug) {
            return;
        }

        $clinic = Clinic::where('slug', $slug)->first();

        if ($clinic) {
            $this->tenantManager->setTenant($clinic);
        }
    }

    /**
     * In hub mode, resolve the tenant dynamically from the request context.
     */
    protected function resolveHubTenant(Request $request): void
    {
        $this->tenantManager->forget();

        // 0. Cross-workspace discovery and switching routes operate across tenants
        if ($request->is('api/v1/workspace/*') || $request->is('api/v1/auth/workspace/*')) {
            return;
        }

        // 1. Active Super Admin logged in via web guard -> central bypass
        //    Only active super administrators may view all clinics without scoping.
        $webUser = null;
        try {
            $webUser = auth()->guard('web')->user();
        } catch (\Throwable) {
            // Guard not available in this context — skip.
        }

        if ($webUser instanceof \App\Models\User && $webUser->isSuperAdmin() && ! $webUser->is_suspended) {
            $this->tenantManager->enableCentralBypass();
            return;
        }

        // 2. Explicit header X-Clinic-ID (sent by mobile app / API client)
        $headerClinicId = $request->header('X-Clinic-ID');
        if ($headerClinicId) {
            $clinic = Clinic::find((int) $headerClinicId);
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        // Browser mobile pages use a clinic hint cookie to select the tenant DB;
        // patient/staff middleware still validates the associated Sanctum session.
        // The server-side session's clinic wins over the cookie (which the browser can change).
        $sessionClinicId = $request->hasSession() ? $request->session()->get('active_clinic_id') : null;
        $cookieClinicId = $sessionClinicId ?: $request->cookie('active_clinic_id');
        if ($cookieClinicId && is_numeric($cookieClinicId)) {
            $clinic = Clinic::find((int) $cookieClinicId);
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        // 3. Authenticated Sanctum user (ClinicStaff or Patient)
        $user = null;
        try {
            $user = auth('sanctum')->user() ?? $request->user();
        } catch (\Throwable) {
            // Guard not available in this context — skip.
        }
        if ($user && isset($user->clinic_id) && $user->clinic_id) {
            $clinic = Clinic::find((int) $user->clinic_id);
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        // 4. Route parameters (clinic_id / clinic) — e.g. Paymob webhooks & public clinic endpoints
        $routeClinicId = $request->route('clinic_id');
        if ($routeClinicId && is_numeric($routeClinicId)) {
            $clinic = Clinic::find((int) $routeClinicId);
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        $routeClinic = $request->route('clinic');
        if ($routeClinic instanceof Clinic) {
            $this->tenantManager->setTenant($routeClinic);
            return;
        }
        if (is_string($routeClinic) || is_int($routeClinic)) {
            $clinic = is_numeric($routeClinic)
                ? Clinic::find((int) $routeClinic)
                : Clinic::where('slug', (string) $routeClinic)->first();
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        // 5. Query/body parameter clinic_id or clinic_slug (fallback)
        $inputClinicId = $request->input('clinic_id');
        if ($inputClinicId && is_numeric($inputClinicId)) {
            $clinic = Clinic::find((int) $inputClinicId);
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        $inputClinicSlug = trim((string) $request->input('clinic_slug', ''));
        if ($inputClinicSlug !== '') {
            $clinic = Clinic::where('slug', $inputClinicSlug)->first();
            if ($clinic) {
                $this->tenantManager->setTenant($clinic);
                return;
            }
        }

        // 6. No tenant could be resolved — TenantScope fails closed (WHERE 1 = 0)
        //    so cross-tenant data can never leak on unscoped queries.
    }
}
