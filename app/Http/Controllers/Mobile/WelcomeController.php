<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    /**
     * Resolves the initial entry point for mobile visitors.
     */
    public function index(Request $request): RedirectResponse
    {
        // If patient is authenticated via web/patient guard, proceed to active doctor screen
        if (auth('patient')->check() || auth()->check()) {
            return redirect()->route('mobile.active-doctor');
        }

        // Check if user has already seen the onboarding walkthrough
        if ($request->cookie('myclinic_has_seen_onboarding') === '1') {
            return redirect()->route('mobile.login');
        }

        return redirect()->route('mobile.onboarding');
    }

    /**
     * Displays the interactive onboarding and application features walkthrough.
     */
    public function onboarding(Request $request): View
    {
        $clinic = $this->resolveActiveClinic($request);

        return view('mobile.onboarding.welcome', compact('clinic'));
    }

    /**
     * Displays the authentication gateway & workspace selection welcome screen.
     */
    public function authWelcome(Request $request): View
    {
        $clinic = $this->resolveActiveClinic($request);

        return view('mobile.auth.welcome', compact('clinic'));
    }

    /**
     * Displays the active doctor workspace screen for returning authenticated patients.
     * Security hardening: Does not leak default clinic or doctor data to visitors.
     * Authenticated patients fetch live workspace context via JS from /v1/workspace/current.
     */
    public function activeDoctor(Request $request): View
    {
        return view('mobile.gateway.active-doctor', [
            'clinic' => null,
        ]);
    }

    /**
     * Resolves the current or default active clinic.
     */
    private function resolveActiveClinic(Request $request): ?Clinic
    {
        if ($request->filled('clinic_id')) {
            $clinic = Clinic::with('specialty')->where('id', $request->query('clinic_id'))->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        return Clinic::with('specialty')->where('status', 'active')->first()
            ?? Clinic::with('specialty')->first();
    }
}
