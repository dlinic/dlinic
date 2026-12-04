<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClinicRecordRequest;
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
        $filters = $request->validate([
            'token_name' => ['nullable', 'string', 'max:255'],
            'tokenable_type' => ['nullable', 'string', 'max:255'],
        ]);

        return view('admin.mobile_sessions.index', $this->sessions->paginate($filters));
    }

    /**
     * Revoke an active session token (Force Remote Logout).
     */
    public function revoke(ClinicRecordRequest $request, int $id): RedirectResponse
    {
        $clinicId = (int) $request->validated('clinic_id');
        $this->sessions->revoke($id, $clinicId, auth('web')->id());

        return redirect()->route('admin.mobile-sessions.index')
            ->with('success', __('admin.messages.session_revoked'));
    }

    /**
     * Revoke all session tokens for a specific user.
     */
    public function revokeAllForUser(RevokeAllSessionsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $clinicId = isset($validated['clinic_id']) && $validated['clinic_id'] !== null ? (int) $validated['clinic_id'] : null;

        $this->sessions->revokeAll($validated['tokenable_type'], (int) $validated['tokenable_id'], $clinicId, auth('web')->id());

        return redirect()->route('admin.mobile-sessions.index')
            ->with('success', __('admin.messages.all_sessions_revoked'));
    }
}
