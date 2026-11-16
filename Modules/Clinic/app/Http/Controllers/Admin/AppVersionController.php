<?php

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Models\AppVersion;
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
        $this->versions->store($request->validated());

        toastr()->success('تمت إضافة إعدادات إصدار التطبيق بنجاح.');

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
        $this->versions->update($appVersion, $request->validated());

        toastr()->success('تم تحديث إعدادات إصدار التطبيق بنجاح.');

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
                'message'         => 'تم تغيير حالة التحديث الإجباري بنجاح.',
            ]);
        }

        toastr()->success('تم تغيير حالة التحديث الإجباري.');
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
                'message'   => 'تم تغيير حالة التفعيل بنجاح.',
            ]);
        }

        toastr()->success('تم تغيير حالة تفعيل الإصدار.');
        return back();
    }

    /**
     * Remove version rule.
     */
    public function destroy(AppVersion $appVersion): RedirectResponse
    {
        $this->versions->delete($appVersion);

        toastr()->success('تم حذف قاعدة الإصدار بنجاح.');

        return redirect()->route('admin.app-versions.index');
    }
}
