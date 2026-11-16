<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Notification\Models\PushNotificationTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PushTemplateController extends Controller
{
    /**
     * Display a listing of automatic push notification triggers.
     */
    public function index(Request $request): View
    {
        PushNotificationTemplate::seedDefaultTemplates();

        $query = PushNotificationTemplate::query()->latest();

        if ($request->filled('audience')) {
            $query->where('target_audience', $request->input('audience'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $templates = $query->paginate(10)->withQueryString();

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
    public function update(Request $request, PushNotificationTemplate $pushTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'title_template'  => ['required', 'string', 'max:255'],
            'body_template'   => ['required', 'string', 'max:1000'],
            'target_audience' => ['required', 'in:patient,doctor,all'],
            'is_active'       => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->has('is_active');

        $pushTemplate->update($validated);

        return redirect()->route('admin.push-templates.index')
            ->with('success', 'تم تحديث قالب الإشعار التلقائي بنجاح.');
    }

    /**
     * Toggle the active status of a template.
     */
    public function toggleStatus(PushNotificationTemplate $pushTemplate): RedirectResponse
    {
        $pushTemplate->update([
            'is_active' => ! $pushTemplate->is_active,
        ]);

        $statusText = $pushTemplate->is_active ? 'تفعيل' : 'تعطيل';

        return redirect()->back()
            ->with('success', "تم {$statusText} قالب الإشعار بنجاح.");
    }
}
