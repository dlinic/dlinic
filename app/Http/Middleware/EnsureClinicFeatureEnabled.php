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
        // The store is switched off for everyone, even when no clinic is selected.
        if (in_array($featureKey, ['clinic-store', 'store'], true) && ! config('dlinic.store_enabled', false)) {
            abort(404);
        }

        $clinic = $this->resolveCurrentClinic($request);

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
                'video-consultations' => 'مكالمات الفيديو والاستشارات الطبية (Telehealth)',
                'telehealth' => 'مكالمات الفيديو والاستشارات الطبية (Telehealth)',
                'clinic-store' => 'متجر العيادة والمستلزمات الطبية',
                'store' => 'متجر العيادة والمستلزمات الطبية',
                'health-tracker' => 'تتبع المؤشرات الحيوية والضغط (Tracker)',
                'tracker' => 'تتبع المؤشرات الحيوية والضغط (Tracker)',
                'medical-chat' => 'المحادثة الطبية السريعة',
                'smart-queue' => 'شاشة الطابور اللحظي الذكي',
                'online-booking' => 'نظام الحجز المباشر',
                'discount-coupons' => 'كوبونات الخصم والعروض الترويجية',
            ];

            return response()->view('mobile.feature-disabled', [
                'clinic' => $clinic,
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
            $clinicId = $request->cookie('active_clinic_id')
                ?? session('active_clinic_id');
        }

        if (! $clinicId && auth('patient')->check()) {
            $patient = auth('patient')->user();
            if ($patient instanceof \App\Models\Patient) {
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
