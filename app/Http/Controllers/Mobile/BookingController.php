<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\StoreBookingRequest;
use App\Services\Mobile\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService
    ) {}

    /**
     * Display the mobile booking wizard view.
     */
    public function index(Request $request): View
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

        $branches = $this->bookingService->getAvailableBranches($clinic?->id);
        $services = $this->bookingService->getAvailableServices($clinic?->id);
        $firstBranchId = ! empty($branches) ? (string) $branches[0]['id'] : '1';
        $firstServiceId = ! empty($services) ? (string) $services[0]['id'] : '1';

        $rawBranchId = (string) $request->query('branch', $request->query('branch_id', ''));
        $selectedBranchId = $rawBranchId !== '' ? $rawBranchId : $firstBranchId;
        $effectiveBranchId = $selectedBranchId;

        $rawServiceId = (string) $request->query('service', $request->query('service_id', ''));
        $selectedServiceId = $rawServiceId !== '' ? $rawServiceId : $firstServiceId;

        $hasMultipleBranches = count($branches) > 1;
        $hasMultipleServices = count($services) > 1;
        $hasStep1 = $hasMultipleBranches || $hasMultipleServices;

        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        $effectiveDoctorId = is_numeric($rawDoctorId) ? (int) $rawDoctorId : null;

        $upcomingDates = $this->bookingService->getUpcomingDates(
            null,
            is_numeric($effectiveBranchId) ? (int) $effectiveBranchId : null,
            $effectiveDoctorId
        );

        $firstAvailableDate = collect($upcomingDates)->firstWhere('is_available', true)['date_string'] ?? ($upcomingDates[0]['date_string'] ?? \Carbon\Carbon::today()->toDateString());
        $selectedDate = (string) $request->query('date', $firstAvailableDate);

        $timeSlots = $this->bookingService->getTimeSlots($selectedDate, $effectiveBranchId, $effectiveDoctorId);

        $patientUser = auth('patient')->user() ?? auth()->user();
        $defaultName = $patientUser?->name ?? '';
        $defaultPhone = $patientUser?->phone ?? '';

        return view('mobile.booking', [
            'clinic' => $clinic,
            'doctorName' => $clinic?->doctor_name ?? 'طبيب العيادة',
            'clinicName' => $clinic?->name ?? 'عيادة تخصصية',
            'branches' => $branches,
            'services' => $services,
            'hasMultipleBranches' => $hasMultipleBranches,
            'hasMultipleServices' => $hasMultipleServices,
            'hasStep1' => $hasStep1,
            'upcomingDates' => $upcomingDates,
            'timeSlots' => $timeSlots,
            'selectedBranchId' => $selectedBranchId,
            'selectedServiceId' => $selectedServiceId,
            'selectedDate' => $selectedDate,
            'defaultName' => $defaultName,
            'defaultPhone' => $defaultPhone,
        ]);
    }

    /**
     * Store and confirm a new appointment booking.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $validatedData = $request->validated();
        $bookingResult = $this->bookingService->processBooking($validatedData);

        return response()->json([
            'status' => 'success',
            'message' => 'تم تأكيد حجز الموعد بنجاح!',
            'data' => $bookingResult,
        ], 201);
    }

    /**
     * Fetch dynamic time slots for a specific date and branch via AJAX.
     */
    public function getSlots(Request $request): JsonResponse
    {
        $date = $request->query('date');
        $branchId = $request->query('branch_id') ?? $request->query('branch');
        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        $doctorId = is_numeric($rawDoctorId) ? (int) $rawDoctorId : null;

        $timeSlots = $this->bookingService->getTimeSlots($date, $branchId, $doctorId);

        return response()->json([
            'status' => 'success',
            'data' => $timeSlots,
        ]);
    }

    /**
     * Fetch dynamic calendar days based on booking window and doctor schedules via AJAX.
     */
    public function getCalendarDays(Request $request): JsonResponse
    {
        $branchId = $request->query('branch_id') ?? $request->query('branch');
        $numericBranchId = is_numeric($branchId) ? (int) $branchId : null;
        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        $doctorId = is_numeric($rawDoctorId) ? (int) $rawDoctorId : null;

        $upcomingDates = $this->bookingService->getUpcomingDates(null, $numericBranchId, $doctorId);

        $clinicId = $numericBranchId ? \App\Models\Branch::where('id', $numericBranchId)->value('clinic_id') : null;
        $clinicId ??= \App\Models\Clinic::value('id');

        $setting = $clinicId ? \App\Models\ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;

        return response()->json([
            'status' => 'success',
            'data' => [
                'booking_window_days' => $setting ? $setting->booking_window_days : 7,
                'is_time_slot_enabled' => $setting ? (bool) $setting->is_time_slot_enabled : true,
                'days' => $upcomingDates,
            ],
        ]);
    }
}
