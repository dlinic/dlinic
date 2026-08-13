<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SpecialtyRequest;
use App\Models\Specialty;
use App\Services\Admin\SpecialtyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SpecialtyController extends Controller
{
    protected $specialtyService;

    /**
     * SpecialtyController constructor.
     *
     * @param SpecialtyService $specialtyService
     */
    public function __construct(SpecialtyService $specialtyService)
    {
        $this->specialtyService = $specialtyService;
    }

    /**
     * Display a listing of the medical specialties.
     */
    public function index(Request $request)
    {
        $specialties = $this->specialtyService->getPaginated([
            'search' => $request->search,
            'status' => $request->status,
        ]);

        return view('admin.specialties.index', compact('specialties'));
    }

    /**
     * Show the form for creating a new specialty.
     */
    public function create()
    {
        return view('admin.specialties.create');
    }

    /**
     * Store a newly created specialty in storage.
     */
    public function store(SpecialtyRequest $request)
    {
        $this->specialtyService->store($request->validated());

        Toastr()->success(__('specialties.success_add'));
        return redirect()->route('admin.specialties.index');
    }

    /**
     * Show the form for editing the specified specialty.
     */
    public function edit(Specialty $specialty)
    {
        return view('admin.specialties.edit', compact('specialty'));
    }

    /**
     * Update the specified specialty in storage.
     */
    public function update(SpecialtyRequest $request, Specialty $specialty)
    {
        $this->specialtyService->update($specialty, $request->validated());

        Toastr()->success(__('specialties.success_edit'));
        return redirect()->route('admin.specialties.index');
    }

    /**
     * Remove the specified specialty from storage.
     */
    public function destroy(Specialty $specialty)
    {
        $deleted = $this->specialtyService->delete($specialty);

        if (!$deleted) {
            Toastr()->error(__('specialties.cannot_delete_in_use'));
            return redirect()->route('admin.specialties.index');
        }

        Toastr()->success(__('specialties.success_delete'));
        return redirect()->route('admin.specialties.index');
    }

    /**
     * Toggle the specialty status (Active / Inactive) via AJAX.
     */
    public function toggleStatus(Request $request, $id)
    {
        if (!Gate::allows('specialties.edit')) {
            return response()->json(['success' => false, 'message' => 'غير مسموح'], 403);
        }

        $specialty = $this->specialtyService->toggleStatus($id, (bool) $request->is_active);

        if (!$specialty) {
            return response()->json(['success' => false, 'message' => 'التخصص الطبي غير موجود.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تغيير الحالة بنجاح',
            'is_active' => $specialty->is_active,
        ]);
    }
}
