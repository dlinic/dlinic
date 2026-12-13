<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MobileLoginViewController extends Controller
{
    public function __invoke(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        // Already signed in (the app's own session): no login screen on the way home.
        if (! $request->has('return_to') && ! $request->has('simulator')) {
            $session = app(\App\Services\Mobile\MobileBrowserSession::class);
            if (auth('staff')->check() || $session->resolveStaff($request)) {
                return redirect()->route('mobile.doctor-admin.dashboard');
            }
            if (auth('patient')->check() || $session->resolvePatient($request)) {
                return redirect()->route('mobile.active-doctor');
            }
        }

        $role = in_array($request->query('role'), ['patient', 'doctor'], true)
            ? $request->query('role')
            : 'patient';

        return view('mobile.auth.login', ['role' => $role]);
    }
}
