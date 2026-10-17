<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\PatientSubScreensService;
use Illuminate\View\View;

class PatientSubScreensController extends Controller
{
    public function __construct(
        protected PatientSubScreensService $subScreensService
    ) {}

    /**
     * 1. Edit Profile Screen
     */
    public function editProfile(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getEditProfileData($request);
        return view('mobile.profile.edit', compact('data'));
    }

    /**
     * 2. Comprehensive Medical History & Allergies Screen
     */
    public function medicalHistory(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getMedicalHistoryData($request);
        return view('mobile.profile.medical-history', compact('data'));
    }

    /**
     * 3. Prescriptions & Medications Archive Screen
     */
    public function prescriptions(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getPrescriptionsData($request);
        return view('mobile.profile.prescriptions', compact('data'));
    }

    /**
     * 4. Lab Tests & Radiology Reports Screen
     */
    public function labReports(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getLabReportsData($request);
        return view('mobile.profile.lab-reports', compact('data'));
    }

    /**
     * 5. Care Instructions & Diet Nutrition Screen
     */
    public function dietInstructions(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getDietInstructionsData($request);
        return view('mobile.profile.diet-instructions', compact('data'));
    }

    /**
     * 6. Family Members & Dependents Screen
     */
    public function familyMembers(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getFamilyMembersData($request);
        return view('mobile.profile.family-members', compact('data'));
    }

    /**
     * 7. Medication Refill Request Screen
     */
    public function refillRequest(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getMedicationRefillData($request);
        return view('mobile.profile.refill-request', compact('data'));
    }

    /**
     * 8. Payment Methods & Wallets Screen
     */
    public function paymentMethods(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getPaymentMethodsData($request);
        return view('mobile.profile.payment-methods', compact('data'));
    }

    /**
     * 9. Health Insurance Card Screen
     */
    public function insurance(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getInsuranceData($request);
        return view('mobile.profile.insurance', compact('data'));
    }

    /**
     * 10. Loyalty Rewards & Referral Program Screen
     */
    public function referral(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getReferralData($request);
        return view('mobile.profile.referral', compact('data'));
    }

    /**
     * 11. Blood Pressure & Vitals Tracker Screen
     */
    public function bloodPressure(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getBloodPressureData($request);
        return view('mobile.profile.blood-pressure', compact('data'));
    }

    /**
     * 12. Emergency SOS & Heart Triage Screen
     */
    public function emergencySos(\Illuminate\Http\Request $request): View
    {
        $data = $this->subScreensService->getEmergencySosData($request);
        return view('mobile.profile.emergency-sos', compact('data'));
    }
}
