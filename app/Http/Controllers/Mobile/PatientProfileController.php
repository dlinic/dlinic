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
    public function index(): View
    {
        $profile = $this->profileService->getPatientProfile();

        return view('mobile.profile.index', compact('profile'));
    }
}
