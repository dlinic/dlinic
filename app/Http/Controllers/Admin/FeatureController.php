<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
use Modules\Clinic\Http\Requests\FeatureRequest;
use App\Models\Feature;
use App\Services\Admin\FeatureService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class FeatureController extends Controller
{
    protected $featureService;

    public function __construct(FeatureService $featureService)
    {
        $this->featureService = $featureService;
    }

    /**
     * Display a listing of the features catalog.
     */
    public function index(Request $request)
    {
        $features = $this->featureService->getPaginated([
            'search'     => $request->search,
            'status'     => $request->status,
            'price_type' => $request->price_type,
        ]);

        return view('admin.features.index', compact('features'));
    }

    /**
     * Show the form for creating a new feature.
     */
    public function create()
    {
        return view('admin.features.create');
    }

    /**
     * Store a newly created feature in storage.
     */
    public function store(FeatureRequest $request)
    {
        $this->featureService->store($this->localizedPayload($request->validated()));

        toastr()->success(__('features.success_add'));
        return redirect()->route('admin.features.index');
    }

    /**
     * Display the specified feature with associated packages and clinics.
     */
    public function show(Feature $feature)
    {
        $packages = $feature->packages()
            ->select(['packages.id', 'packages.name', 'packages.price'])
            ->orderBy('packages.name')
            ->paginate(15, ['*'], 'packages_page')
            ->withQueryString();

        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
            $clinics = $feature->clinics()
                ->select(['clinics.id', 'clinics.name', 'clinics.doctor_name'])
                ->orderBy('clinics.name')
                ->paginate(15, ['*'], 'clinics_page')
                ->withQueryString();
        } else {
            $matchingClinicIds = [];
            $tenantManager->forEachDatabase(function () use ($feature, &$matchingClinicIds): void {
                $ids = \Modules\Clinic\Models\ClinicFeature::withoutGlobalScopes()
                    ->where('feature_id', $feature->id)
                    ->pluck('clinic_id')
                    ->all();
                foreach ($ids as $cId) {
                    $matchingClinicIds[(int) $cId] = true;
                }
            });

            $uniqueClinicIds = array_keys($matchingClinicIds);
            $clinics = $uniqueClinicIds !== []
                ? \App\Models\Clinic::select(['id', 'name', 'doctor_name', 'database_name'])
                    ->whereIntegerInRaw('id', $uniqueClinicIds)
                    ->orderBy('name')
                    ->paginate(15, ['*'], 'clinics_page')
                    ->withQueryString()
                : (new LengthAwarePaginator(
                    [],
                    0,
                    15,
                    LengthAwarePaginator::resolveCurrentPage('clinics_page'),
                    [
                        'path' => LengthAwarePaginator::resolveCurrentPath(),
                        'pageName' => 'clinics_page',
                    ]
                ))->withQueryString();

            if ($clinics->isNotEmpty()) {
                $pivotsByClinicId = [];
                foreach ($clinics->getCollection()->groupBy(fn ($c): string => $c->getDatabaseName()) as $dbName => $dbClinics) {
                    $pageDbClinicIds = $dbClinics->pluck('id')->all();
                    $tenantManager->runInDatabase((string) $dbName, function () use ($feature, $pageDbClinicIds, &$pivotsByClinicId): void {
                        $rows = \Modules\Clinic\Models\ClinicFeature::withoutGlobalScopes()
                            ->where('feature_id', $feature->id)
                            ->whereIn('clinic_id', $pageDbClinicIds)
                            ->pluck('is_enabled', 'clinic_id');
                        foreach ($rows as $cId => $isEnabled) {
                            $pivotsByClinicId[(int) $cId] = (bool) $isEnabled;
                        }
                    });
                }

                foreach ($clinics->getCollection() as $clinic) {
                    $clinic->setRelation('pivot', (object) [
                        'is_enabled' => $pivotsByClinicId[(int) $clinic->id] ?? false,
                    ]);
                }
            }
        }

        return view('admin.features.show', compact('feature', 'packages', 'clinics'));
    }

    /**
     * Show the form for editing the specified feature.
     */
    public function edit(Feature $feature)
    {
        return view('admin.features.edit', compact('feature'));
    }

    /**
     * Update the specified feature in storage.
     */
    public function update(FeatureRequest $request, Feature $feature)
    {
        $this->featureService->update($feature, $this->localizedPayload($request->validated()));

        toastr()->success(__('features.success_edit'));
        return redirect()->route('admin.features.index');
    }

    /**
     * Remove the specified feature from storage if not in use.
     */
    public function destroy(Feature $feature)
    {
        $result = $this->featureService->delete($feature);

        if ($result === 'deactivated') {
            toastr()->warning(__('features.success_deactivated_instead_of_delete'));
            return redirect()->route('admin.features.index');
        }

        toastr()->success(__('features.success_delete'));
        return redirect()->route('admin.features.index');
    }

    /**
     * Toggle system-wide feature status via AJAX.
     */
    public function toggleStatus(Request $request, Feature $feature)
    {
        $updatedFeature = $this->featureService->toggleStatus($feature, (bool) $request->is_active);

        return response()->json([
            'success'   => true,
            'message'   => __('admin.messages.feature_status_changed'),
            'is_active' => $updatedFeature->is_active,
        ]);
    }

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['name_en', 'description_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
