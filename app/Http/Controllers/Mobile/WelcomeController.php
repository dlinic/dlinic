<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __construct(
        protected ClinicFeatureService $clinicFeatureService
    ) {}

    /**
     * Resolves the initial entry point for mobile visitors.
     */
    public function index(Request $request): RedirectResponse
    {
        // 1. If patient is authenticated via web/patient guard, proceed to active doctor screen
        if (auth('patient')->check() || auth()->check()) {
            return redirect()->route('mobile.active-doctor');
        }

        // 2. Check if user has configured initial preferences (Language & Theme Mode)
        $hasPreferences = $request->cookie('myclinic_preferences_configured') === '1'
            || $request->session()->get('myclinic_preferences_configured') === true;

        if (! $hasPreferences) {
            return redirect()->route('mobile.preferences');
        }

        // 3. Check if user has already seen the onboarding walkthrough
        $hasSeenOnboarding = $request->cookie('myclinic_has_seen_onboarding') === '1'
            || $request->session()->get('myclinic_has_seen_onboarding') === true;

        if ($hasSeenOnboarding) {
            return redirect()->route('mobile.login');
        }

        return redirect()->route('mobile.onboarding');
    }

    /**
     * Displays the initial language and theme preferences setup screen.
     */
    public function preferences(Request $request): View|RedirectResponse
    {
        $hasPreferences = $request->cookie('myclinic_preferences_configured') === '1'
            || $request->session()->get('myclinic_preferences_configured') === true;

        if ($hasPreferences) {
            if (auth('patient')->check() || auth()->check()) {
                return redirect()->route('mobile.active-doctor');
            }

            $hasSeenOnboarding = $request->cookie('myclinic_has_seen_onboarding') === '1'
                || $request->session()->get('myclinic_has_seen_onboarding') === true;

            if ($hasSeenOnboarding) {
                return redirect()->route('mobile.auth-welcome');
            }

            return redirect()->route('mobile.onboarding');
        }

        return view('mobile.onboarding.preferences');
    }

    /**
     * Displays the interactive onboarding and application features walkthrough.
     */
    public function onboarding(Request $request): View|RedirectResponse
    {
        if (auth('patient')->check() || auth()->check()) {
            return redirect()->route('mobile.active-doctor');
        }

        $hasSeenOnboarding = $request->cookie('myclinic_has_seen_onboarding') === '1'
            || $request->session()->get('myclinic_has_seen_onboarding') === true;

        if ($hasSeenOnboarding) {
            return redirect()->route('mobile.auth-welcome');
        }

        $clinic = $this->resolveActiveClinic($request);

        return view('mobile.onboarding.welcome', compact('clinic'));
    }

    /**
     * Displays the authentication gateway & workspace selection welcome screen.
     */
    public function authWelcome(Request $request): View|RedirectResponse
    {
        if (auth('patient')->check() || auth()->check()) {
            return redirect()->route('mobile.active-doctor');
        }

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
     * Resolves the current active clinic only if explicitly requested with a valid integer ID.
     * Strictly eliminates silent fallback to the first clinic in database.
     */
    private function resolveActiveClinic(Request $request): ?Clinic
    {
        $rawClinicId = $request->query('clinic_id') ?? $request->header('X-Clinic-ID');

        if ($rawClinicId !== null && $rawClinicId !== '' && is_scalar($rawClinicId) && preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId)) {
            return $this->clinicFeatureService->findActiveClinicWithSpecialty((int) $rawClinicId);
        }

        return null;
    }
}
