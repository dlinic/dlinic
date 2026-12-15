<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class ClinicPatientService
{
    /**
     * Map appointment status to user-friendly Arabic labels.
     */
    protected array $statusLabels = [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'مؤكد',
        'rejected' => 'مرفوض',
        'rescheduled' => 'معاد جدولته',
        'cancelled' => 'ملغي',
        'completed' => 'مكتمل',
        'no_show' => 'لم يحضر',
    ];

    /**
     * List clinic patients with search and pagination.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listPatients(ClinicStaff $staff, array $filters = [], int $perPage = 15): array
    {
        $clinicId = (int) $staff->clinic_id;
        $access = app(DoctorPatientAccessService::class);
        $isDoctor = $staff->staff_type === 'doctor';

        $query = Patient::where('clinic_id', $clinicId);
        if ($isDoctor) {
            $access->scopePatientsForDoctor($query, $staff, $clinicId);
            $query->withCount(['appointments as appointments_count' => fn ($appointments) => $access->scopeAppointmentsForDoctor($appointments, $staff, $clinicId)]);
        } else {
            $query->withCount(['appointments as appointments_count' => fn ($appointments) => $appointments->where('clinic_id', $clinicId)]);
        }

        // Search by name or phone
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (in_array($sortBy, ['name', 'created_at', 'appointments_count'], true)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('id', 'desc');
        }

        /** @var LengthAwarePaginator $paginated */
        $paginated = $query->paginate($perPage);

        // Fetch latest appointment for the paginated patients to show last visit efficiently
        $patientIds = collect($paginated->items())->pluck('id')->all();
        $latestAppointments = [];

        if (! empty($patientIds)) {
            // Only each patient's latest appointment is needed: rank them in the database
            // instead of loading every past visit of 20 patients into memory.
            $ranked = Appointment::query()
                ->where('clinic_id', $clinicId)
                ->whereIn('patient_id', $patientIds)
                ->when($isDoctor, fn ($appointments) => $access->scopeAppointmentsForDoctor($appointments, $staff, $clinicId))
                ->selectRaw('id, ROW_NUMBER() OVER (PARTITION BY patient_id ORDER BY appointment_date DESC, start_time DESC) AS visit_rank');
            $latestIds = \Illuminate\Support\Facades\DB::connection((new Appointment)->getConnectionName())
                ->query()->fromSub($ranked, 'ranked')->where('visit_rank', 1)->pluck('id');
            $latestRows = Appointment::with(['branch:id,name'])
                ->whereIn('id', $latestIds)
                ->get()
                ->groupBy('patient_id');

            foreach ($latestRows as $pId => $appts) {
                $latest = $appts->first();
                $latestAppointments[$pId] = [
                    'id' => $latest->id,
                    'booking_code' => $latest->booking_code,
                    'appointment_date' => $latest->appointment_date ? Carbon::parse($latest->appointment_date)->format('Y-m-d') : null,
                    'start_time' => $latest->start_time ? substr((string) $latest->start_time, 0, 5) : null,
                    'status' => $latest->status,
                    'status_label' => __($this->statusLabels[$latest->status] ?? $latest->status),
                    'branch_name' => $latest->branch?->name,
                ];
            }
        }

        // Patient notes hold medical details (allergies, chronic conditions): only for staff
        // allowed to see the medical record.
        $canSeeMedical = $staff->hasPermission(\App\Support\MedicalRecordsPermission::KEY);
        $patientsData = collect($paginated->items())->map(function (Patient $patient) use ($latestAppointments, $canSeeMedical) {
            return [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'email' => $patient->email,
                'notes' => $canSeeMedical ? $patient->notes : null,
                'is_phone_verified' => ! is_null($patient->phone_verified_at),
                'total_appointments' => (int) $patient->appointments_count,
                'last_appointment' => $latestAppointments[$patient->id] ?? null,
                'created_at' => $patient->created_at?->toIso8601String(),
            ];
        });

        return [
            'success' => true,
            'data' => [
                'patients' => $patientsData,
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                ],
            ],
        ];
    }

    /**
     * Open patient file: personal info, operational statistics, and appointment history.
     *
     * @return array<string, mixed>
     */
    public function getPatientFile(ClinicStaff $staff, int $patientId): array
    {
        $canSeeMedical = $staff->hasPermission(\App\Support\MedicalRecordsPermission::KEY);
        $clinicId = (int) $staff->clinic_id;

        /** @var Patient|null $patient */
        $patient = Patient::where('clinic_id', $clinicId)
            ->where('id', $patientId)
            ->first();

        if ($patient && $staff->staff_type === 'doctor'
            && ! app(DoctorPatientAccessService::class)->canAccessPatient($staff, $clinicId, $patientId)) {
            $patient = null;
        }

        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض غير موجود في هذه العيادة.'),
            ];
        }

        // Appointments history
        $appointments = Appointment::with([
            'branch:id,name',
            'doctor:id,name,staff_type',
        ])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->when($staff->staff_type === 'doctor', fn ($appointments) => app(DoctorPatientAccessService::class)->scopeAppointmentsForDoctor($appointments, $staff, $clinicId))
            ->orderBy('appointment_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        $totalAppointments = $appointments->count();
        $completedVisits = $appointments->where('status', 'completed')->count();
        $cancelledCount = $appointments->whereIn('status', ['cancelled', 'rejected'])->count();

        $today = Carbon::today()->toDateString();
        $upcomingCount = $appointments->filter(function ($appt) use ($today) {
            $apptDate = $appt->appointment_date ? Carbon::parse($appt->appointment_date)->format('Y-m-d') : null;

            return in_array($appt->status, ['pending', 'confirmed', 'rescheduled'], true)
                && $apptDate !== null
                && $apptDate >= $today;
        })->count();

        // Last completed visit or most recent visit
        $lastCompleted = $appointments->where('status', 'completed')->first();
        $lastVisitDate = $lastCompleted && $lastCompleted->appointment_date
            ? Carbon::parse($lastCompleted->appointment_date)->format('Y-m-d')
            : null;

        $formattedAppointments = $appointments->map(function (Appointment $appt) use ($canSeeMedical) {
            return [
                'id' => $appt->id,
                'booking_code' => $appt->booking_code,
                'appointment_date' => $appt->appointment_date ? Carbon::parse($appt->appointment_date)->format('Y-m-d') : null,
                'start_time' => $appt->start_time ? substr((string) $appt->start_time, 0, 5) : null,
                'end_time' => $appt->end_time ? substr((string) $appt->end_time, 0, 5) : null,
                'status' => $appt->status,
                'status_label' => __($this->statusLabels[$appt->status] ?? $appt->status),
                'notes' => $canSeeMedical ? $appt->notes : null,
                'rejection_reason' => $appt->rejection_reason,
                'branch' => $appt->branch ? [
                    'id' => $appt->branch->id,
                    'name' => $appt->branch->name,
                ] : null,
                'doctor' => $appt->doctor ? [
                    'id' => $appt->doctor->id,
                    'name' => $appt->doctor->name,
                ] : null,
                'created_at' => $appt->created_at?->toIso8601String(),
            ];
        })->values();

        return [
            'success' => true,
            'status_code' => 200,
            'data' => [
                'patient' => [
                    'id' => $patient->id,
                    'clinic_id' => $patient->clinic_id,
                    'name' => $patient->name,
                    'phone' => $patient->phone,
                    'email' => $patient->email,
                    'notes' => $canSeeMedical ? $patient->notes : null,
                    'is_phone_verified' => ! is_null($patient->phone_verified_at),
                    'phone_verified_at' => $patient->phone_verified_at?->toIso8601String(),
                    'is_workspace_patient' => ! is_null($patient->global_profile_id),
                    'registered_at' => $patient->created_at?->toIso8601String(),
                ],
                'statistics' => [
                    'total_appointments' => $totalAppointments,
                    'completed_visits_count' => $completedVisits,
                    'upcoming_appointments_count' => $upcomingCount,
                    'cancelled_appointments_count' => $cancelledCount,
                    'last_visit_date' => $lastVisitDate,
                ],
                'appointments' => $formattedAppointments,
            ],
        ];
    }

    /**
     * Update simple contact details and operational notes for a patient.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updatePatientContact(ClinicStaff $staff, int $patientId, array $data): array
    {
        // Permission check: Doctor always has permission; staff requires manage_patients
        if ($staff->staff_type !== 'doctor' && ! $staff->hasPermission('manage_patients')) {
            return [
                'success' => false,
                'status_code' => 403,
                'message' => __('ليس لديك صلاحية لتعديل وإدارة بيانات المرضى.'),
            ];
        }

        $clinicId = (int) $staff->clinic_id;

        /** @var Patient|null $patient */
        $patient = Patient::where('clinic_id', $clinicId)
            ->where('id', $patientId)
            ->first();

        if ($patient && $staff->staff_type === 'doctor'
            && ! app(DoctorPatientAccessService::class)->canAccessPatient($staff, $clinicId, $patientId)) {
            $patient = null;
        }

        if (! $patient) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => __('المريض غير موجود في هذه العيادة.'),
            ];
        }

        // Update fields if present
        if (array_key_exists('name', $data)) {
            $patient->name = trim((string) $data['name']);
        }
        if (array_key_exists('phone', $data)) {
            $patient->phone = trim((string) $data['phone']);
        }
        if (array_key_exists('email', $data)) {
            $patient->email = ! empty($data['email']) ? trim((string) $data['email']) : null;
        }
        // notes is the medical JSON (allergies, conditions, ...): a text note is kept under its own key
        // instead of replacing it, and only staff allowed to see the medical record may change it.
        if (array_key_exists('notes', $data) && $staff->hasPermission(\App\Support\MedicalRecordsPermission::KEY)) {
            $current = is_array($patient->notes) ? $patient->notes : [];
            $text = trim((string) ($data['notes'] ?? ''));
            if ($text === '') {
                unset($current['general_note']);
            } else {
                $current['general_note'] = $text;
            }
            $patient->notes = $current ?: null;
        }

        $patient->save();

        return [
            'success' => true,
            'status_code' => 200,
            'message' => __('تم تحديث بيانات المريض بنجاح.'),
            'data' => [
                'id' => $patient->id,
                'clinic_id' => $patient->clinic_id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'email' => $patient->email,
                // The medical notes go back only to staff allowed to see them.
                'notes' => $staff->hasPermission(\App\Support\MedicalRecordsPermission::KEY) ? $patient->notes : null,
                'updated_at' => $patient->updated_at?->toIso8601String(),
            ],
        ];
    }
}
