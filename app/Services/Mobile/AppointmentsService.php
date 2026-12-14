<?php

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\User;
use App\Services\Booking\AppointmentService;
use Illuminate\Support\Facades\Auth;
use Modules\Patient\Models\Patient;

class AppointmentsService
{
    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    /**
     * Get patient's comprehensive appointments & consultations lifecycle data
     */
    public function getAppointmentsData(?int $clinicId = null): array
    {
        try {
            // 1. Resolve Patient
            $patient = $this->resolvePatient();

            if ($patient) {
                $data = $this->appointmentService->getPatientAppointments($patient, $clinicId, AppointmentService::PATIENT_HISTORY_PAGE);

                return $this->localizeAppointmentGroups($data);
            }

            // Guest pages must never select the first patient with appointments. That
            // behavior exposed another patient's booking history to any visitor.
        } catch (\Throwable) {
            // Fallback for testing / unmigrated environments
        }

        // 4. If no appointments in database, return clean empty structure
        return [
            'counts' => [
                'upcoming' => 0,
                'past' => 0,
                'cancelled' => 0,
            ],
            'upcoming' => [],
            'past' => [],
            'cancelled' => [],
            'has_more' => ['past' => false, 'cancelled' => false],
        ];
    }

    /**
     * The next page of past or cancelled bookings for "عرض المزيد".
     *
     * @return array{items: array<int, array>, has_more: bool}
     */
    public function getHistoryPage(?int $clinicId, string $group, int $page): array
    {
        $patient = $this->resolvePatient();
        if (! $patient || ! in_array($group, ['past', 'cancelled'], true)) {
            return ['items' => [], 'has_more' => false];
        }
        $result = $this->appointmentService->getPatientAppointmentHistoryPage($patient, $clinicId, $group, $page);
        $localized = $this->localizeAppointmentGroups([$group => $result['items']]);

        return ['items' => $localized[$group] ?? [], 'has_more' => $result['has_more']];
    }

