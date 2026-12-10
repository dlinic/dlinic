<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AppContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin screen for the app's welcome texts and the default texts new clinics start with.
 */
class AppContentController extends Controller
{
    public function __construct(private readonly AppContentService $appContent) {}

    public function index(Request $request): View
    {
        $group = $request->query('group') === 'clinic' ? 'clinic' : 'welcome';

        return view('admin.app_content.index', [
            'group' => $group,
            'fields' => array_filter(AppContentService::FIELDS, fn ($field) => $field[0] === $group),
            'values' => $this->appContent->values(),
            'builtIn' => $this->appContent->builtInTexts(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (array_keys(AppContentService::FIELDS) as $key) {
            foreach (AppContentService::LOCALES as $locale) {
                $rules["content.{$key}.{$locale}"] = ['nullable', 'string', 'max:5000'];
            }
        }
        $validated = $request->validate($rules);

        // Only the fields of the open tab are submitted; keep the other tab's texts as they are.
        $current = $this->appContent->values();
        $this->appContent->update(array_replace_recursive($current, $validated['content'] ?? []));

        return redirect()
            ->route('admin.app-content.index', ['group' => $request->input('group') === 'clinic' ? 'clinic' : 'welcome'])
            ->with('success', __('admin.app_content.saved'));
    }
}
