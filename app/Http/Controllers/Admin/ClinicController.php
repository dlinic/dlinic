<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\ClinicRequest;
use Modules\Clinic\Http\Requests\PreviewPackageChangeRequest;
use Modules\Clinic\Http\Requests\ChangePackageRequest;
use Modules\Clinic\Http\Requests\ToggleClinicFeatureRequest;
use Modules\Clinic\Http\Requests\ChangeClinicAppTypeRequest;
use Modules\Clinic\Http\Requests\UpdateClinicShortCodeRequest;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Specialty;
use App\Services\Admin\ClinicService;
use Illuminate\Http\Request;

class ClinicController extends Controller
{
    protected ClinicService $clinicService;

    public function __construct(ClinicService $clinicService)
    {
        $this->clinicService = $clinicService;
    }

    /**
     * Display listing of clinics with search, filters and pagination.
     */
    public function index(Request $request)
    {
        $clinics = $this->clinicService->getPaginated([
            'search'        => $request->search,
            'status'        => $request->status,
            'specialty_id'  => $request->specialty_id,
            'package_id'    => $request->package_id,
            'app_type'      => $request->app_type,
            'contract_date' => $request->contract_date,
        ]);

        $specialties = Specialty::active()->select(['id', 'name'])->orderBy('name')->get();
        $packages = Package::active()->select(['id', 'name', 'price'])->orderBy('name')->get();
        $expiringContracts = $this->clinicService->getExpiringContracts();

        return view('admin.clinics.index', compact('clinics', 'specialties', 'packages', 'expiringContracts'));
    }

    /**
     * Show form for creating a new clinic.
     */
    public function create()
    {
        $specialties = Specialty::active()->select(['id', 'name'])->orderBy('name')->get();
        $packages = Package::active()->select(['id', 'name', 'price'])->orderBy('name')->get();

        return view('admin.clinics.create', compact('specialties', 'packages'));
    }

    /**
     * Store newly created clinic and associated Doctor Owner.
     */
    public function store(ClinicRequest $request)
    {
        $kycFiles = [
            'syndicate_card'   => $request->file('syndicate_card'),
            'medical_license'  => $request->file('medical_license'),
            'facility_license' => $request->file('facility_license'),
        ];

        $clinic = $this->clinicService->store($request->validated(), $request->file('logo'), $kycFiles);
        $temporaryPassword = $this->clinicService->getLastGeneratedDoctorPassword();

        if ($temporaryPassword) {
            session()->flash('doctor_initial_credentials', [
                'clinic_name'        => $clinic->name,
                'doctor_name'        => $clinic->doctor_name,
                'doctor_phone'       => $clinic->doctor_phone,
                'temporary_password' => $temporaryPassword,
                'dispatched'         => $this->clinicService->wasLastTemporaryPasswordDispatched(),
            ]);
        }

        toastr()->success(__('clinics.success_add'));
        return redirect()->route('admin.clinics.index');
    }

    /**
     * Display detailed tabs view for a clinic.
     */
    public function show(Clinic $clinic)
    {
        $clinic->load([
            'specialty:id,name',
            'billings:id,clinic_id,package_id,amount,billing_cycle,starts_at,ends_at,payment_status',
            'billings.package:id,name',
            'app:id,clinic_id,app_name,status,android_package_name,ios_bundle_id',
            'branches:id,clinic_id,name,phone,address,status,google_maps_url',
            'staff:id,clinic_id,role_id,name,staff_type,phone,email,specialty,is_active',
            'staff.role:id,name',
            'patients:id,clinic_id,name,phone,gender,created_at',
            'appointments:id,clinic_id,patient_id,appointment_date,start_time,type,status',
            'appointments.patient:id,name',
            'clinicFeatures:id,clinic_id,feature_id,is_enabled,price',
            'clinicFeatures.feature:id,name,key',
            'activityLogs:id,clinic_id,causer_type,causer_id,action,description,created_at',
            'activityLogs.causer',
        ]);

        $allFeatures = Feature::active()->select(['id', 'name', 'key', 'price'])->get();
        $packages = Package::active()->select(['id', 'name', 'price'])->get();

        return view('admin.clinics.show', compact('clinic', 'allFeatures', 'packages'));
    }

    /**
     * Show form for editing clinic & doctor owner details.
     */
    public function edit(Clinic $clinic)
    {
        $clinic->load([
            'activeSubscription' => fn ($q) => $q->select([
                'clinic_billing.id',
                'clinic_billing.clinic_id',
                'clinic_billing.package_id',
            ])->with('package:id,name'),
        ]);
        $specialties = Specialty::active()->select(['id', 'name'])->orderBy('name')->get();
        $packages = Package::active()->select(['id', 'name', 'price'])->orderBy('name')->get();

        return view('admin.clinics.edit', compact('clinic', 'specialties', 'packages'));
    }

    /**
     * Update clinic & doctor owner details.
     */
    public function update(ClinicRequest $request, Clinic $clinic)
    {
        $kycFiles = [
            'syndicate_card'   => $request->file('syndicate_card'),
            'medical_license'  => $request->file('medical_license'),
            'facility_license' => $request->file('facility_license'),
        ];

        $this->clinicService->update($clinic, $request->validated(), $request->file('logo'), $kycFiles);

        toastr()->success(__('clinics.success_edit'));
        return redirect()->route('admin.clinics.index');
    }

