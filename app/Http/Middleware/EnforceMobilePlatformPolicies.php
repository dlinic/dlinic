<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceMobilePlatformPolicies
{
    public function handle(Request $request, Closure $next): Response
    {
        $isMobilePage = $request->is('mobile/*') || $request->path() === '/';
        if ((! $isMobilePage && ! $request->is('api/*')) || $request->is('api/v1/app/version-check')
            || $request->is('mobile/logout') || $request->is('api/v1/auth/logout')
            || $request->is('*webhook*') || $request->is('*callback*')
            || $request->is('api/v1/payments/webhook*') || $request->is('mobile/payments/callback*')) {
            return $next($request);
        }

        if (! PlatformSetting::isMaintenanceMode() || PlatformSetting::isBypassed($request)) {
            if ($request->is('api/*') && ! $request->is('api/v1/app/version-check')) {
                $clientVersion = (string) $request->header('X-App-Version', '');
                if ($clientVersion !== '') {
                    $platform = strtolower((string) $request->header('X-App-Platform', 'android'));
                    if ($platform === 'web') $platform = 'android';
                    $appType = strtolower((string) $request->header('X-App-Type', 'patient'));
                    $rule = \App\Models\AppVersion::where('is_active', true)
                        ->where(fn ($q) => $q->where('platform', $platform)->orWhere('platform', 'all'))
                        ->where(fn ($q) => $q->where('app_type', $appType)->orWhere('app_type', 'unified'))
                        ->orderByRaw('CASE WHEN platform = ? THEN 1 ELSE 2 END', [$platform])
                        ->orderByRaw('CASE WHEN app_type = ? THEN 1 ELSE 2 END', [$appType])
                        ->first();
                    if ($rule && $rule->evaluateUpdate($clientVersion)['force_update']) {
                        return response()->json([
                            'success' => false,
                            'code' => 'APP_VERSION_UNSUPPORTED',
                            'message' => $rule->update_message ?: __('يرجى تحديث التطبيق للمتابعة.'),
                            'min_supported_version' => $rule->min_supported_version,
                            'latest_version' => $rule->latest_version,
                            'store_url' => $platform === 'ios' ? $rule->app_store_url : ($rule->google_play_url ?: $rule->app_store_url),
                        ], 426);
                    }
                }
            }

            return $next($request);
        }

        $message = PlatformSetting::getMaintenanceMessage();
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'code' => 'MOBILE_MAINTENANCE',
                'message' => $message,
                'maintenance_mode' => true,
            ], 503);
        }

        return response()->view('mobile.maintenance', [
            'maintenanceMessage' => $message,
            'endTime' => PlatformSetting::get('mobile_maintenance_end_time'),
        ], 503);
    }
}