    /**
     * Re-resolve appointment display names from localized model attributes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function localizeAppointmentGroups(array $data): array
    {
        $groups = ['upcoming', 'past', 'cancelled'];
        $ids = collect($groups)
            ->flatMap(fn (string $group) => collect($data[$group] ?? [])->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return $data;
        }

        // Full relation hydration keeps every *_en column available for localized().
        $appointments = Appointment::withoutGlobalScopes()
            ->with(['doctor', 'branch', 'service.category', 'clinic'])
            ->whereIn('id', $ids->all())
            ->get()
            ->keyBy('id');

        foreach ($groups as $group) {
            $data[$group] = collect($data[$group] ?? [])->map(function ($item) use ($appointments) {
                if (! is_array($item) || empty($item['id'])) {
                    return $item;
                }

                $appointment = $appointments->get((int) $item['id']);
                if (! $appointment) {
                    return $item;
                }

                $doctor = $appointment->doctor;
                $branch = $appointment->branch;
                $service = $appointment->service;
                $isOnline = (bool) ($item['is_video_call'] ?? false);

                $item['doctor_name'] = $doctor?->localized('name') ?? ($item['doctor_name'] ?? null);
                $item['doctor_specialty'] = $doctor?->localized('title')
                    ?: ($doctor?->localized('specialty') ?: ($item['doctor_specialty'] ?? null));
                $item['branch_name'] = $isOnline
                    ? ($item['branch_name'] ?? null)
                    : ($branch?->localized('name') ?? ($item['branch_name'] ?? null));
                $item['service_name'] = $service?->localized('title') ?? ($item['service_name'] ?? null);

                if (is_array($item['service'] ?? null)) {
                    $item['service']['title'] = $service?->localized('title') ?? ($item['service']['title'] ?? null);
                }

                return $item;
            })->values()->all();
        }

        return $data;
    }

    /**
     * Resolve localized embedded service, category, branch and doctor details.
     *
     * @return array<string, mixed>
     */
    public function getAppointmentDetailsData(int $appointmentId): array
    {
        $result = $this->appointmentService->getAppointmentDetails($appointmentId);

        if (! ($result['success'] ?? false) || ! is_array($result['data'] ?? null)) {
            return $result;
        }

        $appointment = Appointment::withoutGlobalScopes()
            ->with([
                'doctor.certificates',
                'doctor.awards',
                'branch',
                'service.category',
                'clinic.specialty',
            ])
            ->find($appointmentId);

        if (! $appointment) {
            return $result;
        }

        $data = $result['data'];
        $doctor = $appointment->doctor;
        $branch = $appointment->branch;
        $service = $appointment->service;
        $category = $service?->category;
        $clinic = $appointment->clinic;

        $data['doctor_name'] = $doctor?->localized('name') ?? ($data['doctor_name'] ?? null);
        $data['doctor_title'] = $doctor?->localized('title') ?? ($data['doctor_title'] ?? null);
        $data['doctor_specialty'] = $doctor?->localized('specialty')
            ?? ($clinic?->specialty?->localized('name') ?? ($data['doctor_specialty'] ?? null));
        $data['doctor']['name'] = $doctor?->localized('name') ?? ($data['doctor']['name'] ?? null);
        $data['doctor']['title'] = $doctor?->localized('title') ?? ($data['doctor']['title'] ?? null);
        $data['doctor']['specialty'] = $data['doctor_specialty'];
        $data['doctor']['bio'] = $doctor?->localized('bio') ?? ($data['doctor']['bio'] ?? null);
        $data['doctor']['featured_certificate'] = $doctor?->localized('featured_certificate')
            ?? ($data['doctor']['featured_certificate'] ?? null);

        if ($doctor) {
            $data['doctor']['certificates'] = $doctor->certificates->map(fn ($certificate) => [
                'id' => $certificate->id,
                'name' => $certificate->localized('name'),
                'institution' => $certificate->localized('institution'),
                'year' => $certificate->year,
            ])->values()->all();
            $data['doctor']['awards'] = $doctor->awards->map(fn ($award) => [
                'id' => $award->id,
                'title' => $award->localized('title'),
                'organization' => $award->localized('organization'),
                'year' => $award->year,
            ])->values()->all();
        }

        $data['branch_name'] = $branch?->localized('name') ?? ($data['branch_name'] ?? null);
        $data['branch_address'] = $branch?->localized('address') ?? ($data['branch_address'] ?? null);
        $data['branch']['name'] = $branch?->localized('name') ?? ($data['branch']['name'] ?? null);
        $data['branch']['address'] = $branch?->localized('address') ?? ($data['branch']['address'] ?? null);

        $data['service_name'] = $service?->localized('title') ?? ($data['service_name'] ?? null);
        $data['service']['title'] = $service?->localized('title') ?? ($data['service']['title'] ?? null);
        $data['service']['name'] = $service?->localized('title') ?? ($data['service']['name'] ?? null);
        $data['service']['category_name'] = $category?->localized('name') ?? ($data['service']['category_name'] ?? null);
        $data['service']['description'] = $service?->localized('description') ?? ($data['service']['description'] ?? null);
        $data['service']['estimated_duration'] = $service?->displayDuration()
            ?? ($data['service']['estimated_duration'] ?? null);
        $data['service']['instructions'] = $service?->localized('instructions') ?? ($data['service']['instructions'] ?? null);

        $data['clinic_name'] = $clinic?->localized('name') ?? ($data['clinic_name'] ?? null);
        $data['clinic']['name'] = $clinic?->localized('name') ?? ($data['clinic']['name'] ?? null);
        $data['clinic']['doctor_name'] = $clinic?->localized('doctor_name') ?? ($data['clinic']['doctor_name'] ?? null);
        $data['clinic']['specialty'] = $clinic?->specialty?->localized('name') ?? ($data['clinic']['specialty'] ?? null);

        $result['data'] = $data;

        return $result;
    }

    /**
     * Resolve the active patient model
     */
    protected function resolvePatient(): ?Patient
    {
        $user = Auth::guard('patient')->user() ?? request()->user();
        if ($user instanceof Patient) {
            return $user;
        }

        if ($user instanceof User) {
            if ($user->patient) {
                return $user->patient;
            }
            $patient = Patient::where('phone', $user->phone)->first();
            if ($patient) {
                return $patient;
            }
        }

        return null;
    }
}
