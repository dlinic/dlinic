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
        $staff = auth('staff')->user();
        if ($staff instanceof ClinicStaff) {
            $canCheckIn = $staff->is_active && $staff->clinic_id && (
                strtolower((string) $staff->staff_type) === 'doctor'
                || $staff->hasPermission('check_in_patient')
                || $staff->hasPermission('manage_appointments')
            );

            return response()->json($snapshots->forStaff($staff, (bool) $canCheckIn))
                ->header('Cache-Control', 'no-store, private');
        }

        $patient = auth('patient')->user();
        if ($patient instanceof Patient) {
            return response()->json($snapshots->forPatient($patient))
                ->header('Cache-Control', 'no-store, private');
        }

        return response()->json(['kind' => 'guest', 'identity' => 'guest'])
            ->header('Cache-Control', 'no-store, private');
    }
}
