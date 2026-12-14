<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LandingContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $query = LandingContactMessage::query()->latest();

        if ($status = $request->query('status')) {
            if (in_array($status, LandingContactMessage::STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            // %, _ and backslash typed in the search box are matched as plain text.
            $search = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $messages = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => LandingContactMessage::query()->count(),
            'new' => LandingContactMessage::query()->where('status', LandingContactMessage::STATUS_NEW)->count(),
            'read' => LandingContactMessage::query()->where('status', LandingContactMessage::STATUS_READ)->count(),
            'replied' => LandingContactMessage::query()->where('status', LandingContactMessage::STATUS_REPLIED)->count(),
        ];

        return view('admin.landing_messages.index', compact('messages', 'counts'));
    }

    public function show(LandingContactMessage $message): View
    {
        if ($message->status === LandingContactMessage::STATUS_NEW) {
            $message->update([
                'status' => LandingContactMessage::STATUS_READ,
                'read_at' => $message->read_at ?? now(),
            ]);
        }

        return view('admin.landing_messages.show', compact('message'));
    }

    public function update(Request $request, LandingContactMessage $message): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(LandingContactMessage::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $update = [
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $message->admin_notes,
        ];

        if ($validated['status'] === LandingContactMessage::STATUS_READ && ! $message->read_at) {
            $update['read_at'] = now();
        }
        if ($validated['status'] === LandingContactMessage::STATUS_REPLIED && ! $message->replied_at) {
            $update['replied_at'] = now();
        }

        $message->update($update);

        return redirect()
            ->route('admin.landing-messages.show', $message)
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة الرسالة والملاحظات.' : 'Message status and notes updated.');
    }

    public function destroy(LandingContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()
            ->route('admin.landing-messages.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حذف الرسالة بنجاح.' : 'Message deleted.');
    }
}
