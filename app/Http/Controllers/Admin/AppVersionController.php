<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use App\Support\LocalizationSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Clinic\Http\Requests\AppVersionRequest;
use Modules\Clinic\Services\AppVersionService;

class AppVersionController extends Controller
{
    public function __construct(protected AppVersionService $versions) {}
    /**
     * Display a listing of configured app versions.
     */
    public function index(Request $request): View
    {
        $versions = $this->versions->paginate();

        return view('admin.app_versions.index', compact('versions'));
    }

    /**
     * Show form for creating a new version rule.
     */
    public function create(): View
    {
        return view('admin.app_versions.create');
    }

    /**
     * Store a newly created version rule.
     */
    public function store(AppVersionRequest $request): RedirectResponse
    {
        $this->versions->store($this->localizedPayload($request->validated()));

        toastr()->success(__('admin.messages.app_version_added'));

        return redirect()->route('admin.app-versions.index');
    }

    /**
     * Show form for editing an existing version rule.
     */
    public function edit(AppVersion $appVersion): View
    {
        return view('admin.app_versions.edit', compact('appVersion'));
    }

    /**
     * Update existing version rule.
     */
    public function update(AppVersionRequest $request, AppVersion $appVersion): RedirectResponse
    {
        $this->versions->update($appVersion, $this->localizedPayload($request->validated()));

        toastr()->success(__('admin.messages.app_version_updated'));

        return redirect()->route('admin.app-versions.index');
    }

    /**
     * Toggle force update status quickly.
     */
    public function toggleForce(Request $request, AppVersion $appVersion): JsonResponse|RedirectResponse
    {
        $appVersion = $this->versions->toggleForce($appVersion);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'         => true,
                'is_force_update' => $appVersion->is_force_update,
                'message'         => __('admin.messages.app_version_force_toggled'),
            ]);
        }

        toastr()->success(__('admin.messages.app_version_force_toggled_short'));
        return back();
    }

    /**
     * Toggle active status.
     */
    public function toggleActive(Request $request, AppVersion $appVersion): JsonResponse|RedirectResponse
    {
        $appVersion = $this->versions->toggleActive($appVersion);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'   => true,
                'is_active' => $appVersion->is_active,
                'message'   => __('admin.messages.app_version_active_toggled'),
            ]);
        }

        toastr()->success(__('admin.messages.app_version_active_toggled_short'));
        return back();
    }

    /**
     * Remove version rule.
     */
    public function destroy(AppVersion $appVersion): RedirectResponse
    {
        $this->versions->delete($appVersion);

        toastr()->success(__('admin.messages.app_version_deleted'));

        return redirect()->route('admin.app-versions.index');
    }

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['update_title_en', 'update_message_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
