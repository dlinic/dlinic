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
                    // Same matching as /api/v1/app/version-check, read from its 5-minute cache
                    // (not one database query on every API request).
                    // A clinic's own app follows that clinic's minimum version; the Dlinic app the platform rules.
                    $versions = app(\Modules\Clinic\Services\AppVersionService::class);
                    $whiteLabelApp = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->forRequest($request);
                    $result = $whiteLabelApp !== null
                        ? $versions->checkWhiteLabelApp($whiteLabelApp, $platform, $clientVersion)
                        : $versions->check($platform, $appType, $clientVersion);
                    if ($result && ! empty($result['force_update'])) {
                        return response()->json([
                            'success' => false,
                            'code' => 'APP_VERSION_UNSUPPORTED',
                            'message' => ($result['message'] ?? null) ?: __('يرجى تحديث التطبيق للمتابعة.'),
                            'min_supported_version' => $result['min_supported_version'] ?? null,
                            'latest_version' => $result['latest_version'] ?? null,
                            'store_url' => $result['store_url'] ?? null,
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
