<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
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
use App\Services\Admin\ClinicService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Modules\Clinic\Services\FeatureService;
use Modules\Clinic\Services\PackageService;
use Modules\Clinic\Services\SpecialtyService;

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
            'account_type'  => $request->account_type,
            'specialty_id'  => $request->specialty_id,
            'package_id'    => $request->package_id,
            'app_type'      => $request->app_type,
            'contract_date' => $request->contract_date,
        ]);

        $specialties = app(SpecialtyService::class)->getAllActive();
        $packages = app(PackageService::class)->getAllActive();
        $expiringContracts = $this->clinicService->getExpiringContracts();

        return view('admin.clinics.index', compact('clinics', 'specialties', 'packages', 'expiringContracts'));
    }

    /**
     * AJAX autocomplete endpoint for clinic filter/form dropdowns.
     */
    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        $term = $request->query('q');
        $term = is_string($term) ? $term : null;

        return response()->json([
            'results' => $this->clinicService->searchDropdownOptions($term),
        ]);
    }

    /**
     * Show form for creating a new clinic.
     */
    public function create()
    {
        $specialties = app(SpecialtyService::class)->getAllActive();
        $packages = app(PackageService::class)->getAllActive();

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

        $clinic = $this->clinicService->store($this->localizedPayload($request->validated()), $request->file('logo'), $kycFiles);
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
     * Display detailed tabs view for a clinic with paginated heavy relations.
     */
    public function show(Request $request, Clinic $clinic)
    {
        $clinic->load([
            'specialty:id,name',
        ]);

        $tenantData = app(TenantManager::class)->runInDatabase(
            $clinic->getDatabaseName(),
            function () use ($clinic, $request): array {
                $can = fn (string $key): bool => \App\Support\AdminAccess::allows($request->user('web'), $key);
                $clinic->load([
                    'app' => fn ($q) => $q->select(['id', 'clinic_id', 'app_name', 'status', 'android_package_name', 'ios_bundle_id'])
                        ->when($clinic->app_type === 'workspace' || ! $can('admin.clinic-apps.view'), fn ($q) => $q->whereRaw('1 = 0')),
                    'clinicFeatures' => fn ($q) => $q->select(['id', 'clinic_id', 'feature_id', 'is_enabled', 'price'])->when(! $can('admin.clinic-features.view'), fn ($q) => $q->whereRaw('1 = 0')),
                    'clinicFeatures.feature:id,name,key',
                ]);

                $billings = $can('admin.subscriptions.view')
                    ? $clinic->billings()
                    ->select(['id', 'clinic_id', 'package_id', 'feature_id', 'invoice_type', 'amount', 'net_amount', 'billing_cycle', 'starts_at', 'ends_at', 'payment_status'])
                    ->with(['package:id,name', 'feature:id,name'])
                    ->latest('id')
                    ->simplePaginate(15, ['*'], 'billings_page')
                    ->withQueryString()
                    : new \Illuminate\Pagination\Paginator([], 15);

                // Refunds: the latest subscription that can still be refunded through the platform
                // gateway, and every refund made for this clinic (through the gateway or by hand).
                $refundableSubscription = null;
                $refundHistory = collect();
                if ($can('admin.subscriptions.view')) {
                    $refundableSubscription = \Modules\Payment\Models\ClinicBilling::withoutGlobalScopes()
                        ->subscriptions()
                        ->where('clinic_id', $clinic->id)
                        ->whereIn('payment_status', ['paid', 'partially_refunded'])
                        ->with('package:id,name')
                        ->latest('id')
                        ->first(['id', 'clinic_id', 'package_id', 'amount', 'net_amount', 'refunded_amount', 'payment_status', 'paymob_transaction_id', 'starts_at', 'ends_at']);

                    $attempts = \Modules\Payment\Models\ClinicBillingRefundAttempt::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->latest('id')
                        ->limit(50)
                        ->get(['id', 'clinic_billing_id', 'amount', 'currency', 'reason', 'status', 'initiated_by_id', 'error_message', 'created_at']);
                    $byHand = \Modules\Payment\Models\ClinicBilling::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->whereIn('payment_status', ['refunded', 'partially_refunded'])
                        ->whereNotIn('id', $attempts->pluck('clinic_billing_id')->filter()->all())
                        ->latest('id')
                        ->limit(50)
                        ->get(['id', 'refunded_amount', 'net_amount', 'amount', 'refund_reason', 'refunded_at', 'updated_at']);

                    $refundHistory = $attempts->map(fn ($a) => [
                        'billing_id' => (int) $a->clinic_billing_id,
                        'amount' => (float) $a->amount,
                        'reason' => (string) $a->reason,
                        'status' => (string) $a->status,
                        'via' => 'gateway',
                        'by_id' => $a->initiated_by_id ? (int) $a->initiated_by_id : null,
                        'error' => $a->error_message,
                        'at' => $a->created_at,
                    ])->concat($byHand->map(fn ($b) => [
                        'billing_id' => (int) $b->id,
                        'amount' => (float) ($b->refunded_amount ?: ($b->net_amount > 0 ? $b->net_amount : $b->amount)),
                        'reason' => (string) $b->refund_reason,
                        'status' => 'succeeded',
                        'via' => 'manual',
                        'by_id' => null,
                        'error' => null,
                        'at' => $b->refunded_at ?: $b->updated_at,
                    ]))->sortByDesc(fn ($row) => $row['at']?->getTimestamp() ?? 0)->values();
                }

                $activityLogs = $can('admin.clinics.activity')
                    ? $clinic->activityLogs()
                    ->select(['id', 'clinic_id', 'causer_type', 'causer_id', 'action', 'description', 'created_at'])
                    ->with('causer')
                    ->latest('id')
                    ->simplePaginate(20, ['*'], 'activity_page')
                    ->withQueryString()
                    : new \Illuminate\Pagination\Paginator([], 15);

                $branches = $can('admin.branches.view')
                    ? $clinic->branches()
                    ->select(['id', 'clinic_id', 'name', 'phone', 'address', 'status', 'google_maps_url'])
                    ->latest('id')
                    ->paginate(15, ['*'], 'branches_page')
                    ->withQueryString()
                    : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

                $staffMembers = $can('admin.clinics.staff')
                    ? $clinic->staff()
                    ->select(['id', 'clinic_id', 'role_id', 'name', 'staff_type', 'phone', 'email', 'specialty', 'is_active'])
                    ->with('role:id,name')
                    ->latest('id')
                    ->paginate(15, ['*'], 'staff_page')
                    ->withQueryString()
                    : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

                $patients = $can('admin.clinics.patients')
                    ? $clinic->patients()
                    ->select(['id', 'clinic_id', 'name', 'phone', 'gender', 'created_at'])
                    ->latest('id')
                    ->paginate(15, ['*'], 'patients_page')
                    ->withQueryString()
                    : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

                $appointments = $can('admin.clinics.appointments')
                    ? $clinic->appointments()
                    ->select(['id', 'clinic_id', 'patient_id', 'appointment_date', 'start_time', 'consultation_type', 'status'])
                    ->with('patient:id,name')
                    ->orderByDesc('appointment_date')
                    ->orderByDesc('start_time')
                    ->paginate(15, ['*'], 'appointments_page')
                    ->withQueryString()
                    : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

                $branchesCount = $can('admin.branches.view') ? $branches->total() : 0;
                $staffCount = $can('admin.clinics.staff') ? $staffMembers->total() : 0;
                $patientsCount = $can('admin.clinics.patients') ? $patients->total() : 0;
                $appointmentsCount = $can('admin.clinics.appointments') ? $appointments->total() : 0;

                $doctorsList = $can('admin.clinic-payment-gateways.view')
                    ? $clinic->staff()
                    ->where('staff_type', 'doctor')
                    ->select(['id', 'clinic_id', 'name', 'specialty'])
                    ->orderBy('name')
                    ->get()
                    : collect();

                $selectedDoctorId = $request->query('doctor_id');
                if (! $selectedDoctorId || ! $doctorsList->contains('id', (int) $selectedDoctorId)) {
                    $selectedDoctorId = $doctorsList->first()?->id;
                }

                $paymobGateway = $selectedDoctorId
                    ? \Modules\Payment\Models\ClinicPaymentGateway::select([
                        'id',
                        'clinic_id',
                        'clinic_staff_id',
                        'is_active',
                        'integration_id_card',
                        'integration_id_wallet',
                        'iframe_id',
                        'extra_settings',
                        'test_verified_at',
                    ])
                        ->where('clinic_id', $clinic->id)
                        ->where('clinic_staff_id', $selectedDoctorId)
                        ->where('gateway_name', 'paymob')
                        ->first()
                    : null;

                $hasOnlinePaymentFeature = $can('admin.clinic-payment-gateways.view')
                    ? ($clinic->relationLoaded('clinicFeatures')
                        ? $clinic->clinicFeatures->contains(fn ($cf) => $cf->is_enabled && ($cf->feature?->key === 'online-payments'))
                        : $clinic->hasFeature('online-payments'))
                    : false;

                $paymobGatewayResolved = true;

                return compact(
                    'billings',
                    'activityLogs',
                    'branchesCount',
                    'staffCount',
                    'patientsCount',
                    'appointmentsCount',
                    'branches',
                    'staffMembers',
                    'patients',
                    'appointments',
                    'doctorsList',
                    'selectedDoctorId',
                    'paymobGateway',
                    'paymobGatewayResolved',
                    'hasOnlinePaymentFeature',
                    'refundableSubscription',
                    'refundHistory'
                );
            }
        );

        $allFeatures = \App\Support\AdminAccess::allows($request->user('web'), 'admin.clinic-features.view')
            ? app(FeatureService::class)->getAllActive() : collect();
        $packages = \App\Support\AdminAccess::allows($request->user('web'), 'admin.clinics.change-package')
            ? app(PackageService::class)->getAllActive() : collect();
        $workspaceQrSvg = ($clinic->app_type === 'workspace'
            && $clinic->status === 'active'
            && \App\Support\AdminAccess::allows($request->user('web'), 'admin.clinic-apps.view'))
            ? app(\App\Services\Admin\WorkspaceService::class)->buildQrImageSvg($clinic)
            : null;

        // Names of the admins who made the refunds (they live in the central database).
        $refundAdminIds = collect($tenantData['refundHistory'] ?? [])->pluck('by_id')->filter()->unique()->values()->all();
        $refundAdmins = $refundAdminIds !== [] ? \App\Models\User::whereIn('id', $refundAdminIds)->pluck('name', 'id') : collect();

        return view('admin.clinics.show', array_merge(
            compact('refundAdmins'),
            compact('clinic', 'allFeatures', 'packages', 'workspaceQrSvg'),
            $tenantData
        ));
    }

    /**
     * Show form for editing clinic & doctor owner details.
     */
    public function edit(Clinic $clinic)
    {
        $doctorStaff = null;

        app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, &$doctorStaff): void {
            $clinic->load([
                'activeSubscription' => fn ($q) => $q->select([
                    'clinic_billing.id',
                    'clinic_billing.clinic_id',
                    'clinic_billing.package_id',
                ])->with('package:id,name'),
            ]);

            $doctorStaff = $clinic->staff()
                ->select([
                    'id',
                    'clinic_id',
                    'medical_syndicate_number',
                    'medical_license_number',
                    'kyc_status',
                    'syndicate_card_path',
                    'medical_license_path',
                    'facility_license_path',
                ])
                ->where('staff_type', 'doctor')
                ->first();
        });
        $specialties = app(SpecialtyService::class)->getAllActive();
        $packages = app(PackageService::class)->getAllActive();
        $doctorStaffLoaded = true;

        return view('admin.clinics.edit', compact('clinic', 'specialties', 'packages', 'doctorStaff', 'doctorStaffLoaded'));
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

        $this->clinicService->update($clinic, $this->localizedPayload($request->validated()), $request->file('logo'), $kycFiles);

        toastr()->success(__('clinics.success_edit'));
        return redirect()->route('admin.clinics.index');
    }

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['name_en', 'doctor_name_en', 'description_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }

    /**
     * Delete clinic if no operational, financial, or historical data exists.
     */
    public function destroy(Clinic $clinic)
    {
        $result = $this->clinicService->deleteWithBlockers($clinic);

        if (! $result['deleted']) {
            $blockersList = collect($result['blockers'] ?? [])
                ->map(fn (array $b): string => "{$b['label']} ({$b['count']})")
                ->implode('، ');

            $message = $blockersList !== ''
                ? __('clinics.cannot_delete_has_data_details', ['blockers' => $blockersList])
                : __('clinics.cannot_delete_has_data');

            toastr()->error($message);

            return redirect()->route('admin.clinics.index')
                ->with('clinic_deletion_blockers', $result['blockers'] ?? []);
        }

        toastr()->success(__('clinics.success_delete'));
        return redirect()->route('admin.clinics.index');
    }

    /**
     * Archive and suspend a clinic as the primary safe alternative to deletion.
     */
    public function archive(Clinic $clinic)
    {
        $this->clinicService->archive($clinic);

        toastr()->success(__('clinics.success_archive'));

        return redirect()->back();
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
        $package = Package::select(['id', 'name', 'price'])->findOrFail($request->validated('package_id'));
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
        $package = Package::select(['id', 'name'])->findOrFail($data['package_id']);
        $disableFeatureIds = $data['disable_feature_ids'] ?? [];

        $this->clinicService->confirmPackageChange($clinic, $package, $disableFeatureIds);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('admin.messages.clinic_package_applied'),
            ]);
        }

        toastr()->success(__('admin.messages.clinic_package_applied'));
        return redirect()->back();
    }

    /**
     * Toggle a specific Feature Flag for a clinic from clinic details view.
     */
    public function toggleFeature(ToggleClinicFeatureRequest $request, Clinic $clinic, Feature $feature)
    {
        $isEnabled = (bool) $request->is_enabled;

        try {
            $clinicFeature = app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $feature, $isEnabled): \Modules\Clinic\Models\ClinicFeature {
                $existingClinicFeature = \Modules\Clinic\Models\ClinicFeature::select(['id', 'price'])
                    ->where('clinic_id', $clinic->id)
                    ->where('feature_id', $feature->id)
                    ->first();

                $price = $existingClinicFeature ? (float) $existingClinicFeature->price : (float) $feature->price;

                return app(\App\Services\Admin\ClinicFeatureService::class)->toggleClinicFeature([
                    'clinic_id' => $clinic->id,
                    'feature_id' => $feature->id,
                    'is_enabled' => $isEnabled,
                    'price' => $price,
                    'notes' => $isEnabled ? null : __('admin.messages.feature_disabled_from_clinic'),
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => collect($exception->errors())->flatten()->first() ?? __('clinics.alert_error_change'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('clinics.feature_status_updated'),
            'is_enabled' => $clinicFeature->is_enabled,
        ]);
    }

    /**
     * Promote a workspace clinic one-way to white-label with conscious confirmation.
     */
    public function changeAppType(ChangeClinicAppTypeRequest $request, Clinic $clinic)
    {
        if ($clinic->app_type === 'white_label') {
            toastr()->error(__('admin.messages.whitelabel_cannot_downgrade'));
            return redirect()->back()->withErrors([
                'app_type' => __('admin.messages.whitelabel_cannot_downgrade'),
            ]);
        }

        $this->clinicService->changeAppType($clinic, 'white_label');

        toastr()->success(__('admin.messages.whitelabel_upgraded_success'));
        return redirect()->back();
    }

    /**
     * Regenerate the workspace QR token for a clinic (Revoke).
     */
    public function regenerateQrToken(Clinic $clinic, \Modules\Clinic\Services\WorkspaceService $workspaceService)
    {
        if ($clinic->app_type !== 'workspace') {
            toastr()->error(__('admin.messages.qr_workspace_only'));
            return redirect()->back();
        }

        if ($clinic->status !== 'active') {
            toastr()->error(__('admin.messages.qr_active_clinic_only'));
            return redirect()->back();
        }

        $workspaceService->regenerateQrToken($clinic);

        toastr()->success(__('admin.messages.qr_regenerated'));
        return redirect()->back();
    }

    /**
     * Update the workspace custom short code for a clinic.
     */
    public function updateShortCode(UpdateClinicShortCodeRequest $request, Clinic $clinic)
    {
        if ($clinic->app_type !== 'workspace') {
            toastr()->error(__('admin.messages.short_code_workspace_only'));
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
        $hasDoctor = app(TenantManager::class)->runInDatabase(
            $clinic->getDatabaseName(),
            fn (): bool => $clinic->staff()->where('staff_type', 'doctor')->exists()
        );

        if (! $hasDoctor) {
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
