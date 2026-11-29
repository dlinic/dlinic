<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\ClinicFeatureRequest;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Http\Request;

class ClinicFeatureController extends Controller
{
    protected ClinicFeatureService $clinicFeatureService;

    public function __construct(ClinicFeatureService $clinicFeatureService)
    {
        $this->clinicFeatureService = $clinicFeatureService;
    }

    /**
     * Display the main Feature Flags management dashboard for all clinics.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'clinic_id', 'feature_id', 'is_enabled']);
        $clinicFeatures = $this->clinicFeatureService->getPaginatedClinicFeatures($filters, 10);

        $clinics = Clinic::select(['id', 'name', 'doctor_name'])->orderBy('name')->get();
        $features = Feature::select(['id', 'name', 'key'])->orderBy('name')->get();

        $selectedClinic = null;
        $clinicMatrix = [];
        if ($request->filled('clinic_id')) {
            $selectedClinicId = (int) $request->clinic_id;
            $selectedClinic = $clinics->firstWhere('id', $selectedClinicId)
                ?? Clinic::select(['id', 'name', 'doctor_name'])->find($selectedClinicId);
            if ($selectedClinic) {
                $clinicMatrix = $this->clinicFeatureService->getClinicFeaturesMatrix($selectedClinic);
            }
        }

        return view('admin.clinic_features.index', compact(
            'clinicFeatures',
            'clinics',
            'features',
            'filters',
            'selectedClinic',
            'clinicMatrix'
        ));
    }

    /**
     * AJAX endpoint to fetch feature matrix for a specific clinic.
     */
    public function getByClinic(Clinic $clinic)
    {
        $matrix = $this->clinicFeatureService->getClinicFeaturesMatrix($clinic);

        return response()->json([
            'success' => true,
            'clinic'  => [
                'id'          => $clinic->id,
                'name'        => $clinic->name,
                'doctor_name' => $clinic->doctor_name,
            ],
            'matrix'  => $matrix,
        ]);
    }

    /**
     * Toggle or update a feature flag for a specific clinic.
     */
    public function toggleFeature(ClinicFeatureRequest $request)
    {
        $clinicFeature = $this->clinicFeatureService->toggleClinicFeature($request->validated());

        if ($request->ajax()) {
            return response()->json([
                'success'        => true,
                'message'        => __('features.status_changed_successfully'),
                'clinic_feature' => $clinicFeature,
            ]);
        }

        toastr()->success(__('features.status_changed_successfully'));
        return redirect()->back();
    }
}
