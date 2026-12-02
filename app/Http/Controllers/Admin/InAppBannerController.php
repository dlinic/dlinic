<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InAppBanner;
use App\Support\LocalizationSanitizer;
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
        $validated = $this->localizedPayload($request->validated());

        $this->bannerService->store($validated, $request->file('image'), $request->boolean('is_active'));

        return redirect()->route('admin.banners.index')
            ->with('success', __('admin.messages.banner_created'));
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
        $validated = $this->localizedPayload($request->validated());

        $this->bannerService->update($banner, $validated, $request->file('image'), $request->boolean('is_active'));

        return redirect()->route('admin.banners.index')
            ->with('success', __('admin.messages.banner_updated'));
    }

    /**
     * Remove the specified banner from storage.
     */
    public function destroy(InAppBanner $banner): RedirectResponse
    {
        $this->bannerService->delete($banner);

        return redirect()->route('admin.banners.index')
            ->with('success', __('admin.messages.banner_deleted'));
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(InAppBanner $banner): RedirectResponse
    {
        $statusMessage = $this->bannerService->toggle($banner)
            ? __('admin.messages.banner_enabled')
            : __('admin.messages.banner_disabled');

        return redirect()->back()
            ->with('success', $statusMessage);
    }

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['title_en', 'subtitle_en', 'badge_text_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
