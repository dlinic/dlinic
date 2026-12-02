<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim((string) $request->input('email')));
        $status = Password::sendResetLink(['email' => $email]);

        $outcome = match ($status) {
            Password::RESET_LINK_SENT => 'sent',
            Password::RESET_THROTTLED => 'broker_throttled',
            default => 'non_existent_or_skipped',
        };

        if ($outcome !== 'sent') {
            Log::warning('security.password_reset.aborted', [
                'outcome' => $outcome,
                'email_hash' => sha1($email),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        // Always return a unified generic response to prevent account enumeration.
        return back()->with('status', __('passwords.generic_sent'));
    }
}
