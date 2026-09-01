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
    public function editProfile(): View
    {
        $data = $this->subScreensService->getEditProfileData();
        return view('mobile.profile.edit', compact('data'));
    }

    /**
     * 2. Comprehensive Medical History & Allergies Screen
     */
    public function medicalHistory(): View
    {
        $data = $this->subScreensService->getMedicalHistoryData();
        return view('mobile.profile.medical-history', compact('data'));
    }

    /**
     * 3. Prescriptions & Medications Archive Screen
     */
    public function prescriptions(): View
    {
        $data = $this->subScreensService->getPrescriptionsData();
        return view('mobile.profile.prescriptions', compact('data'));
    }

    /**
     * 4. Lab Tests & Radiology Reports Screen
     */
    public function labReports(): View
    {
        $data = $this->subScreensService->getLabReportsData();
        return view('mobile.profile.lab-reports', compact('data'));
    }

    /**
     * 5. Care Instructions & Diet Nutrition Screen
     */
    public function dietInstructions(): View
    {
        $data = $this->subScreensService->getDietInstructionsData();
        return view('mobile.profile.diet-instructions', compact('data'));
    }

    /**
     * 6. Family Members & Dependents Screen
     */
    public function familyMembers(): View
    {
        $data = $this->subScreensService->getFamilyMembersData();
        return view('mobile.profile.family-members', compact('data'));
    }

    /**
     * 7. Medication Refill Request Screen
     */
    public function refillRequest(): View
    {
        $data = $this->subScreensService->getMedicationRefillData();
        return view('mobile.profile.refill-request', compact('data'));
    }

    /**
     * 8. Payment Methods & Wallets Screen
     */
    public function paymentMethods(): View
    {
        $data = $this->subScreensService->getPaymentMethodsData();
        return view('mobile.profile.payment-methods', compact('data'));
    }

    /**
     * 9. Health Insurance Card Screen
     */
    public function insurance(): View
    {
        $data = $this->subScreensService->getInsuranceData();
        return view('mobile.profile.insurance', compact('data'));
    }

    /**
     * 10. Loyalty Rewards & Referral Program Screen
     */
    public function referral(): View
    {
        $data = $this->subScreensService->getReferralData();
        return view('mobile.profile.referral', compact('data'));
    }

    /**
     * 11. Blood Pressure & Vitals Tracker Screen
     */
    public function bloodPressure(): View
    {
        $data = $this->subScreensService->getBloodPressureData();
        return view('mobile.profile.blood-pressure', compact('data'));
    }

    /**
     * 12. Emergency SOS & Heart Triage Screen
     */
    public function emergencySos(): View
    {
        $data = $this->subScreensService->getEmergencySosData();
        return view('mobile.profile.emergency-sos', compact('data'));
    }
}
