<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Patient;
use App\Models\Clinic;
use App\Models\PersonalAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobilePatientAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // Staff/Doctor session should not access patient routes, redirect to doctor dashboard
        if (auth('staff')->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذه الصفحة مخصصة للمرضى فقط.',
                ], 403);
            }

            return redirect()->route('mobile.doctor-admin.dashboard');
        }

        $patient = auth('patient')->user();

        if (! $this->isPatient($patient)) {
            $rawToken = $request->bearerToken() ?: ($request->query('token') ? (string) $request->query('token') : null);
            if ($rawToken) {
                $accessToken = PersonalAccessToken::findToken($rawToken);
                if ($accessToken && (! $accessToken->expires_at || ! $accessToken->expires_at->isPast())) {
                    $tokenable = null;
                    if (! empty($accessToken->tokenable_type) && ! empty($accessToken->tokenable_id)) {
                        $modelClass = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($accessToken->tokenable_type) ?? $accessToken->tokenable_type;
                        if (class_exists($modelClass)) {
                            $tokenable = method_exists($modelClass, 'withoutGlobalScopes')
                                ? $modelClass::withoutGlobalScopes()->find($accessToken->tokenable_id)
                                : $modelClass::find($accessToken->tokenable_id);
                        }
                    }
                    if (! $tokenable) {
                        $tokenable = $accessToken->tokenable;
                    }

                    if ($this->isPatient($tokenable)) {
                        $patient = $tokenable->withAccessToken($accessToken);
                        auth('patient')->setUser($patient);
                    } elseif ($tokenable instanceof \App\Models\PatientGlobalProfile || $tokenable instanceof \Modules\Auth\Models\PatientGlobalProfile) {
                        $clinicId = $request->header('X-Clinic-ID') ?? $request->query('clinic_id') ?? session('active_clinic_id');
                        $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                            ->where('global_profile_id', $tokenable->id)
                            ->when($clinicId, fn ($q) => $q->where('clinic_id', (int) $clinicId))
                            ->first();
                        if ($patient) {
                            $patient = $patient->withAccessToken($accessToken);
                            auth('patient')->setUser($patient);
                        }
                    }
                }
            }
        }

        if (! $this->isPatient($patient)) {
            $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
        }
        if ($this->isPatient($patient) && \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('blocked_phones')
            && \App\Models\BlockedPhone::isBlocked((string) $patient->phone)) {
            $token = $patient->currentAccessToken();
            if ($token) $token->delete();
            if (method_exists(auth('patient'), 'forgetUser')) {
                auth('patient')->forgetUser();
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'code' => 'PHONE_BLOCKED', 'message' => 'تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.'], 403);
            }

            return redirect()->route('mobile.login')->withErrors(['phone' => 'تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.']);
        }
        if (! $this->isPatient($patient) && $this->isPatient($request->user())) {
            $patient = $request->user();
        }

        $isPreviewPatient = ! $this->isPatient($patient);

        // 🌟 In Local / Development Environment: Bypass auth requirement so simulator screens can be navigated freely without login
        if (! $this->isPatient($patient) && ! app()->environment('production')) {
            // Keep data-bearing appointment screens in a neutral preview state.  The
            // development preview fallback below is useful for static UI screens, but
            // must never turn an unauthenticated request into a real patient actor.
            // Otherwise a guessed appointment id (or /appointments) could render the
            // first patient's private booking history during local/e2e runs.
            $routeName = $request->route()?->getName();

            // Strictly disallow unauthenticated preview access to private EMR records and sensitive health profiles
            $isEmrRoute = in_array($routeName, [
                'mobile.profile.prescriptions',
                'mobile.profile.prescriptions.upload',
                'mobile.profile.prescriptions.download',
                'mobile.profile.lab-reports',
                'mobile.profile.lab-reports.upload',
                'mobile.profile.medical-history',
                'mobile.profile.medical-history.store',
                'mobile.profile.blood-pressure',
                'mobile.profile.blood-pressure.store',
                'mobile.profile.refill-request',
                'mobile.profile.refill-request.store',
            ], true);

            if ($isEmrRoute) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'هذا الحساب غير مصرح له بالوصول إلى السجلات الطبية دون تسجيل الدخول.'], 403);
                }

                abort(403, 'هذا الحساب غير مصرح له بالوصول إلى السجلات الطبية دون تسجيل الدخول.');
            }
            $isPaymentOrSuccess = in_array($routeName, [
                'mobile.booking.payment',
                'mobile.booking.success',
                'mobile.booking.payment.confirm',
            ], true);

            $sensitivePreview = ! $isPaymentOrSuccess && (
                in_array($routeName, [
                    'mobile.appointments',
                    'mobile.booking.appointment-details',
                    'mobile.booking.queue-tracker',
                    'mobile.booking.reschedule-cancel',
                    'mobile.booking.waitlist',
                    'mobile.store.checkout',
                    'mobile.store.reviews.store',
                    'mobile.store.order.cancel',
                    'mobile.store.wishlist.toggle',
                    'mobile.telehealth.chat.messages',
                    'mobile.telehealth.chat.send',
                    'mobile.telehealth.chat.attachment',
                ], true)
                || $request->query->has('appointment_id')
                || $request->query->has('booking_code')
                || $request->query->has('code')
            );

            if ($sensitivePreview) {
                $request->attributes->set('clinicflows_unauthenticated_preview', true);

                return $next($request);
            }

            $requestedClinicId = $request->header('X-Clinic-ID')
                ?? $request->route('clinic_id')
                ?? $request->input('clinic_id')
                ?? $request->query('clinic_id')
                ?? session('active_clinic_id')
                ?? 1;

            $clinicId = is_numeric($requestedClinicId) ? (int) $requestedClinicId : 1;

            $devClinic = Clinic::find($clinicId);
            if ($devClinic && $devClinic->status !== 'active') {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'العيادة متوقفة مؤقتاً لمراجعة الحساب.',
                        'code' => 'CLINIC_SUSPENDED',
                        'status' => $devClinic->status,
                    ], 403);
                }

                return response()->view('mobile.clinic-suspended', [
                    'clinic' => $devClinic,
                ], 403);
            }

            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('patients')) {
                    $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                        ->where('clinic_id', $clinicId)
                        ->first()
                        ?? Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->first();

                    if (! $patient && \Illuminate\Support\Facades\Schema::hasTable('clinics')) {
                        $clinic = Clinic::find($clinicId) ?? Clinic::first();
                        if ($clinic) {
                            $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)->create([
                                'clinic_id' => $clinic->id,
                                'name' => 'مريض تجريبي (معاينة)',
                                'phone' => '01000000000',
                                'status' => 'active',
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {}

            if (! $this->isPatient($patient)) {
                $patient = new Patient([
                    'id' => 1,
                    'clinic_id' => $clinicId,
                    'name' => 'مريض تجريبي (معاينة)',
                    'phone' => '01000000000',
                    'status' => 'active',
                ]);
                $patient->exists = true;
            }

            auth()->guard('patient')->setUser($patient);
            $request->setUserResolver(fn ($guard = null) => $patient);
            if ($isPreviewPatient) {
                $request->attributes->set('clinicflows_preview_patient', true);

                if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'وضع المعاينة مخصص للقراءة فقط. يرجى تسجيل الدخول بحساب مريض حقيقي لتنفيذ أي تعديل.',
                            'code' => 'PREVIEW_READ_ONLY',
                        ], 403);
                    }
                    return redirect()->back()->with('error', 'وضع المعاينة مخصص للاستعراض فقط. يرجى تسجيل الدخول بحساب حقيقي لإجراء العمليات.');
                }
            }
            session([
                'active_clinic_id' => $patient->clinic_id ?? $clinicId,
                \App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY => $patient->clinic_id ?? $clinicId,
            ]);

            return $next($request);
        }

        if (! $this->isPatient($patient)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب تسجيل الدخول بحساب مريض لعرض هذه البيانات.',
                ], 401);
            }

            return redirect()->route('mobile.login', [
                'return_to' => $this->getSafeReturnUrl($request),
            ]);
        }

        $token = method_exists($patient, 'currentAccessToken') ? $patient->currentAccessToken() : null;
        $clinicAbilities = collect($token?->abilities ?? [])
            ->filter(fn ($ability) => is_string($ability) && preg_match('/^clinic:[1-9][0-9]*$/', $ability))
            ->map(fn ($ability) => (int) substr($ability, strlen('clinic:')))
            ->values();

        $requestedClinicId = $request->header('X-Clinic-ID')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $patient->clinic_id;

        if (! is_scalar($requestedClinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $requestedClinicId)) {
            if (! app()->environment('production')) {
                $requestedClinicId = $patient->clinic_id ?? 1;
            } else {
                return $this->denyClinicContext($request);
            }
        }

        $clinicId = (int) $requestedClinicId;

        $targetClinic = Clinic::find($clinicId);
        if ($targetClinic && $targetClinic->status !== 'active') {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'العيادة متوقفة مؤقتاً لمراجعة الحساب.',
                    'code' => 'CLINIC_SUSPENDED',
                    'status' => $targetClinic->status,
                ], 403);
            }

            return response()->view('mobile.clinic-suspended', [
                'clinic' => $targetClinic,
            ], 403);
        }

        if ($clinicAbilities->isNotEmpty()) {
            if (! $clinicAbilities->contains($clinicId)) {
                abort(403, 'هذا الحساب غير مصرح له بالوصول إلى مساحة العمل المطلوبة.');
            }
        } elseif ((int) $patient->clinic_id !== $clinicId) {
            abort(403, 'هذا الحساب غير مصرح له بالوصول إلى العيادة المطلوبة.');
        }

        if (! $targetClinic) {
            abort(404, 'العيادة المطلوبة غير متاحة.');
        }

        if ((int) $patient->clinic_id !== $clinicId) {
            if (! $patient->global_profile_id) {
                abort(403, 'لا يوجد ملف مريض مرتبط بمساحة العمل المطلوبة.');
            }

            $patient = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->where('global_profile_id', $patient->global_profile_id)
                ->where('clinic_id', $clinicId)
                ->first();

            if (! $patient) {
                abort(403, 'لا يوجد ملف مريض مرتبط بمساحة العمل المطلوبة.');
            }
        }

        auth()->guard('patient')->setUser($patient);
        $request->setUserResolver(fn ($guard = null) => $patient);
        session([
            'active_clinic_id' => $clinicId,
            \App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY => $clinicId,
        ]);

        return $next($request);
    }

    private function denyClinicContext(Request $request): Response
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'اختر عيادة مرتبطة بحسابك لعرض هذه البيانات.',
            ], 422);
        }

        return redirect()->route('mobile.workspaces');
    }

    protected function getSafeReturnUrl(Request $request): string
    {
        $uri = $request->getRequestUri();
        if (str_starts_with($uri, '/mobile/') && ! str_starts_with($uri, '//') && ! str_contains($uri, '\\')) {
            return $uri;
        }

        return '/mobile/workspaces';
    }

    protected function isPatient(mixed $user): bool
    {
        return $user instanceof Patient || $user instanceof \Modules\Patient\Models\Patient;
    }
}
