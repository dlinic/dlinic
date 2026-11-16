<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

/**
 * ResolvesActingClinicContext
 * -----------------------------
 * For controllers reachable by BOTH ClinicStaff and Patient guards (routes
 * protected only by `auth:sanctum` + `ensure.clinic.token`, with no
 * staff-only middleware on top).
 *
 * Why this exists: a Workspace patient's single Sanctum token can carry
 * `clinic:{id}` abilities for several joined clinics at once (see
 * EnsureTokenMatchesClinicWorkspace + WorkspaceService::findStaffAcrossWorkspaces
 * / UnifiedAuthController::joinWorkspaceClinic). $request->user() always
 * returns ONE fixed `patients` row though — whichever one Sanctum's
 * tokenable_id points to since login/registration. Relying on
 * $user->clinic_id directly silently ignores which clinic the client has
 * actually switched to for the current request (sent via `clinic_id` or the
 * `X-Clinic-ID` header), so a patient using the in-app Workspace switcher
 * would otherwise keep seeing data from whichever clinic they originally
 * logged into instead of the one they're currently viewing.
 *
 * ClinicStaff accounts don't need this resolution: a staff member belongs
 * to exactly one clinic for the lifetime of their account, so
 * $user->clinic_id is always correct as-is.
 */
trait ResolvesActingClinicContext
{
    /**
     * Resolve the correct `patients` row this request is acting on.
     *
     * For a non-workspace patient (no global_profile_id) or a request that
     * didn't specify a target clinic, this just returns the bound $user
     * untouched — there is nothing to resolve.
     */
    protected function resolveActingPatient(Request $request, Patient $user): Patient
    {
        $targetClinicId = $request->input('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? ($user->global_profile_id ? \Illuminate\Support\Facades\Cache::get("patient_active_clinic_{$user->global_profile_id}") : null);

        if (!$targetClinicId || !$user->global_profile_id) {
            return $user;
        }

        $targetClinicId = (int) $targetClinicId;

        if ($targetClinicId === (int) $user->clinic_id) {
            return $user;
        }

        // The client is asking for a *different* joined Workspace clinic.
        // EnsureTokenMatchesClinicWorkspace middleware already guarantees
        // the token holds a clinic:{id} ability for this clinic before the
        // request reaches here, so we only need to fetch the matching row.
        $acting = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('global_profile_id', $user->global_profile_id)
            ->where('clinic_id', $targetClinicId)
            ->first();

        $resolved = $acting ?: $user;

        // Keep TenantManager in sync with the acting clinic
        if ($resolved->clinic_id) {
            app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $resolved->clinic_id);
        }

        return $resolved;
    }

    /**
     * Resolve the clinic_id this request is acting on, for either guard.
     */
    protected function resolveActingClinicId(Request $request, $user): int
    {
        if ($user instanceof ClinicStaff) {
            $clinicId = (int) $user->clinic_id;
        } elseif ($user instanceof Patient) {
            $clinicId = (int) $this->resolveActingPatient($request, $user)->clinic_id;
        } else {
            $clinicId = (int) ($user->clinic_id ?? 0);
        }

        if ($clinicId <= 0) {
            $headerId = $request->header('X-Clinic-ID') ?? $request->header('X-Clinic-Id') ?? $request->input('clinic_id');
            if ($headerId && is_numeric($headerId)) {
                $clinicId = (int) $headerId;
            }
        }

        if ($clinicId > 0 && tenant_id() !== $clinicId) {
            app(\App\Services\Tenancy\TenantManager::class)->setTenantById($clinicId);
        }

        return $clinicId;
    }
}
