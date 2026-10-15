<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\AppointmentsService;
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
            ?? $request->query('doctor_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);

        $clinic = null;
        if ($activeClinicId) {
            $clinic = \App\Models\Clinic::where('id', (int) $activeClinicId)->where('status', 'active')->first();
        }
        if (! $clinic) {
            $clinic = \App\Models\Clinic::where('status', 'active')->first();
        }

        $data = $this->appointmentsService->getAppointmentsData($clinic?->id);

        return view('mobile.appointments.index', [
            'data' => $data,
            'clinic' => $clinic,
            'clinicName' => $clinic?->name ?? 'العيادة التخصصية',
            'doctorName' => $clinic?->doctor_name ?? 'طبيب العيادة',
        ]);
    }
}
