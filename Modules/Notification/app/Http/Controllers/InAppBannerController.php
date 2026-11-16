<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Notification\Models\InAppBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InAppBannerController extends Controller
{
    /**
     * Display a listing of mobile hero banners.
     */
    public function index(Request $request): View
    {
        $query = InAppBanner::with('clinic')->ordered();

        if ($request->filled('clinic_id')) {
            $query->where('clinic_id', $request->input('clinic_id'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('subtitle', 'like', "%{$search}%");
            });
        }

        $banners = $query->paginate(15)->withQueryString();
        $clinics = Clinic::orderBy('name')->get();

        return view('admin.banners.index', compact('banners', 'clinics'));
    }

    /**
     * Show the form for creating a new banner.
     */
    public function create(): View
    {
        $clinics = Clinic::orderBy('name')->get();

        return view('admin.banners.create', compact('clinics'));
    }

    /**
     * Store a newly created banner in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_id'        => ['nullable', 'exists:clinics,id'],
            'title'            => ['required', 'string', 'max:255'],
            'subtitle'         => ['nullable', 'string', 'max:500'],
            'badge_text'       => ['nullable', 'string', 'max:50'],
            'image'            => ['nullable', 'image', 'max:4096'],
            'image_path'       => ['nullable', 'string', 'max:500'],
            'link_type'        => ['required', 'in:none,route,url,doctor,service'],
            'link_action'      => ['nullable', 'string', 'max:255'],
            'background_color' => ['nullable', 'string', 'max:30'],
            'display_order'    => ['nullable', 'integer', 'min:0'],
            'is_active'        => ['nullable', 'boolean'],
            'start_date'       => ['nullable', 'date'],
            'end_date'         => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('banners', 'public');
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['background_color'] = $validated['background_color'] ?? '#10b981';
        $validated['display_order'] = (int) ($validated['display_order'] ?? 0);

        InAppBanner::create($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم إنشاء بنر الصفحة الرئيسية بنجاح.');
    }

    /**
     * Show the form for editing the specified banner.
     */
    public function edit(InAppBanner $banner): View
    {
        $clinics = Clinic::orderBy('name')->get();

        return view('admin.banners.edit', compact('banner', 'clinics'));
    }

    /**
     * Update the specified banner in storage.
     */
    public function update(Request $request, InAppBanner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_id'        => ['nullable', 'exists:clinics,id'],
            'title'            => ['required', 'string', 'max:255'],
            'subtitle'         => ['nullable', 'string', 'max:500'],
            'badge_text'       => ['nullable', 'string', 'max:50'],
            'image'            => ['nullable', 'image', 'max:4096'],
            'image_path'       => ['nullable', 'string', 'max:500'],
            'link_type'        => ['required', 'in:none,route,url,doctor,service'],
            'link_action'      => ['nullable', 'string', 'max:255'],
            'background_color' => ['nullable', 'string', 'max:30'],
            'display_order'    => ['nullable', 'integer', 'min:0'],
            'is_active'        => ['nullable', 'boolean'],
            'start_date'       => ['nullable', 'date'],
            'end_date'         => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        if ($request->hasFile('image')) {
            if ($banner->image_path && Storage::disk('public')->exists($banner->image_path)) {
                Storage::disk('public')->delete($banner->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('banners', 'public');
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['background_color'] = $validated['background_color'] ?? '#10b981';
        $validated['display_order'] = (int) ($validated['display_order'] ?? 0);

        $banner->update($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم تحديث بيانات البنر بنجاح.');
    }

    /**
     * Remove the specified banner from storage.
     */
    public function destroy(InAppBanner $banner): RedirectResponse
    {
        if ($banner->image_path && Storage::disk('public')->exists($banner->image_path)) {
            Storage::disk('public')->delete($banner->image_path);
        }

        $banner->delete();

        return redirect()->route('admin.banners.index')
            ->with('success', 'تم حذف البنر بنجاح.');
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(InAppBanner $banner): RedirectResponse
    {
        $banner->update([
            'is_active' => ! $banner->is_active,
        ]);

        $statusText = $banner->is_active ? 'تفعيل' : 'تعطيل';

        return redirect()->back()
            ->with('success', "تم {$statusText} البنر بنجاح.");
    }
}
