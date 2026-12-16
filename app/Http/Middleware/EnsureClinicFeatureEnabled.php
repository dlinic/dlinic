<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClinicFeatureEnabled
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    /**
     * Handle incoming request and verify that the specified clinic feature is enabled.
     */
    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        // The clinic store was removed from the product.
        if (in_array($featureKey, ['clinic-store', 'store'], true)) {
            abort(404);
        }

        $isApi = $request->is('api/*');
        // On the API the clinic comes from the signed-in token (never a header the caller picks),
        // and a request whose clinic is unknown is refused.
        $tenant = $isApi ? $this->tenantManager->getTenant() : null;
        $clinic = $tenant instanceof Clinic ? $tenant : ($isApi ? null : $this->resolveCurrentClinic($request));
        if ($isApi && ! $clinic) {
            return response()->json([
                'success' => false,
                'message' => __('هذه الميزة غير مفعلة في اشتراك العيادة الحالي.'),
                'code' => 'FEATURE_DISABLED',
                'feature' => $featureKey,
            ], 403);
        }

        if ($clinic && ! $clinic->hasFeature($featureKey)) {
            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => __('هذه الميزة غير مفعلة في اشتراك العيادة الحالي.'),
                    'code' => 'FEATURE_DISABLED',
                    'feature' => $featureKey,
                ], 403);
            }

            $featureTitles = [
                'video-consultations' => __('مكالمات الفيديو والاستشارات الطبية (Telehealth)'),
                'telehealth' => __('مكالمات الفيديو والاستشارات الطبية (Telehealth)'),
                'clinic-store' => __('متجر العيادة والمستلزمات الطبية'),
                'store' => __('متجر العيادة والمستلزمات الطبية'),
                'medical-chat' => __('المحادثة الطبية السريعة'),
                'smart-queue' => __('شاشة الطابور اللحظي الذكي'),
                'online-booking' => __('نظام الحجز المباشر'),
                'online-payments' => __('بوابة الدفع الإلكتروني (Paymob)'),
                'clinic-stories-video' => __('الفيديوهات التعريفية القصيرة'),
                'clinic-web-dashboard' => __('لوحة تحكم العيادة للويب'),
            ];

            $view = $request->routeIs('clinic.*') ? 'clinic.feature-disabled' : 'mobile.feature-disabled';

            return response()->view($view, [
                'clinic' => $clinic,
                'currentClinic' => $clinic,
                'featureKey' => $featureKey,
                'featureName' => $featureTitles[$featureKey] ?? $featureKey,
            ], 403);
        }

        return $next($request);
    }

    /**
     * Resolve the active clinic for the incoming request.
     */
    protected function resolveCurrentClinic(Request $request): ?Clinic
    {
        // A staff member works in one clinic: their own clinic's plan decides, never a clinic
        // number sent with the request (that would unlock a feature their clinic does not have).
        $signedInStaff = auth('staff')->user() ?? auth('clinic_web')->user();
        if ($signedInStaff && ($signedInStaff instanceof \App\Models\ClinicStaff || $signedInStaff instanceof \Modules\Clinic\Models\ClinicStaff)
            && $signedInStaff->clinic_id) {
            return Clinic::query()->find((int) $signedInStaff->clinic_id);
        }

        $clinicId = $request->header('X-Clinic-ID')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? $request->query('clinic_id');

        if (! $clinicId) {
            $appointmentId = $request->route('appointment_id')
                ?? $request->input('appointment_id')
                ?? $request->query('appointment_id');

            if ($appointmentId && is_numeric($appointmentId)) {
                $clinicId = \App\Models\Appointment::withoutGlobalScopes()
                    ->where('id', (int) $appointmentId)
                    ->value('clinic_id');
            }
        }

        if (! $clinicId) {
            // The server-side session first; the cookie is only a fallback.
            $clinicId = session('active_clinic_id')
                ?? $request->cookie('active_clinic_id');
        }

        if (! $clinicId && auth('staff')->check()) {
            $staff = auth('staff')->user();
            if ($staff instanceof \App\Models\ClinicStaff || $staff instanceof \Modules\Clinic\Models\ClinicStaff) {
                $clinicId = $staff->clinic_id;
            }
        }

        if (! $clinicId && auth('patient')->check()) {
            $patient = auth('patient')->user();
            if ($patient instanceof \App\Models\Patient || $patient instanceof \Modules\Patient\Models\Patient) {
                $clinicId = $patient->clinic_id;
            }
        }

        if ($clinicId && is_numeric($clinicId)) {
            $clinic = Clinic::find((int) $clinicId);
            if ($clinic) {
                return $clinic;
            }
        }

        $tenant = $this->tenantManager->getTenant();
        if ($tenant instanceof Clinic) {
            return $tenant;
        }

        return null;
    }
}
