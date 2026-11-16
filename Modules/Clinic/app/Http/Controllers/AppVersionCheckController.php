<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Clinic\Models\AppVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppVersionCheckController extends Controller
{
    /**
     * Check mobile application version against platform version policy.
     *
     * GET /api/v1/app/version-check
     */
    public function check(Request $request): JsonResponse
    {
        $platform      = strtolower((string) ($request->query('platform') ?: 'android'));
        if ($platform === 'web') {
            $platform = 'android';
        }
        $appType       = strtolower((string) ($request->query('app_type') ?: 'patient'));
        $clientVersion = (string) ($request->query('version') ?: '1.0.0');

        $versionRule = AppVersion::where('is_active', true)
            ->where(function ($q) use ($platform) {
                $q->where('platform', $platform)
                  ->orWhere('platform', 'all');
            })
            ->where(function ($q) use ($appType) {
                $q->where('app_type', $appType)
                  ->orWhere('app_type', 'unified');
            })
            ->orderByRaw("CASE WHEN platform = ? THEN 1 ELSE 2 END", [$platform])
            ->orderByRaw("CASE WHEN app_type = ? THEN 1 ELSE 2 END", [$appType])
            ->first();

        $isMaintenance = \App\Models\PlatformSetting::isMaintenanceMode();
        $isBypassed = \App\Models\PlatformSetting::isBypassed($request);
        $maintenanceActive = $isMaintenance && ! $isBypassed;
        $maintenanceMessage = $maintenanceActive ? \App\Models\PlatformSetting::getMaintenanceMessage() : null;

        if (! $versionRule) {
            return response()->json([
                'success' => true,
                'data'    => [
                    'force_update'          => false,
                    'update_available'      => false,
                    'client_version'        => $clientVersion,
                    'min_supported_version' => $clientVersion,
                    'latest_version'        => $clientVersion,
                    'store_url'             => null,
                    'title'                 => null,
                    'message'               => null,
                    'maintenance_mode'      => $maintenanceActive,
                    'maintenance_message'   => $maintenanceMessage,
                ],
            ]);
        }

        $result = $versionRule->evaluateUpdate($clientVersion);
        $result['maintenance_mode'] = $maintenanceActive;
        $result['maintenance_message'] = $maintenanceMessage;

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }
}
