<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\AppointmentsService;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentsController extends Controller
{
    public function __construct(
        protected AppointmentsService $appointmentsService
    ) {}

    /**
     * Display patient's appointments & consultations archive
     */
    public function index(\Illuminate\Http\Request $request): View
    {
        $activeClinicId = $request->query('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);

        if ($activeClinicId !== null && ! preg_match('/^[1-9][0-9]*$/', (string) $activeClinicId)) {
            throw ValidationException::withMessages(['clinic_id' => __('mobile.backend.common.invalid_clinic_id')]);
        }

        $clinic = null;
        if ($activeClinicId) {
            $clinic = \App\Models\Clinic::where('id', (int) $activeClinicId)->where('status', 'active')->first();
        }
        $data = $this->appointmentsService->getAppointmentsData($clinic?->id);

        return view('mobile.appointments.index', [
            'data' => $data,
            'clinic' => $clinic,
            'clinicName' => $clinic?->localized('name') ?? __('mobile.backend.common.specialty_clinic_fallback'),
            'doctorName' => $clinic?->localized('doctor_name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
        ]);
    }
}
