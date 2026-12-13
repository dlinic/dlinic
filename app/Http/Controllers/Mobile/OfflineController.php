<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Services\Mobile\OfflineSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The page the app shows with no internet, and the data it shows there.
 */
class OfflineController extends Controller
{
    /** Kept on the phone by the service worker and shown in place of a page that cannot load. */
    public function page(): View
    {
        return view('mobile.offline');
    }

    public function snapshot(Request $request, OfflineSnapshotService $snapshots): JsonResponse
    {
        // A public route: the app's signed-in session is loaded here as the protected pages do.
        $session = app(\App\Services\Mobile\MobileBrowserSession::class);
        $staff = auth('staff')->user() ?? $session->resolveStaff($request);
        if ($staff instanceof \Modules\Clinic\Models\ClinicStaff && ! $staff instanceof ClinicStaff) {
            $staff = ClinicStaff::withoutGlobalScopes()->find($staff->getKey());
        }
        if ($staff instanceof ClinicStaff) {
            $canCheckIn = $staff->is_active && $staff->clinic_id && (
                strtolower((string) $staff->staff_type) === 'doctor'
                || $staff->hasPermission('check_in_patient')
                || $staff->hasPermission('manage_appointments')
            );

            return response()->json($snapshots->forStaff($staff, (bool) $canCheckIn))
                ->header('Cache-Control', 'no-store, private');
        }

        $patient = auth('patient')->user() ?? $session->resolvePatient($request);
        if ($patient instanceof \Modules\Patient\Models\Patient && ! $patient instanceof Patient) {
            $patient = Patient::withoutGlobalScopes()->find($patient->getKey());
        }
        if ($patient instanceof Patient) {
            return response()->json($snapshots->forPatient($patient))
                ->header('Cache-Control', 'no-store, private');
        }

        return response()->json(['kind' => 'guest', 'identity' => 'guest'])
            ->header('Cache-Control', 'no-store, private');
    }
}
