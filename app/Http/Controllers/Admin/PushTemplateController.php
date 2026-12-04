<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Notification\Http\Requests\UpdatePushTemplateRequest;
use App\Models\PushNotificationTemplate;
use Modules\Notification\Services\PushTemplateService;

class PushTemplateController extends Controller
{
    public function __construct(protected PushTemplateService $templateService) {}
    /**
     * Display a listing of automatic push notification triggers.
     */
    public function index(Request $request): View
    {
        $templates = $this->templateService->paginate($request->only(['audience', 'status']));

        return view('admin.push_templates.index', compact('templates'));
    }

    /**
     * Show the form for editing the specified template.
     */
    public function edit(PushNotificationTemplate $pushTemplate): View
    {
        return view('admin.push_templates.edit', compact('pushTemplate'));
    }

    /**
     * Update the specified template in storage.
     */
    public function update(UpdatePushTemplateRequest $request, PushNotificationTemplate $pushTemplate): RedirectResponse
    {
        $validated = $this->localizedPayload($request->validated());
        $this->templateService->update($pushTemplate, $validated, $request->boolean('is_active'));

        return redirect()->route('admin.push-templates.index')
            ->with('success', __('admin.messages.push_template_updated'));
    }

    /**
     * Toggle the active status of a template.
     */
    public function toggleStatus(PushNotificationTemplate $pushTemplate): RedirectResponse
    {
        $statusMessage = $this->templateService->toggle($pushTemplate)
            ? __('admin.messages.push_template_enabled')
            : __('admin.messages.push_template_disabled');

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
        foreach (['name_en', 'title_template_en', 'body_template_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
