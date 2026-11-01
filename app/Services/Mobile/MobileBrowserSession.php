<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PersonalAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Bridges a clinic-scoped Sanctum token into a revocable browser session. */
class MobileBrowserSession
{
    public const GUARD_KEY = 'mobile_auth_guard';
    public const TOKEN_ID_KEY = 'mobile_auth_token_id';
    public const CLINIC_ID_KEY = 'mobile_auth_clinic_id';

    public function resolvePatient(Request $request): ?Patient
    {
        $principal = $this->resolvePrincipal($request, 'patient');
        if (! $principal instanceof Patient) {
            return null;
        }

        Auth::guard('patient')->setUser($principal);
        return $principal;
    }

    public function resolveStaff(Request $request): ?ClinicStaff
    {
        $principal = $this->resolvePrincipal($request, 'staff');
        if (! $principal instanceof ClinicStaff) {
            return null;
        }

        Auth::guard('staff')->setUser($principal);
        return $principal;
    }

    public function revoke(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $tokenId = $request->session()->get(self::TOKEN_ID_KEY);
        if (is_numeric($tokenId) && (int) $tokenId > 0) {
            PersonalAccessToken::query()->whereKey((int) $tokenId)->delete();
        }
        $this->forget($request);
    }

    public function forget(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget([self::GUARD_KEY, self::TOKEN_ID_KEY, self::CLINIC_ID_KEY]);
        }
    }

    private function resolvePrincipal(Request $request, string $guard): Patient|ClinicStaff|null
    {
        if (! $request->hasSession() || $request->session()->get(self::GUARD_KEY) !== $guard) {
            return null;
        }

        $tokenId = $request->session()->get(self::TOKEN_ID_KEY);
        $clinicId = $request->session()->get(self::CLINIC_ID_KEY);
        if (! is_numeric($tokenId) || (int) $tokenId < 1 || ! is_numeric($clinicId) || (int) $clinicId < 1) {
            $this->forget($request);
            return null;
        }

        $token = PersonalAccessToken::query()->find((int) $tokenId);
        if (! $token || ($token->expires_at && $token->expires_at->isPast())) {
            $this->forget($request);
            return null;
        }

        $principal = $token->tokenable;
        $expectedClass = $guard === 'patient' ? Patient::class : ClinicStaff::class;

        // If patient token belongs to a PatientGlobalProfile, resolve the Patient record for this clinic
        if ($guard === 'patient' && ($principal instanceof \App\Models\PatientGlobalProfile || $principal instanceof \Modules\Auth\Models\PatientGlobalProfile)) {
            $principal = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->where('global_profile_id', $principal->id)
                ->where('clinic_id', (int) $clinicId)
                ->first();
        }

        // If patient token belongs to another clinic under the same global profile, resolve the target clinic patient
        if ($guard === 'patient' && $principal instanceof Patient && (int) $principal->clinic_id !== (int) $clinicId) {
            if ($principal->global_profile_id) {
                $targetPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                    ->where('global_profile_id', $principal->global_profile_id)
                    ->where('clinic_id', (int) $clinicId)
                    ->first();
                if ($targetPatient) {
                    $principal = $targetPatient;
                }
            }
        }

        if (! $principal instanceof $expectedClass || (int) $principal->clinic_id !== (int) $clinicId) {
            $this->forget($request);
            return null;
        }

        $clinicAbilities = collect($token->abilities ?? [])
            ->filter(fn ($ability) => is_string($ability) && preg_match('/^clinic:[1-9][0-9]*$/', $ability))
            ->map(fn ($ability) => (int) substr($ability, strlen('clinic:')));
        if ($clinicAbilities->isNotEmpty() && ! $clinicAbilities->contains((int) $clinicId)) {
            $this->forget($request);
            return null;
        }

        if ($guard === 'staff' && ! $principal->is_active) {
            $this->forget($request);
            return null;
        }

        return $principal->withAccessToken($token);
    }
}
