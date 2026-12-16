<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingItem;
use App\Models\PlatformSetting;
use App\Services\LandingPageService;
use Database\Seeders\LandingPageSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __construct(
        private readonly LandingPageService $landingPageService,
    ) {}

    public function index(Request $request): View
    {
        $settings = $this->landingPageService->getSettings();
        $sections = $this->landingPageService->getSectionsConfig($settings);
        $items = $this->landingPageService->getGroupedItems(onlyActive: false);
        $activeTab = (string) $request->query('tab', 'general');

        return view('admin.landing_page.index', compact(
            'settings',
            'sections',
            'items',
            'activeTab'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $tab = (string) $request->input('_tab', 'general');

        $rules = [
            'landing_enabled' => ['nullable', 'boolean'],
            'landing_default_theme' => ['nullable', Rule::in(['light', 'dark'])],
            'landing_contact_email' => ['nullable', 'email', 'max:160'],
            'landing_google_play_url' => ['nullable', 'url', 'max:500'],
            'landing_app_store_url' => ['nullable', 'url', 'max:500'],
            'landing_direct_apk_url' => ['nullable', 'url', 'max:500'],
            'landing_privacy_url' => ['nullable', 'string', 'max:500', self::safeLinkRule()],
            'landing_terms_url' => ['nullable', 'string', 'max:500', self::safeLinkRule()],
            'landing_refund_url' => ['nullable', 'string', 'max:500', self::safeLinkRule()],
            'landing_color_primary' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_primary_hover' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_accent' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_bg_light' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_card_light' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_text_light' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_bg_dark' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_card_dark' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_text_dark' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_logo_path' => ['nullable', 'image', 'max:2048'],
            'landing_logo_dark_path' => ['nullable', 'image', 'max:2048'],
            'landing_favicon_path' => ['nullable', 'image', 'max:1024'],
            'landing_og_image_path' => ['nullable', 'image', 'max:2048'],
            'landing_hero_image_light' => ['nullable', 'image', 'max:4096'],
            'landing_hero_image_dark' => ['nullable', 'image', 'max:4096'],
        ];

        $request->validate($rules);

        $defaults = LandingPageService::defaultSettings();
        $payload = [];

        foreach ($request->except(['_token', '_method', '_tab', 'landing_logo_path', 'landing_logo_dark_path', 'landing_favicon_path', 'landing_og_image_path', 'landing_hero_image_light', 'landing_hero_image_dark']) as $key => $val) {
            if ($key === 'sections' || array_key_exists($key, $defaults)) {
                $payload[$key] = $val;
            }
        }

        $files = [
            'landing_logo_path' => $request->file('landing_logo_path'),
            'landing_logo_dark_path' => $request->file('landing_logo_dark_path'),
            'landing_favicon_path' => $request->file('landing_favicon_path'),
            'landing_og_image_path' => $request->file('landing_og_image_path'),
            'landing_hero_image_light' => $request->file('landing_hero_image_light'),
            'landing_hero_image_dark' => $request->file('landing_hero_image_dark'),
        ];

        $this->landingPageService->updateSettings($payload, $files);

        return redirect()
            ->route('admin.landing-page.index', ['tab' => $tab])
            ->with('success', app()->getLocale() === 'ar' ? 'تم حفظ إعدادات صفحة الهبوط بنجاح.' : 'Landing page settings saved successfully.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $tab = (string) $request->input('_tab', 'features');

        $validated = $request->validate([
            'section' => ['required', Rule::in(LandingItem::SECTIONS)],
            'title_ar' => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'subtitle_ar' => ['nullable', 'string', 'max:255'],
            'subtitle_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'link_url' => ['nullable', 'string', 'max:500', self::safeLinkRule()],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'image_file_dark' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = $request->hasFile('image_file')
            ? $this->landingPageService->storePublicImage($request->file('image_file'), 'uploads')
            : null;
        $imagePathDark = $request->hasFile('image_file_dark')
            ? $this->landingPageService->storePublicImage($request->file('image_file_dark'), 'uploads')
            : null;

        LandingItem::create([
            'section' => $validated['section'],
            'title_ar' => $validated['title_ar'] ?? null,
            'title_en' => $validated['title_en'] ?? null,
            'subtitle_ar' => $validated['subtitle_ar'] ?? null,
            'subtitle_en' => $validated['subtitle_en'] ?? null,
            'description_ar' => $validated['description_ar'] ?? null,
            'description_en' => $validated['description_en'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'image_path' => $imagePath,
            'image_path_dark' => $imagePathDark,
            'link_url' => $validated['link_url'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        LandingPageService::forgetCache();

        return redirect()
            ->route('admin.landing-page.index', ['tab' => $tab])
            ->with('success', app()->getLocale() === 'ar' ? 'تمت إضافة العنصر بنجاح.' : 'Item added successfully.');
    }

    public function updateItem(Request $request, LandingItem $item): RedirectResponse
    {
        $tab = (string) $request->input('_tab', 'features');

        $validated = $request->validate([
            'title_ar' => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'subtitle_ar' => ['nullable', 'string', 'max:255'],
            'subtitle_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'link_url' => ['nullable', 'string', 'max:500', self::safeLinkRule()],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'image_file_dark' => ['nullable', 'image', 'max:4096'],
        ]);

        $updateData = [
            'title_ar' => $validated['title_ar'] ?? $item->title_ar,
            'title_en' => $validated['title_en'] ?? $item->title_en,
            'subtitle_ar' => $validated['subtitle_ar'] ?? $item->subtitle_ar,
            'subtitle_en' => $validated['subtitle_en'] ?? $item->subtitle_en,
            'description_ar' => $validated['description_ar'] ?? $item->description_ar,
            'description_en' => $validated['description_en'] ?? $item->description_en,
            'icon' => $validated['icon'] ?? $item->icon,
            'link_url' => $validated['link_url'] ?? $item->link_url,
            'sort_order' => (int) ($validated['sort_order'] ?? $item->sort_order),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $item->is_active,
        ];

        if ($request->hasFile('image_file')) {
            $this->landingPageService->deleteOldUploadedFile($item->image_path);
            $updateData['image_path'] = $this->landingPageService->storePublicImage($request->file('image_file'), 'uploads');
        }

        if ($request->hasFile('image_file_dark')) {
            $this->landingPageService->deleteOldUploadedFile($item->image_path_dark);
            $updateData['image_path_dark'] = $this->landingPageService->storePublicImage($request->file('image_file_dark'), 'uploads');
        }

        $item->update($updateData);
        LandingPageService::forgetCache();

        return redirect()
            ->route('admin.landing-page.index', ['tab' => $tab])
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث العنصر بنجاح.' : 'Item updated successfully.');
    }

    public function toggleItem(Request $request, LandingItem $item): RedirectResponse
    {
        $tab = (string) $request->input('_tab', 'features');
        $item->update(['is_active' => ! $item->is_active]);
        LandingPageService::forgetCache();

        return redirect()
            ->route('admin.landing-page.index', ['tab' => $tab])
            ->with('success', app()->getLocale() === 'ar' ? 'تم تغيير حالة العنصر.' : 'Item status updated.');
    }

    public function destroyItem(Request $request, LandingItem $item): RedirectResponse
    {
        $tab = (string) $request->input('_tab', 'features');
        $this->landingPageService->deleteOldUploadedFile($item->image_path);
        $this->landingPageService->deleteOldUploadedFile($item->image_path_dark);
        $item->delete();
        LandingPageService::forgetCache();

        return redirect()
            ->route('admin.landing-page.index', ['tab' => $tab])
            ->with('success', app()->getLocale() === 'ar' ? 'تم حذف العنصر.' : 'Item deleted.');
    }

    public function resetDefaults(Request $request): RedirectResponse
    {
        $tab = (string) $request->input('_tab', 'general');
        foreach (LandingPageService::defaultSettings() as $key => $value) {
            PlatformSetting::set($key, (string) $value);
        }

        if ($request->boolean('reset_items', false)) {
            LandingItem::query()->delete();
            (new LandingPageSeeder())->run();
        }

        LandingPageService::forgetCache();

        return redirect()
            ->route('admin.landing-page.index', ['tab' => $tab])
            ->with('success', app()->getLocale() === 'ar' ? 'تمت استعادة الإعدادات الافتراضية.' : 'Default settings restored.');
    }

    /**
     * A link shown on the public page: a path on this site or an http(s) address, never a
     * "javascript:" or "data:" link that would run code in a visitor's browser.
     */
    private static function safeLinkRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $link = trim((string) $value);
            if ($link === '' || $link === '#' || str_starts_with($link, '#')) {
                return;
            }
            $isPath = str_starts_with($link, '/') && ! str_starts_with($link, '//');
            $isWeb = (bool) preg_match('~^https?://[^\s]+$~i', $link);
            if (! $isPath && ! $isWeb) {
                $fail(__('الرابط يجب أن يبدأ بـ https:// أو / .'));
            }
        };
    }
}
