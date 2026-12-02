<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\PatientProfileService;
use Illuminate\Contracts\View\View;

class PatientProfileController extends Controller
{
    public function __construct(
        protected PatientProfileService $profileService
    ) {}

    /**
     * Display the mobile patient profile & medical records screen.
     *
     * @return View
     */
    public function index(\Illuminate\Http\Request $request): View
    {
        $profile = $this->profileService->getPatientProfile($request);

        return view('mobile.profile.index', compact('profile'));
    }

    /**
     * Display the localized clinic terms, consent and privacy screen.
     */
    public function terms(\Illuminate\Http\Request $request): View
    {
        $data = $this->profileService->getClinicPolicies($request);

        return view('mobile.profile.terms', compact('data'));
    }
}
