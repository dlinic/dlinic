<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Admin\ClinicFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
        // The app keeps its sign-in in the session (MobileBrowserSession), which the auth
        // guards here do not load: check it too, so opening the app goes straight home.
        $session = app(\App\Services\Mobile\MobileBrowserSession::class);

        // 0. If doctor/staff is authenticated, redirect directly to doctor-admin dashboard
        if (auth('staff')->check() || $session->resolveStaff($request)) {
            return redirect()->route('mobile.doctor-admin.dashboard');
        }

        // 1. If patient is authenticated via web/patient guard, proceed to active doctor screen
        if (auth('patient')->check() || auth()->check() || $session->resolvePatient($request)) {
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
        if (auth('staff')->check()) {
            return redirect()->route('mobile.doctor-admin.dashboard');
        }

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
        if (auth('staff')->check()) {
            return redirect()->route('mobile.doctor-admin.dashboard');
        }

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
        if (auth('staff')->check()) {
            return redirect()->route('mobile.doctor-admin.dashboard');
        }

        if (auth('patient')->check() || auth()->check()) {
            return redirect()->route('mobile.active-doctor');
        }

        $clinic = $this->resolveActiveClinic($request);
        $termsContent = $this->clinicTermsContent($clinic);

        return view('mobile.auth.welcome', compact('clinic', 'termsContent'));
    }

    /**
     * The clinic's own terms (edited by the doctor from the clinic panel), or null so
     * the sheet falls back to the platform's general terms.
     */
    private function clinicTermsContent(?Clinic $clinic): ?string
    {
        if (! $clinic) {
            return null;
        }

        try {
            if (! app()->runningUnitTests() && config('tenancy.multi_database', true) && config('database.default') !== 'sqlite') {
                $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
                $tenantManager->setTenant($clinic);
                if ($clinic->getDatabaseName()) {
                    $tenantManager->switchDatabase($clinic->getDatabaseName());
                }
            }

            $policy = \Modules\Clinic\Models\ClinicPolicy::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('type', \Modules\Clinic\Models\ClinicPolicy::TYPE_TERMS)
                ->first();
            $content = $policy?->localized('content');

            return is_string($content) && trim($content) !== '' ? trim($content) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Displays the active doctor workspace screen for returning authenticated patients.
     * Pre-renders workspace and doctor details on server-side to eliminate client-side skeleton flashes.
     */
    public function activeDoctor(Request $request): View|RedirectResponse
    {
        if (auth('staff')->check()) {
            return redirect()->route('mobile.doctor-admin.dashboard');
        }

        $patient = auth('patient')->user();
        $workspaceData = null;
        $workspaceLoadFailed = false;

        if ($patient) {
            try {
                $requestedClinicId = $request->query('clinic_id')
                    ?? session('active_clinic_id')
                    ?? request()->cookie('active_clinic_id');
                $requestedClinicId = ($requestedClinicId && preg_match('/^[1-9][0-9]*$/', (string) $requestedClinicId))
                    ? (int) $requestedClinicId
                    : null;

                $workspaceService = app(\App\Services\Admin\WorkspaceService::class);
                $workspaceData = $workspaceService->getCurrentPatientWorkspace($patient, $requestedClinicId);
            } catch (ValidationException $e) {
                // A patient cannot use a URL parameter to select a clinic they
                // have not joined. Return them to the authorized workspace list.
                return redirect()->route('mobile.workspaces');
            } catch (\Throwable $e) {
                // Never turn a failed authenticated lookup into another clinic's
                // public fallback card; show a recoverable state instead.
                $workspaceLoadFailed = true;
            }
        }

        // Public clinic preview is only for unauthenticated visitors. Authenticated
        // patients must always get a workspace resolved from their persisted link.
        if (! $patient && ! $workspaceData) {
            $clinicId = $request->query('clinic_id')
                ?? session('active_clinic_id')
                ?? request()->cookie('active_clinic_id')
                ?? $patient?->clinic_id;

            $clinic = null;
            if ($clinicId && preg_match('/^[1-9][0-9]*$/', (string) $clinicId)) {
                $clinic = $this->clinicFeatureService->findActiveClinicWithSpecialty((int) $clinicId);
            }

            if ($clinic) {
                $workspaceData = [
                    'clinic' => [
                        'id' => $clinic->id,
                        'name' => $clinic->name,
                        'doctor_name' => $clinic->doctor_name ?? $clinic->name,
                        'specialty' => $clinic->specialty?->name ?? __('mobile.active_doctor.specialty_unavailable'),
                        'logo_url' => $clinic->logo_url ?? asset('images/default-doctor.svg'),
                        'branches' => [],
                    ],
                    'patient' => [
                        'name' => $patient?->name,
                        'file_number' => $patient?->file_number,
                    ],
                ];
            }
        }

        return view('mobile.gateway.active-doctor', [
            'workspaceData' => $workspaceData,
            'clinic' => $workspaceData['clinic'] ?? null,
            'patient' => $workspaceData['patient'] ?? null,
            'workspaceLoadFailed' => $workspaceLoadFailed,
        ]);
    }

    /**
     * Resolves the current active clinic only if explicitly requested with a valid integer ID.
     * Strictly eliminates silent fallback to the first clinic in database.
     */
    private function resolveActiveClinic(Request $request): ?Clinic
    {
        // A clinic's own app always shows that clinic, whatever the URL asks for.
        $whiteLabelApp = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->forRequest($request);
        if ($whiteLabelApp !== null) {
            return $this->clinicFeatureService->findActiveClinicWithSpecialty($whiteLabelApp['clinic_id']);
        }

        $rawClinicId = $request->query('clinic_id') ?? $request->header('X-Clinic-ID');

        if ($rawClinicId !== null && $rawClinicId !== '' && is_scalar($rawClinicId) && preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId)) {
            return $this->clinicFeatureService->findActiveClinicWithSpecialty((int) $rawClinicId);
        }

        return null;
    }
}