    /**
     * Delete clinic if no operational data exists.
     */
    public function destroy(Clinic $clinic)
    {
        $deleted = $this->clinicService->delete($clinic);

        if (!$deleted) {
            toastr()->error(__('clinics.cannot_delete_has_data'));
            return redirect()->route('admin.clinics.index');
        }

        toastr()->success(__('clinics.success_delete'));
        return redirect()->route('admin.clinics.index');
    }

    /**
     * Toggle status (active/suspended) of clinic via AJAX.
     */
    public function toggleStatus(Request $request, Clinic $clinic)
    {
        $status = $request->status === 'active' ? 'active' : 'suspended';
        $updatedClinic = $this->clinicService->toggleStatus($clinic, $status);

        return response()->json([
            'success' => true,
            'message' => __('clinics.status_updated'),
            'status'  => $updatedClinic->status,
        ]);
    }

    /**
     * Preview package change features list before confirming.
     */
    public function previewPackageChange(PreviewPackageChangeRequest $request, Clinic $clinic)
    {
        $package = Package::findOrFail($request->validated('package_id'));
        $preview = $this->clinicService->previewPackageChange($clinic, $package);

        return response()->json([
            'success'                  => true,
            'new_package'              => $preview['new_package'],
            'to_be_activated'          => $preview['to_be_activated'],
            'to_remain_active'         => $preview['to_remain_active'],
            'candidates_for_disabling' => $preview['candidates_for_disabling'],
        ]);
    }

    /**
     * Confirm package change: activate new package features & disable confirmed candidate features.
     */
    public function changePackage(ChangePackageRequest $request, Clinic $clinic)
    {
        $data = $request->validated();
        $package = Package::findOrFail($data['package_id']);
        $disableFeatureIds = $data['disable_feature_ids'] ?? [];

        $this->clinicService->confirmPackageChange($clinic, $package, $disableFeatureIds);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تطبيق قالب الباقة الجديدة وتحديث ميزات العيادة بنجاح.',
            ]);
        }

        toastr()->success('تم تطبيق قالب الباقة الجديدة وتحديث ميزات العيادة بنجاح.');
        return redirect()->back();
    }

    /**
     * Toggle a specific Feature Flag for a clinic from clinic details view.
     */
    public function toggleFeature(ToggleClinicFeatureRequest $request, Clinic $clinic, Feature $feature)
    {
        $clinicFeature = ClinicFeature::firstOrNew([
            'clinic_id'  => $clinic->id,
            'feature_id' => $feature->id,
        ]);

        $isEnabled = (bool) $request->is_enabled;
        $clinicFeature->is_enabled = $isEnabled;
        $clinicFeature->price = $clinicFeature->price ?? $feature->price;
        if ($isEnabled) {
            $clinicFeature->enabled_at = now();
        } else {
            $clinicFeature->disabled_at = now();
        }
        $clinicFeature->save();

        return response()->json([
            'success'    => true,
            'message'    => __('clinics.feature_status_updated'),
            'is_enabled' => $clinicFeature->is_enabled,
        ]);
    }

    /**
     * Change clinic app type manually with a conscious confirmation.
     */
    public function changeAppType(ChangeClinicAppTypeRequest $request, Clinic $clinic)
    {
        $oldType = $clinic->app_type;
        $newType = $oldType === 'white_label' ? 'workspace' : 'white_label';

        $this->clinicService->changeAppType($clinic, $newType);

        toastr()->success("تم تغيير نوع تطبيق العيادة بنجاح إلى " . ($newType === 'workspace' ? 'Workspace' : 'White-label'));
        return redirect()->back();
    }

    /**
     * Regenerate the workspace QR token for a clinic (Revoke).
     */
    public function regenerateQrToken(Clinic $clinic, \Modules\Clinic\Services\WorkspaceService $workspaceService)
    {
        if ($clinic->app_type !== 'workspace') {
            toastr()->error('لا يمكن توليد QR إلا لعيادة من نوع Workspace.');
            return redirect()->back();
        }

        if ($clinic->status !== 'active') {
            toastr()->error('يجب أن تكون العيادة نشطة لتوليد وعرض رمز QR.');
            return redirect()->back();
        }

        $workspaceService->regenerateQrToken($clinic);

        toastr()->success('تم إعادة توليد رمز QR وإبطال الرمز القديم بنجاح.');
        return redirect()->back();
    }

    /**
     * Update the workspace custom short code for a clinic.
     */
    public function updateShortCode(UpdateClinicShortCodeRequest $request, Clinic $clinic)
    {
        if ($clinic->app_type !== 'workspace') {
            toastr()->error('لا يمكن تعيين كود قصير إلا لعيادة من نوع Workspace.');
            return redirect()->back();
        }

        $clinic->update([
            'workspace_short_code' => $request->validated('workspace_short_code'),
        ]);

        // Invalidate matrix and app config caching
        \Modules\Clinic\Services\ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        toastr()->success(__('clinics.success_short_code_updated'));
        return redirect()->back();
    }

    /**
     * Reset the Doctor Owner's temporary password and force change on next login.
     */
    public function resetDoctorPassword(Clinic $clinic)
    {
        if (! $clinic->doctorOwner()) {
            toastr()->error(__('clinics.doctor_owner_not_found'));
            return redirect()->back();
        }

        $result = $this->clinicService->resetDoctorPassword($clinic);

        session()->flash('doctor_initial_credentials', [
            'clinic_name'        => $clinic->name,
            'doctor_name'        => $result['staff']->name,
            'doctor_phone'       => $result['staff']->phone,
            'temporary_password' => $result['temporary_password'],
            'dispatched'         => $result['dispatched'],
        ]);

        toastr()->success(__('clinics.doctor_password_reset_success'));
        return redirect()->back();
    }
}
