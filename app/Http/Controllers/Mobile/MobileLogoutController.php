<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileBrowserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MobileLogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        // The app's own links sign out with a plain GET; a link or image on another website
        // must not sign the patient out (the browser marks such requests "cross-site").
        if ($request->isMethod('GET') && $request->headers->get('Sec-Fetch-Site') === 'cross-site') {
            return redirect('/mobile/home');
        }

        try {
            app(MobileBrowserSession::class)->revoke($request);

            if (auth()->guard('web')->check()) {
                auth()->guard('web')->logout();
            }

            // Sanctum guards (patient & staff) resolve to RequestGuard which does not have ->logout()
            if (auth()->guard('patient')->check()) {
                $patient = auth()->guard('patient')->user();
                if ($patient && method_exists($patient, 'currentAccessToken') && $patient->currentAccessToken()) {
                    $patient->currentAccessToken()->delete();
                }
                if (method_exists(auth()->guard('patient'), 'forgetUser')) {
                    auth()->guard('patient')->forgetUser();
                }
            }

            if (auth()->guard('staff')->check()) {
                $staff = auth()->guard('staff')->user();
                if ($staff && method_exists($staff, 'currentAccessToken') && $staff->currentAccessToken()) {
                    $staff->currentAccessToken()->delete();
                }
                if (method_exists(auth()->guard('staff'), 'forgetUser')) {
                    auth()->guard('staff')->forgetUser();
                }
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } catch (\Throwable $e) {
            Log::warning('[MobileLogout] Handled logout exception.');
        }

        $clinicId = $request->query('clinic_id');
        $params = ($clinicId && is_scalar($clinicId) && preg_match('/^[1-9][0-9]*$/', (string) $clinicId))
            ? ['clinic_id' => $clinicId]
            : [];

        return redirect()->route('mobile.login', $params);
    }
}
