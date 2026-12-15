<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\StoreBookingRequest;
use App\Http\Resources\Mobile\MobileBookingCalendarResource;
use App\Models\Clinic;
use App\Services\Mobile\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class BookingController extends Controller
{
    use SerializesMobileApiPayload;

    public function __construct(
        protected BookingService $bookingService
    ) {}

    /**
     * Display the mobile booking wizard view.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $rawClinicId = $request->query('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null);
        if ($rawClinicId !== null && ! preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId)) {
            throw ValidationException::withMessages(['clinic_id' => __('mobile.backend.common.invalid_clinic_id')]);
        }

        $activeClinicId = $rawClinicId;

        $rescheduleId = $request->query('reschedule_id');
        $rescheduleAppointment = null;
        if ($rescheduleId !== null) {
            if (! preg_match('/^[1-9][0-9]*$/', (string) $rescheduleId)) {
                throw ValidationException::withMessages(['reschedule_id' => __('mobile.backend.booking.invalid_appointment_id')]);
            }
            $actor = auth('patient')->user() ?? $request->user();
            abort_unless($actor instanceof Patient, 401, __('mobile.backend.booking.login_to_reschedule'));
            // The patient's own booking, or one a guardian made for a family member.
            $rescheduleAppointment = \Modules\Appointment\Models\Appointment::whereKey((int) $rescheduleId)
                ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                ->first();
            if ($rescheduleAppointment && ! \App\Support\Family\FamilyAccess::canActOnAppointment($actor, $rescheduleAppointment)) {
                $rescheduleAppointment = null;
            }
            abort_unless($rescheduleAppointment, 404, __('mobile.backend.booking.appointment_not_reschedulable'));
            $activeClinicId = $rescheduleAppointment->clinic_id;
        }

        $clinic = null;
        if ($activeClinicId) {
            $clinic = Clinic::whereKey((int) $activeClinicId)->where('status', 'active')->first();
        }
        if (! $clinic) {
            return redirect()->route('mobile.workspaces');
        }
        $branches = $this->bookingService->getAvailableBranches($clinic?->id);
        $services = $this->bookingService->getAvailableServices($clinic?->id);
        $firstBranchId = ! empty($branches) ? (string) $branches[0]['id'] : null;
        $firstServiceId = ! empty($services) ? (string) $services[0]['id'] : null;

        $rawBranchId = (string) $request->query('branch', $request->query('branch_id', $rescheduleAppointment?->branch_id ?? ''));
        if ($rawBranchId !== '' && ! preg_match('/^[1-9][0-9]*$/', $rawBranchId)) {
            throw ValidationException::withMessages(['branch_id' => __('mobile.backend.common.invalid_branch_id')]);
        }
        $selectedBranchId = $rawBranchId !== '' ? $rawBranchId : $firstBranchId;
        $effectiveBranchId = $selectedBranchId;

        $rawServiceId = (string) $request->query('service', $request->query('service_id', $rescheduleAppointment?->service_id ?? ''));
        if ($rawServiceId !== '' && ! preg_match('/^[1-9][0-9]*$/', $rawServiceId)) {
            throw ValidationException::withMessages(['service_id' => __('mobile.backend.common.invalid_service_id')]);
        }
        $selectedServiceId = $rawServiceId !== '' ? $rawServiceId : $firstServiceId;

        $hasMultipleBranches = count($branches) > 1;
        $hasMultipleServices = count($services) > 1;
        $hasVideoEnabled = $clinic->hasVideoConsultationsEnabled();
        $hasStep1 = $hasMultipleBranches || $hasMultipleServices || $hasVideoEnabled;

        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        if ($rawDoctorId !== null && (! is_scalar($rawDoctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawDoctorId))) {
            throw ValidationException::withMessages(['doctor_id' => __('mobile.backend.common.invalid_doctor_id')]);
        }
        $effectiveDoctorId = is_numeric($rawDoctorId) ? (int) $rawDoctorId : null;

        $rawVisitType = (string) $request->query('visit_type', $request->query('consultation_type', ''));
        $hasVideoEnabled = $clinic->hasVideoConsultationsEnabled();

        $visitType = 'in_clinic';
        if (in_array($rawVisitType, ['online', 'video', 'video_call'], true) && $hasVideoEnabled) {
            $visitType = 'video_call';
        } elseif ($rescheduleAppointment?->consultation_type) {
            $visitType = $rescheduleAppointment->consultation_type;
        }

        $upcomingDates = $this->bookingService->getUpcomingDates(
            null,
            is_numeric($effectiveBranchId) ? (int) $effectiveBranchId : null,
            $effectiveDoctorId,
            $visitType
        );

        $firstAvailableDate = collect($upcomingDates)->firstWhere('is_available', true)['date_string'] ?? null;
        $selectedDate = $request->query('date') ?: ($rescheduleAppointment?->appointment_date?->format('Y-m-d') ?: $firstAvailableDate);

        $timeSlots = $this->bookingService->getTimeSlots($selectedDate, $effectiveBranchId, $effectiveDoctorId, $visitType, $rescheduleAppointment?->id);

        // Moving a booking starts on its current time, so changing only the
        // service does not make the patient give up their slot.
        $rescheduleDate = $rescheduleAppointment?->appointment_date?->format('Y-m-d');
        $rescheduleTime = $rescheduleAppointment?->start_time ? date('H:i:s', strtotime((string) $rescheduleAppointment->start_time)) : null;
        $selectedSlotId = ($rescheduleTime && $selectedDate === $rescheduleDate
            && (string) $effectiveBranchId === (string) $rescheduleAppointment->branch_id) ? $rescheduleTime : '';

        $patientUser = auth('patient')->user() ?? auth()->user();
        $defaultName = $patientUser?->name ?? '';
        $defaultPhone = $patientUser?->phone ?? '';
        // People this account can book for (in-clinic visits only for now).
        $familyMembers = ($patientUser instanceof \Modules\Patient\Models\Patient && $patientUser->globalProfile && ! $rescheduleAppointment)
            ? app(\App\Services\Patient\FamilyMemberService::class)->members($patientUser->globalProfile)
            : [];

        $doctor = ClinicStaff::query()
            ->where('clinic_id', $clinic->id)
            ->where('staff_type', 'doctor')
            ->where('is_active', true)
            ->when($effectiveDoctorId, fn ($query) => $query->whereKey($effectiveDoctorId))
            ->first();

        // The day shown on opening comes with the page (no slots request), so it also needs the
        // follow-up fee up front; otherwise a returning patient sees the full price until another day is picked.
        $initialFollowupFee = null;
        if ($selectedDate && ! $rescheduleAppointment && $visitType !== 'video_call' && $patientUser instanceof Patient) {
            $initialFollowupFee = app(\Modules\Appointment\Services\AppointmentService::class)
                ->followupFeeFor((int) $clinic->id, (int) $patientUser->id, $doctor?->id ? (int) $doctor->id : null, (string) $selectedDate);
        }
        $videoFee = null;
        if ($hasVideoEnabled) {
            // No made-up default: an unset fee shows "--" and booking falls back to the service price.
            $storedVideoFee = \Illuminate\Support\Facades\DB::table('clinic_video_settings')->where('clinic_id', $clinic->id)->value('consultation_fee');
            $videoFee = $storedVideoFee !== null && (float) $storedVideoFee > 0 ? (float) $storedVideoFee : null;
        }

        $hasOnlinePayments = $clinic->hasOnlinePaymentsEnabled();
        $bookingGuidelines = $this->bookingGuidelines((int) $clinic->id);

        return view('mobile.booking', [
            'clinic' => $clinic,
            'doctorName' => $doctor?->localized('name') ?? $clinic->localized('doctor_name'),
            'doctor' => $doctor,
            'clinicName' => $clinic->localized('name'),
            'branches' => $branches,
            'services' => $services,
            'hasMultipleBranches' => $hasMultipleBranches,
            'hasMultipleServices' => $hasMultipleServices,
            'hasStep1' => $hasStep1,
            'upcomingDates' => $upcomingDates,
            'timeSlots' => $timeSlots,
            'initialFollowupFee' => $initialFollowupFee,
            'selectedBranchId' => $selectedBranchId,
            'selectedServiceId' => $selectedServiceId,
            'selectedDate' => $selectedDate,
            'defaultName' => $defaultName,
            'defaultPhone' => $defaultPhone,
            'familyMembers' => $familyMembers,
            'visitType' => $visitType,
            'hasVideoEnabled' => $hasVideoEnabled,
            'videoFee' => $videoFee,
            'hasOnlinePayments' => $hasOnlinePayments,
            'bookingGuidelines' => $bookingGuidelines,
            'rescheduleAppointment' => $rescheduleAppointment,
            'rescheduleDate' => $rescheduleDate,
            'rescheduleTime' => $rescheduleTime,
            'selectedSlotId' => $selectedSlotId,
        ]);
    }

    /**
     * The clinic's own preparation instructions and refund window (doctor settings),
     * instead of one fixed text for every clinic.
     *
     * @return array{instructions: list<string>, refund_policy: string}
     */
    private function bookingGuidelines(int $clinicId): array
    {
        $setting = null;
        try {
            $setting = \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $clinicId)->first();
        } catch (\Throwable) {
            // No settings table/row: show the refund rule the cancel flow applies by default.
        }

        $raw = $setting?->localized('preparation_instructions');
        $instructions = [];
        if (is_string($raw) && trim($raw) !== '') {
            $instructions = [trim($raw)];
        } elseif (is_array($raw)) {
            $instructions = collect($raw['items'] ?? [])
                ->filter(fn ($item) => is_string($item) && trim($item) !== '')
                ->map(fn ($item) => trim($item))
                ->take(3)
                ->values()
                ->all();
        }

        return [
            'instructions' => $instructions,
            'refund_policy' => \Modules\Appointment\Models\ClinicAppointmentSetting::refundPolicyText($setting),
            // An online consultation has no clinic visit: its own notes and its own change window.
            'online' => [
                'instructions' => [
                    __('mobile.booking.guidelines_card.online_room_opens'),
                    __('mobile.booking.guidelines_card.online_device_ready'),
                ],
                'refund_policy' => $this->onlineChangePolicyText($clinicId),
            ],
        ];
    }

    /** The clinic's online change window (online settings), in words. */
    private function onlineChangePolicyText(int $clinicId): string
    {
        $days = app(\Modules\Appointment\Services\AppointmentService::class)->onlineChangeWindowDays($clinicId);

        return $days > 0
            ? __('mobile.booking.guidelines_card.online_change_before', [
                'window' => trans_choice('mobile.booking.guidelines_card.days', $days, ['count' => $days]),
            ])
            : __('mobile.booking.guidelines_card.online_change_any_time');
    }

    /**
     * Store and confirm a new appointment booking.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $actingUser = $request->user() ?? auth('patient')->user() ?? auth('staff')->user();
        if (! $actingUser instanceof Patient && ! $actingUser instanceof PatientGlobalProfile && ! $actingUser instanceof ClinicStaff) {
            return $this->mobileApiResponse([
                'status' => 'error',
                'message' => __('mobile.backend.booking.login_before_booking'),
            ], 401);
        }

        $validatedData = $request->validated();
        $bookingResult = $this->bookingService->processBooking($validatedData);

        if (($bookingResult['success'] ?? false) !== true) {
            return $this->mobileApiResponse([
                'status' => 'error',
                'message' => $bookingResult['message'] ?? __('mobile.backend.booking.booking_failed'),
            ], $bookingResult['status_code'] ?? 422);
        }

        // Say what really happened: confirmed, waiting for payment, or waiting for the clinic.
        $message = match (true) {
            ($bookingResult['status'] ?? null) === 'confirmed' => __('mobile.backend.booking.booking_confirmed'),
            in_array($bookingResult['payment_status'] ?? null, ['pending', 'unpaid'], true) => __('mobile.backend.booking.booking_awaiting_payment'),
            default => __('mobile.backend.booking.booking_awaiting_clinic'),
        };

        return $this->mobileApiResponse([
            'status' => 'success',
            'message' => $message,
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
            return $this->mobileApiResponse(['status' => 'error', 'message' => __('mobile.backend.common.invalid_branch_id')], 422);
        }

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->mobileApiResponse(['status' => 'error', 'message' => __('mobile.backend.booking.invalid_appointment_date')], 422);
        }

        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        if ($rawDoctorId !== null && (! is_scalar($rawDoctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawDoctorId))) {
            return $this->mobileApiResponse(['status' => 'error', 'message' => __('mobile.backend.common.invalid_doctor_id')], 422);
        }
        $doctorId = $rawDoctorId !== null ? (int) $rawDoctorId : null;

        $rawVisitType = (string) $request->query('visit_type', $request->query('consultation_type', 'in_clinic'));
        $visitType = in_array($rawVisitType, ['video_call', 'video', 'online'], true) ? 'video_call' : 'in_clinic';

        // While moving a booking, its own time is not "taken".
        $excludeAppointmentId = null;
        $rawRescheduleId = $request->query('reschedule_id');
        if ($rawRescheduleId !== null && is_scalar($rawRescheduleId) && preg_match('/^[1-9][0-9]*$/', (string) $rawRescheduleId)) {
            $actor = auth('patient')->user() ?? $request->user() ?? auth('sanctum')->user()
                ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
            if ($actor instanceof Patient) {
                $moving = \Modules\Appointment\Models\Appointment::whereKey((int) $rawRescheduleId)
                    ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                    ->first();
                $excludeAppointmentId = $moving && \App\Support\Family\FamilyAccess::canActOnAppointment($actor, $moving)
                    ? (int) $moving->id
                    : null;
            }
        }

        $timeSlots = $this->bookingService->getTimeSlots($date, $branchId, $doctorId, $visitType, $excludeAppointmentId);

        // A patient who saw this doctor recently books at the clinic's follow-up fee; tell the page
        // so it shows that price up front instead of the full service price.
        // An online consultation has no follow-up price.
        if (is_array($timeSlots) && $rawRescheduleId === null && $visitType !== 'video_call') {
            $patient = auth('patient')->user() ?? $request->user() ?? auth('sanctum')->user()
                ?? app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);
            $clinicId = (int) \App\Models\Branch::whereKey($branchId)->value('clinic_id');
            if ($patient instanceof Patient && $clinicId > 0) {
                $staffId = $doctorId ?? \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinicId)->where('staff_type', 'doctor')->value('id');
                $timeSlots['followup_fee'] = app(\Modules\Appointment\Services\AppointmentService::class)
                    ->followupFeeFor($clinicId, (int) $patient->id, $staffId ? (int) $staffId : null, $date);
            }
        }

        return $this->mobileApiResponse([
            'status' => 'success',
            'data' => $timeSlots,
            'clinic_timezone' => \App\Support\ClinicTime::zoneFor($clinicId ?? (int) \App\Models\Branch::whereKey($branchId)->value('clinic_id')),
        ]);
    }

    /**
     * Fetch dynamic calendar days based on booking window and doctor schedules via AJAX.
     */
    public function getCalendarDays(Request $request): JsonResponse
    {
        $branchId = $request->query('branch_id') ?? $request->query('branch');
        if (! is_scalar($branchId) || ! preg_match('/^[1-9][0-9]*$/', (string) $branchId)) {
            return $this->mobileApiResponse(['status' => 'error', 'message' => __('mobile.backend.common.invalid_branch_id')], 422);
        }
        $numericBranchId = (int) $branchId;
        $rawDoctorId = $request->query('doctor_id') ?? $request->query('doctor');
        if ($rawDoctorId !== null && (! is_scalar($rawDoctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawDoctorId))) {
            return $this->mobileApiResponse(['status' => 'error', 'message' => __('mobile.backend.common.invalid_doctor_id')], 422);
        }
        $doctorId = $rawDoctorId !== null ? (int) $rawDoctorId : null;

        $rawVisitType = (string) $request->query('visit_type', $request->query('consultation_type', 'in_clinic'));
        $visitType = in_array($rawVisitType, ['video_call', 'video', 'online'], true) ? 'video_call' : 'in_clinic';

        $upcomingDates = $this->bookingService->getUpcomingDates(null, $numericBranchId, $doctorId, $visitType);

        $clinicId = \App\Models\Branch::whereKey($numericBranchId)->value('clinic_id');

        $setting = $clinicId ? \App\Models\ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;

        return $this->mobileApiResponse(new MobileBookingCalendarResource([
            'booking_window_days' => $setting?->booking_window_days,
            'is_time_slot_enabled' => $setting ? (bool) $setting->is_time_slot_enabled : false,
            'days' => $upcomingDates,
        ]));
    }
}
