<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\StoreBookingRequest;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Services\Mobile\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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
        $rawClinicId = $request->query('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);
        if ($rawClinicId !== null && ! preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId)) {
            throw ValidationException::withMessages(['clinic_id' => 'معرف العيادة غير صالح.']);
        }

        $activeClinicId = $rawClinicId;

        $clinic = null;
        if ($activeClinicId) {
            $clinic = Clinic::whereKey((int) $activeClinicId)->where('status', 'active')->first();
        }
        $branches = $this->bookingService->getAvailableBranches($clinic?->id);
        $services = $this->bookingService->getAvailableServices($clinic?->id);
        $firstBranchId = ! empty($branches) ? (string) $branches[0]['id'] : null;
        $firstServiceId = ! empty($services) ? (string) $services[0]['id'] : null;

        $rawBranchId = (string) $request->query('branch', $request->query('branch_id', ''));
        if ($rawBranchId !== '' && ! preg_match('/^[1-9][0-9]*$/', $rawBranchId)) {
            throw ValidationException::withMessages(['branch_id' => 'معرف الفرع غير صالح.']);
        }
        $selectedBranchId = $rawBranchId !== '' ? $rawBranchId : $firstBranchId;
        $effectiveBranchId = $selectedBranchId;

        $rawServiceId = (string) $request->query('service', $request->query('service_id', ''));
        if ($rawServiceId !== '' && ! preg_match('/^[1-9][0-9]*$/', $rawServiceId)) {
            throw ValidationException::withMessages(['service_id' => 'معرف الخدمة غير صالح.']);
        }
        $selectedServiceId = $rawServiceId !== '' ? $rawServiceId : $firstServiceId;

        $hasMultipleBranches = count($branches) > 1;
        $hasMultipleServices = count($services) > 1;
        $hasStep1 = $hasMultipleBranches || $hasMultipleServices;

        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        if ($rawDoctorId !== null && (! is_scalar($rawDoctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawDoctorId))) {
            throw ValidationException::withMessages(['doctor_id' => 'معرف الطبيب غير صالح.']);
        }
        $effectiveDoctorId = is_numeric($rawDoctorId) ? (int) $rawDoctorId : null;

        $upcomingDates = $this->bookingService->getUpcomingDates(
            null,
            is_numeric($effectiveBranchId) ? (int) $effectiveBranchId : null,
            $effectiveDoctorId
        );

        $firstAvailableDate = collect($upcomingDates)->firstWhere('is_available', true)['date_string'] ?? null;
        $selectedDate = $request->query('date') ?: $firstAvailableDate;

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
        $actingUser = $request->user() ?? auth('patient')->user() ?? auth('staff')->user();
        if (! $actingUser instanceof Patient && ! $actingUser instanceof PatientGlobalProfile && ! $actingUser instanceof ClinicStaff) {
            return response()->json([
                'status' => 'error',
                'message' => 'يجب تسجيل الدخول قبل إنشاء الحجز.',
            ], 401);
        }

        $validatedData = $request->validated();
        $bookingResult = $this->bookingService->processBooking($validatedData);

        if (($bookingResult['success'] ?? false) !== true) {
            return response()->json([
                'status' => 'error',
                'message' => $bookingResult['message'] ?? 'تعذر إتمام الحجز.',
            ], $bookingResult['status_code'] ?? 422);
        }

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
        if (! is_scalar($branchId) || ! preg_match('/^[1-9][0-9]*$/', (string) $branchId)) {
            return response()->json(['status' => 'error', 'message' => 'معرف الفرع غير صالح.'], 422);
        }

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json(['status' => 'error', 'message' => 'تاريخ الموعد غير صالح.'], 422);
        }

        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        if ($rawDoctorId !== null && (! is_scalar($rawDoctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawDoctorId))) {
            return response()->json(['status' => 'error', 'message' => 'معرف الطبيب غير صالح.'], 422);
        }
        $doctorId = $rawDoctorId !== null ? (int) $rawDoctorId : null;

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
        if (! is_scalar($branchId) || ! preg_match('/^[1-9][0-9]*$/', (string) $branchId)) {
            return response()->json(['status' => 'error', 'message' => 'معرف الفرع غير صالح.'], 422);
        }
        $numericBranchId = (int) $branchId;
        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        if ($rawDoctorId !== null && (! is_scalar($rawDoctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawDoctorId))) {
            return response()->json(['status' => 'error', 'message' => 'معرف الطبيب غير صالح.'], 422);
        }
        $doctorId = $rawDoctorId !== null ? (int) $rawDoctorId : null;

        $upcomingDates = $this->bookingService->getUpcomingDates(null, $numericBranchId, $doctorId);

        $clinicId = \App\Models\Branch::whereKey($numericBranchId)->value('clinic_id');

        $setting = $clinicId ? \App\Models\ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;

        return response()->json([
            'status' => 'success',
            'data' => [
                'booking_window_days' => $setting?->booking_window_days,
                'is_time_slot_enabled' => $setting ? (bool) $setting->is_time_slot_enabled : false,
                'days' => $upcomingDates,
            ],
        ]);
    }
}
