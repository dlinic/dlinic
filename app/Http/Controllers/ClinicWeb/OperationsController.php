<?php

declare(strict_types=1);

namespace App\Http\Controllers\ClinicWeb;

use App\Http\Controllers\Controller;
use App\Services\Mobile\DoctorAdminHubService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Appointment\Services\AppointmentService;
use Modules\Appointment\Services\QueueService;
use Modules\Clinic\Models\ClinicStaff;

class OperationsController extends Controller
{
    public function __construct(
        protected DoctorAdminHubService $adminHubService
    ) {}

    public function queueManager(): View
    {
        $data = $this->adminHubService->getDashboardData();

        return view('clinic.queue.index', compact('data'));
    }

    public function queueCallNext(Request $request): JsonResponse
    {
        $staff = $this->staff();
        $res = app(QueueService::class)->callNextPatient($staff);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function queueCallPatient(Request $request, int $id): JsonResponse
    {
        $staff = $this->staff();
        $res = app(QueueService::class)->callSpecificPatient($staff, $id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function queueAlertPatient(Request $request, int $id): JsonResponse
    {
        $staff = $this->staff();
        $res = app(QueueService::class)->alertPatient($staff, $id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function queueScanCheckIn(Request $request): JsonResponse
    {
        $staff = $this->staff();
        $code = $request->validate(['code' => ['required', 'string', 'max:2000']])['code'];
        $res = app(QueueService::class)->checkInByScan($staff, $code);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function queueCheckIn(Request $request, int $id): JsonResponse
    {
        $staff = $this->staff();
        $res = app(QueueService::class)->checkInPatient($staff, $id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function queueFinishPatient(Request $request, int $id): JsonResponse
    {
        $staff = $this->staff();
        $res = app(QueueService::class)->finishConsultation($staff, $id);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function queueCashReceived(Request $request, int $id): JsonResponse
    {
        $staff = $this->staff();
        if ($staff->staff_type !== 'doctor' && ! $staff->hasPermission('manage_appointments')) {
            return response()->json(['success' => false, 'message' => __('غير مصرح بإدارة طابور العيادة.')], 403);
        }

        $res = app(AppointmentService::class)->markPaidCash($id, $staff);
        unset($res['data']);

        return response()->json($res, $res['status_code'] ?? 200);
    }

    public function walkInPatientSearch(Request $request): JsonResponse
    {
        $patients = $this->adminHubService->searchWalkInPatients((string) $request->query('q', ''));

        return response()->json(['success' => true, 'data' => ['patients' => $patients]]);
    }

    public function pendingApprovals(Request $request): View
    {
        $data = $this->adminHubService->getPendingApprovalsData($request);

        return view('clinic.appointments.pending', compact('data'));
    }

    public function approveAppointment(int $id): JsonResponse
    {
        $res = $this->adminHubService->approveAppointment($id);

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422));
    }

    public function rejectAppointment(Request $request, int $id): JsonResponse
    {
        $res = $this->adminHubService->rejectAppointment($id, $request->input('reason'));

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422));
    }

    public function calendar(Request $request): View
    {
        $data = $this->adminHubService->getCalendarData($request);

        return view('clinic.appointments.calendar', compact('data'));
    }

    public function calendarEvents(Request $request): JsonResponse
    {
        $res = $this->adminHubService->getCalendarDayEvents($request);

        return response()->json($res);
    }

    public function cancelDay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'confirmed' => 'nullable|boolean',
        ]);

        $res = $this->adminHubService->cancelDay(
            (int) $validated['branch_id'],
            (string) $validated['date'],
            (bool) ($validated['confirmed'] ?? false)
        );

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422));
    }

    public function storeWalkInAppointment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patient_name' => 'required_without:patient_id|nullable|string|max:255',
            'patient_phone' => 'nullable|string|max:30',
            'branch_id' => 'nullable|integer',
            'service_id' => 'nullable|integer',
            'clinic_staff_id' => 'nullable|integer',
            'appointment_date' => 'nullable|date_format:Y-m-d',
            'start_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string|max:1000',
            'patient_id' => 'nullable|integer',
            'new_patient' => 'nullable|in:0,1,true,false,family,number_moved',
            'link_account' => 'nullable|boolean',
            'national_id' => 'nullable|string|max:30',
            'patient_age' => 'nullable|integer|min:0|max:120',
        ]);

        $res = $this->adminHubService->storeWalkInAppointment($validated);

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 201 : 422));
    }

    public function markAppointmentNoShow(int $id): JsonResponse
    {
        $res = $this->adminHubService->markAppointmentNoShow($id);

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422));
    }

    public function cancelAppointment(Request $request, int $id): JsonResponse
    {
        $res = $this->adminHubService->cancelAppointment($id, $request->input('reason'));

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422));
    }

    public function rescheduleAppointment(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'appointment_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'branch_id' => 'nullable|integer',
        ]);

        $res = $this->adminHubService->rescheduleAppointment($id, $validated);

        return response()->json($res, $res['status_code'] ?? (($res['success'] ?? false) ? 200 : 422));
    }

    public function schedules(): View
    {
        $clinic = $this->adminHubService->getActiveClinic();
        $data = $this->adminHubService->getSchedulesData();
        $data['clinic_id'] = $clinic?->id ?? 1;
        $data['api_token'] = session('clinic_web_api_token');

        return view('clinic.schedules.index', compact('data'));
    }

    private function staff(): ClinicStaff
    {
        $staff = auth('clinic_web')->user() ?? auth('staff')->user();
        abort_unless($staff instanceof ClinicStaff, 403);

        return $staff;
    }
}
