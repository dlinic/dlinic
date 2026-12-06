<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Services\Mobile\WhiteLabelAppResolver;
use App\Support\NativeShellIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Http\Resources\AppVersionCheckResource;
use Modules\Clinic\Services\AppVersionService;

class AppVersionCheckController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected AppVersionService $versions,
        protected WhiteLabelAppResolver $whiteLabelApps,
    ) {}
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

        // The installed app reports its real version in its user agent; the page's
        // version meta only reflects the server, so prefer the app's own report.
        $shell = NativeShellIdentity::fromRequest($request);
        if ($shell !== null) {
            $clientVersion = $shell->version;
        }

        $whiteLabelApp = $this->whiteLabelApps->forRequest($request);
        $result = $whiteLabelApp !== null
            ? $this->versions->checkWhiteLabelApp($whiteLabelApp, $platform, $clientVersion)
            : $this->versions->check($platform, $appType, $clientVersion);

        $isMaintenance = \App\Models\PlatformSetting::isMaintenanceMode();
        $isBypassed = \App\Models\PlatformSetting::isBypassed($request);
        $maintenanceActive = $isMaintenance && ! $isBypassed;
        $maintenanceMessage = $maintenanceActive ? \App\Models\PlatformSetting::getMaintenanceMessage() : null;

        if (! $result) {
            $result = [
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
            ];
        } else {
            $result['maintenance_mode'] = $maintenanceActive;
            $result['maintenance_message'] = $maintenanceMessage;
        }

        return $this->moduleApiResponse([
            'success' => true,
            'data'    => (new AppVersionCheckResource($result))->resolve($request),
        ]);
    }
}
