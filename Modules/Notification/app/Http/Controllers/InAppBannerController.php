<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Notification\Models\InAppBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Notification\Http\Requests\InAppBannerRequest;
use Modules\Notification\Services\InAppBannerService;

class InAppBannerController extends Controller
{
    public function __construct(protected InAppBannerService $bannerService) {}
    /**
     * Display a listing of mobile hero banners.
     */
    public function index(Request $request): View
    {
        $banners = $this->bannerService->paginate($request->only(['clinic_id', 'status', 'search']));
        $clinics = $this->bannerService->clinics();

        return view('admin.banners.index', compact('banners', 'clinics'));
    }

    /**
     * Show the form for creating a new banner.
     */
    public function create(): View
    {
        $clinics = $this->bannerService->clinics();

        return view('admin.banners.create', compact('clinics'));
    }

    /**
     * Store a newly created banner in storage.
     */
    public function store(InAppBannerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->bannerService->store($validated, $request->file('image'), $request->has('is_active'));

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم إنشاء بنر الصفحة الرئيسية بنجاح.');
    }

    /**
     * Show the form for editing the specified banner.
     */
    public function edit(InAppBanner $banner): View
    {
        $clinics = $this->bannerService->clinics();

        return view('admin.banners.edit', compact('banner', 'clinics'));
    }

    /**
     * Update the specified banner in storage.
     */
    public function update(InAppBannerRequest $request, InAppBanner $banner): RedirectResponse
    {
        $validated = $request->validated();

        $this->bannerService->update($banner, $validated, $request->file('image'), $request->has('is_active'));

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم تحديث بيانات البنر بنجاح.');
    }

    /**
     * Remove the specified banner from storage.
     */
    public function destroy(InAppBanner $banner): RedirectResponse
    {
        $this->bannerService->delete($banner);

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم حذف البنر بنجاح.');
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(InAppBanner $banner): RedirectResponse
    {
        $statusText = $this->bannerService->toggle($banner) ? 'تفعيل' : 'تعطيل';

        return redirect()->back()
            ->with('success', "تم {$statusText} البنر بنجاح.");
    }
}
