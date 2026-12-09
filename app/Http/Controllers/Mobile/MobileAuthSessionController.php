<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\MobileAuthSessionResource;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PersonalAccessToken;
use App\Services\Mobile\MobileBrowserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MobileAuthSessionController extends Controller
{
    use SerializesMobileApiPayload;

    public function establish(Request $request): JsonResponse
    {
        $data = $request->validate([
            'clinic_id' => ['required', 'integer', 'min:1'],
            'user_type' => ['required', 'in:patient,staff'],
        ]);

        $user = $request->user();
        $bearer = $request->bearerToken();
        $token = null;

        if (is_string($bearer) && trim($bearer) !== '') {
            $token = PersonalAccessToken::findToken($bearer);
            if ($token && $token->tokenable) {
                $user = $token->tokenable;
                if (method_exists($user, 'withAccessToken')) {
                    $user->withAccessToken($token);
                }
            }
        } elseif ($user && method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
        }

        // If patient token belongs to a PatientGlobalProfile, resolve the Patient record for the target clinic
        if ($data['user_type'] === 'patient' && ($user instanceof \App\Models\PatientGlobalProfile || $user instanceof \Modules\Auth\Models\PatientGlobalProfile)) {
            $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->where('global_profile_id', $user->id)
                ->where('clinic_id', (int) $data['clinic_id'])
                ->first();
            if ($patient) {
                $user = $patient;
            }
        } elseif ($data['user_type'] === 'patient' && ($user instanceof Patient || $user instanceof \Modules\Patient\Models\Patient) && (int) $user->clinic_id !== (int) $data['clinic_id']) {
            if ($user->global_profile_id) {
                $targetPatient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                    ->where('global_profile_id', $user->global_profile_id)
                    ->where('clinic_id', (int) $data['clinic_id'])
                    ->first();
                if ($targetPatient) {
                    $user = $targetPatient;
                }
            }
        }

        $isExpectedUser = $data['user_type'] === 'patient'
            ? ($user instanceof Patient || $user instanceof \Modules\Patient\Models\Patient)
            : ($user instanceof ClinicStaff || $user instanceof \Modules\Clinic\Models\ClinicStaff);

        if (! $isExpectedUser || ! ($token instanceof \Laravel\Sanctum\PersonalAccessToken || $token instanceof PersonalAccessToken) || ! $token->exists) {
            abort(401, __('mobile.backend.auth_session.invalid_session'));
        }
        if ($token->expires_at && $token->expires_at->isPast()) {
            abort(401, __('mobile.backend.auth_session.expired_session'));
        }

        $clinic = Clinic::whereKey((int) $data['clinic_id'])->where('status', 'active')->first();
        if (! $clinic) {
            throw ValidationException::withMessages(['clinic_id' => __('mobile.backend.auth_session.clinic_inactive')]);
        }
        if ((int) $user->clinic_id !== (int) $clinic->id) {
            abort(403, __('mobile.backend.auth_session.clinic_mismatch'));
        }
        // Any active clinic staff member may sign in (secretary, nurse...); each panel
        // screen then checks the role's permissions (App\Support\DoctorAdminAccess).
        if ($data['user_type'] === 'staff' && ! $user->is_active) {
            abort(403, __('mobile.backend.auth_session.doctor_hub_unauthorized'));
        }
        $tokenAbilities = is_array($token->abilities ?? null) ? $token->abilities : [];
        if ($data['user_type'] === 'staff' && ((bool) $user->must_change_password || in_array('auth:force-password-change', $tokenAbilities, true))) {
            return $this->mobileApiResponse([
                'success'    => false,
                'error_code' => 'PASSWORD_CHANGE_REQUIRED',
                'message'    => __('يجب تغيير كلمة المرور المؤقتة قبل متابعة الدخول.'),
            ], 403);
        }

        $clinicAbilities = collect($token->abilities ?? [])
            ->filter(fn ($ability) => is_string($ability) && preg_match('/^clinic:[1-9][0-9]*$/', $ability));
        if ($clinicAbilities->isNotEmpty() && ! $clinicAbilities->contains('clinic:'.$clinic->id)) {
            abort(403, __('mobile.backend.auth_session.token_clinic_unauthorized'));
        }

        $previousTokenId = $request->session()->get(MobileBrowserSession::TOKEN_ID_KEY);

        // Destroy the old session identifier so a session captured before login or
        // an account switch cannot continue to resolve the previous workspace.
        $request->session()->regenerate(true);
        $request->session()->forget(['active_doctor_id', 'active_staff_id', 'patient_id']);
        $request->session()->put([
            MobileBrowserSession::GUARD_KEY => $data['user_type'],
            MobileBrowserSession::TOKEN_ID_KEY => (int) $token->getKey(),
            MobileBrowserSession::CLINIC_ID_KEY => (int) $clinic->id,
            'active_clinic_id' => (int) $clinic->id,
        ]);
        if ($data['user_type'] === 'staff') {
            if ($user->staff_type === 'doctor') {
                $request->session()->put('active_doctor_id', (int) $user->id);
            }
            $request->session()->put('active_staff_id', (int) $user->id);
        }

        // A same-client account switch must revoke the previous bearer token as
        // well as replacing the browser session binding. Re-establishing the
        // same token (for example after a route refresh) remains idempotent.
        if (is_numeric($previousTokenId)
            && (int) $previousTokenId > 0
            && (int) $previousTokenId !== (int) $token->getKey()) {
            PersonalAccessToken::query()->whereKey((int) $previousTokenId)->delete();
        }

        $user->withAccessToken($token);
        auth($data['user_type'])->setUser($user);

        return $this->mobileApiResponse(new MobileAuthSessionResource([
            'success' => true,
            'csrf_token' => $request->session()->token(),
        ]))
            ->cookie('active_clinic_id', (string) $clinic->id, 60 * 24 * 30, '/', null, $request->isSecure(), false, false, 'Lax');
    }
}
