<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
use Modules\Clinic\Http\Requests\SpecialtyRequest;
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
        $this->specialtyService->store($this->localizedPayload($request->validated()));

        Toastr()->success(__('specialties.success_add'));
        return redirect()->route('admin.specialties.index');
    }

    /**
     * Display the specified specialty.
     */
    public function show(Specialty $specialty)
    {
        return view('admin.specialties.show', compact('specialty'));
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
        $this->specialtyService->update($specialty, $this->localizedPayload($request->validated()));

        Toastr()->success(__('specialties.success_edit'));
        return redirect()->route('admin.specialties.index');
    }

    /**
     * Remove the specified specialty from storage.
     */
    public function destroy(Specialty $specialty)
    {
        $result = $this->specialtyService->delete($specialty);

        if ($result === 'deactivated') {
            Toastr()->warning(__('specialties.success_deactivated_instead_of_delete'));
            return redirect()->route('admin.specialties.index');
        }

        Toastr()->success(__('specialties.success_delete'));
        return redirect()->route('admin.specialties.index');
    }

    /**
     * Toggle the specialty status (Active / Inactive) via AJAX.
     */
    public function toggleStatus(Request $request, Specialty $specialty)
    {
        $updatedSpecialty = $this->specialtyService->toggleStatus($specialty, (bool) $request->is_active);

        return response()->json([
            'success' => true,
            'message' => __('admin.messages.specialty_status_changed'),
            'is_active' => $updatedSpecialty->is_active,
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
