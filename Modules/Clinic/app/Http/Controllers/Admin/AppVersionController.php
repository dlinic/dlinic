<?php

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Models\AppVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppVersionController extends Controller
{
    /**
     * Display a listing of configured app versions.
     */
    public function index(Request $request): View
    {
        $versions = AppVersion::latest()->paginate(10);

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
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'              => ['required', 'in:android,ios,all'],
            'app_type'              => ['required', 'in:patient,doctor,unified'],
            'min_supported_version' => ['required', 'string', 'max:20'],
            'latest_version'        => ['required', 'string', 'max:20'],
            'is_force_update'       => ['nullable', 'boolean'],
            'google_play_url'       => ['nullable', 'url', 'max:255'],
            'app_store_url'         => ['nullable', 'url', 'max:255'],
            'update_title'          => ['nullable', 'string', 'max:191'],
            'update_message'        => ['nullable', 'string', 'max:1000'],
            'is_active'             => ['nullable', 'boolean'],
        ], [
            'platform.required'              => 'يرجى تحديد نظام التشغيل.',
            'app_type.required'              => 'يرجى تحديد نوع التطبيق.',
            'min_supported_version.required' => 'رقم الإصدار الأدنى المدعوم مطلوب.',
            'latest_version.required'        => 'رقم أحدث إصدار متاح مطلوب.',
        ]);

        $validated['is_force_update'] = $request->boolean('is_force_update');
        $validated['is_active']       = $request->boolean('is_active', true);

        AppVersion::create($validated);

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
    public function update(Request $request, AppVersion $appVersion): RedirectResponse
    {
        $validated = $request->validate([
            'platform'              => ['required', 'in:android,ios,all'],
            'app_type'              => ['required', 'in:patient,doctor,unified'],
            'min_supported_version' => ['required', 'string', 'max:20'],
            'latest_version'        => ['required', 'string', 'max:20'],
            'is_force_update'       => ['nullable', 'boolean'],
            'google_play_url'       => ['nullable', 'url', 'max:255'],
            'app_store_url'         => ['nullable', 'url', 'max:255'],
            'update_title'          => ['nullable', 'string', 'max:191'],
            'update_message'        => ['nullable', 'string', 'max:1000'],
            'is_active'             => ['nullable', 'boolean'],
        ], [
            'platform.required'              => 'يرجى تحديد نظام التشغيل.',
            'app_type.required'              => 'يرجى تحديد نوع التطبيق.',
            'min_supported_version.required' => 'رقم الإصدار الأدنى المدعوم مطلوب.',
            'latest_version.required'        => 'رقم أحدث إصدار متاح مطلوب.',
        ]);

        $validated['is_force_update'] = $request->boolean('is_force_update');
        $validated['is_active']       = $request->boolean('is_active', true);

        $appVersion->update($validated);

        toastr()->success('تم تحديث إعدادات إصدار التطبيق بنجاح.');

        return redirect()->route('admin.app-versions.index');
    }

    /**
     * Toggle force update status quickly.
     */
    public function toggleForce(Request $request, AppVersion $appVersion): JsonResponse|RedirectResponse
    {
        $appVersion->update([
            'is_force_update' => ! $appVersion->is_force_update,
        ]);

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
        $appVersion->update([
            'is_active' => ! $appVersion->is_active,
        ]);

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
        $appVersion->delete();

        toastr()->success('تم حذف قاعدة الإصدار بنجاح.');

        return redirect()->route('admin.app-versions.index');
    }
}
