<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\AppointmentsService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentsController extends Controller
{
    use \App\Http\Controllers\Concerns\SerializesMobileApiPayload;

    public function __construct(
        protected AppointmentsService $appointmentsService
    ) {}

    /**
     * Display patient's appointments & consultations archive
     */
    public function index(\Illuminate\Http\Request $request): View
    {
        $clinic = $this->activeClinic($request);
        $data = $this->appointmentsService->getAppointmentsData($clinic?->id);

        return view('mobile.appointments.index', [
            'data' => $data,
            'clinic' => $clinic,
            'clinicName' => $clinic?->localized('name') ?? __('mobile.backend.common.specialty_clinic_fallback'),
            'doctorName' => $clinic?->localized('doctor_name') ?? __('mobile.backend.common.clinic_doctor_fallback'),
        ]);
    }

    /** GET /mobile/appointments/more?group=past&page=2: the next cards of one tab. */
    public function more(Request $request): \Illuminate\Http\JsonResponse
    {
        $group = in_array($request->query('group'), ['past', 'cancelled'], true) ? (string) $request->query('group') : 'past';
        $page = max(2, (int) $request->query('page', 2));
        $result = $this->appointmentsService->getHistoryPage($this->activeClinic($request)?->id, $group, $page);

        $html = view('mobile.appointments.partials.history-cards', ['group' => $group, 'items' => $result['items']])->render();

        return $this->mobileApiResponse([
            'success' => true,
            'html' => $html,
            'has_more' => $result['has_more'],
            'next_page' => $result['has_more'] ? $page + 1 : null,
        ]);
    }

    private function activeClinic(Request $request): ?\App\Models\Clinic
    {
        $activeClinicId = $request->query('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);

        if ($activeClinicId !== null && ! preg_match('/^[1-9][0-9]*$/', (string) $activeClinicId)) {
            throw ValidationException::withMessages(['clinic_id' => __('mobile.backend.common.invalid_clinic_id')]);
        }

        return $activeClinicId
            ? \App\Models\Clinic::where('id', (int) $activeClinicId)->where('status', 'active')->first()
            : null;
    }
}
