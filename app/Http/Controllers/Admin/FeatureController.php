<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeatureRequest;
use App\Models\Feature;
use App\Services\Admin\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
        $this->featureService->store($request->validated());

        toastr()->success(__('features.success_add'));
        return redirect()->route('admin.features.index');
    }

    /**
     * Display the specified feature with associated packages and clinics.
     */
    public function show(Feature $feature)
    {
        $feature->load(['packages', 'clinics']);
        return view('admin.features.show', compact('feature'));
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
        $this->featureService->update($feature, $request->validated());

        toastr()->success(__('features.success_edit'));
        return redirect()->route('admin.features.index');
    }

    /**
     * Remove the specified feature from storage if not in use.
     */
    public function destroy(Feature $feature)
    {
        $deleted = $this->featureService->delete($feature);

        if (!$deleted) {
            toastr()->error(__('features.cannot_delete_in_use'));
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
        if (Gate::has('features.edit') && !Gate::allows('features.edit')) {
            return response()->json(['success' => false, 'message' => 'غير مسموح'], 403);
        }

        $updatedFeature = $this->featureService->toggleStatus($feature, (bool) $request->is_active);

        return response()->json([
            'success'   => true,
            'message'   => 'تم تغيير حالة الميزة بنجاح',
            'is_active' => $updatedFeature->is_active,
        ]);
    }
}
