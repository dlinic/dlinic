<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Auth\Http\Requests\RevokeAllSessionsRequest;
use Modules\Auth\Services\Admin\MobileSessionService;

class MobileSessionController extends Controller
{
    public function __construct(protected MobileSessionService $sessions) {}

    /**
     * Display a listing of active mobile tokens, sessions and authenticated devices.
     */
    public function index(Request $request): View
    {
        return view('admin.mobile_sessions.index', $this->sessions->paginate($request->only(['token_name', 'tokenable_type'])));
    }

    /**
     * Revoke an active session token (Force Remote Logout).
     */
    public function revoke(int $id): RedirectResponse
    {
        $this->sessions->revoke($id);

        return redirect()->route('admin.mobile-sessions.index')
            ->with('success', 'تم إبطال جلسة الجهاز فوراً (Remote Logout) بنجاح ومنع وصوله للمنصة.');
    }

    /**
     * Revoke all session tokens for a specific user.
     */
    public function revokeAllForUser(RevokeAllSessionsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->sessions->revokeAll($validated['tokenable_type'], (int) $validated['tokenable_id']);

        return redirect()->route('admin.mobile-sessions.index')
            ->with('success', 'تم تسجيل الخروج الإجباري وإبطال كافة الأجهزة والجلسات المرتبطة بهذا المستخدم.');
    }
}
