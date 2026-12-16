<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveClinicSubdomain
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = strtolower(trim((string) $request->route('clinic_slug')));
        $request->route()?->forgetParameter('clinic_slug');

        $reserved = array_map(
            static fn (mixed $item): string => strtolower((string) $item),
            (array) config('tenancy.web_portal_reserved_subdomains', ['www', 'admin', 'api', 'app', 'mail', 'cdn', 'static'])
        );

        if ($slug === '' || in_array($slug, $reserved, true)) {
            abort(404);
        }

        $clinic = Clinic::query()
            ->where('slug', $slug)
            ->whereNull('archived_at')
            ->first();

        if (! $clinic) {
            abort(404);
        }

        $this->tenantManager->disableCentralBypass();
        $this->tenantManager->setTenant($clinic);

        URL::defaults(['clinic_slug' => $clinic->slug]);

        $locale = $request->hasSession()
            ? (string) $request->session()->get('clinic_web_locale', 'ar')
            : 'ar';
        if (! in_array($locale, ['ar', 'en'], true)) {
            $locale = 'ar';
        }
        app()->setLocale($locale);

        View::share('currentClinic', $clinic);
        View::share('clinic', $clinic);

        if ($request->routeIs('clinic.locale', 'clinic.logout')) {
            return $next($request);
        }

        if ($clinic->status !== 'active' || $clinic->subscription_suspended_at !== null) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('العيادة متوقفة مؤقتاً لمراجعة الحساب أو الاشتراك.'),
                    'code' => 'CLINIC_SUSPENDED',
                ], 403);
            }

            return response()->view('clinic.suspended', [
                'clinic' => $clinic,
                'currentClinic' => $clinic,
            ], 403);
        }

        if (! $clinic->hasFeature('clinic-web-dashboard')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => __('ميزة لوحة تحكم العيادة للويب غير مفعلة في اشتراك العيادة الحالي.'),
                    'code' => 'FEATURE_DISABLED',
                    'feature' => 'clinic-web-dashboard',
                ], 403);
            }

            return response()->view('clinic.feature-disabled', [
                'clinic' => $clinic,
                'currentClinic' => $clinic,
                'featureKey' => 'clinic-web-dashboard',
                'featureName' => __('لوحة تحكم العيادة للويب'),
            ], 403);
        }

        return $next($request);
    }
}
