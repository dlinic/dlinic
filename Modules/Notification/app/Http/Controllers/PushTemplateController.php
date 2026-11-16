<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Notification\Http\Requests\UpdatePushTemplateRequest;
use Modules\Notification\Models\PushNotificationTemplate;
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
        $validated = $request->validated();
        $this->templateService->update($pushTemplate, $validated, $request->has('is_active'));

        return redirect()->route('admin.push-templates.index')
            ->with('success', 'تم تحديث قالب الإشعار التلقائي بنجاح.');
    }

    /**
     * Toggle the active status of a template.
     */
    public function toggleStatus(PushNotificationTemplate $pushTemplate): RedirectResponse
    {
        $statusText = $this->templateService->toggle($pushTemplate) ? 'تفعيل' : 'تعطيل';

        return redirect()->back()
            ->with('success', "تم {$statusText} قالب الإشعار بنجاح.");
    }
}
