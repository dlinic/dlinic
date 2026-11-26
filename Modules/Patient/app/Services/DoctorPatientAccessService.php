<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

/**
 * Applies the doctor-to-patient care relationship at patient-data boundaries.
 * A same-clinic match alone is never sufficient for a doctor to access a chart.
 */
class DoctorPatientAccessService
{
    /** @var array<int, array<int>> */
    private array $branchIdsByDoctor = [];

    /**
     * Restrict a patient query to patients assigned to the doctor or with a
     * clinical record authored by that doctor in the same clinic.
     */
    public function scopePatientsForDoctor(Builder $query, ClinicStaff $doctor, int $clinicId): Builder
    {
        if (! $this->isValidDoctor($doctor, $clinicId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('clinic_id', $clinicId)
            ->where(function (Builder $patients) use ($doctor, $clinicId): void {
                $patients
                    ->whereHas('appointments', fn (Builder $appointments) => $this->scopeAppointmentsForDoctor($appointments, $doctor, $clinicId))
                    ->orWhereHas('prescriptions', fn (Builder $prescriptions) => $prescriptions
                        ->where('clinic_id', $clinicId)
                        ->where('doctor_id', $doctor->id))
                    ->orWhereHas('labReports', fn (Builder $reports) => $reports
                        ->where('clinic_id', $clinicId)
                        ->where('doctor_id', $doctor->id));
            });
    }

    /** Restrict appointments to active care assignments for this doctor. */
    public function scopeAppointmentsForDoctor(Builder $query, ClinicStaff $doctor, int $clinicId): Builder
    {
        if (! $this->isValidDoctor($doctor, $clinicId)) {
            return $query->whereRaw('1 = 0');
        }

        $query
            ->where('clinic_id', $clinicId)
            ->where('clinic_staff_id', $doctor->id)
            ->whereNotIn('status', ['cancelled', 'canceled', 'rejected', 'no_show', 'expired']);

        $branchIds = $this->assignedBranchIds($doctor);
        if ($branchIds !== []) {
            $query->whereIn('branch_id', $branchIds);
        }

        return $query;
    }

    /**
     * Restrict prescription history to the doctor, patient uploads, or a
     * prescription linked to one of the doctor's own eligible appointments.
     */
    public function scopePrescriptionsForDoctor(Builder $query, ClinicStaff $doctor, int $clinicId): Builder
    {
        if (! $this->isValidDoctor($doctor, $clinicId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('clinic_id', $clinicId)
            ->where(function (Builder $records) use ($doctor, $clinicId): void {
                $records
                    ->where('doctor_id', $doctor->id)
                    ->orWhereNull('doctor_id')
                    ->orWhereHas('appointment', fn (Builder $appointments) => $this->scopeAppointmentsForDoctor($appointments, $doctor, $clinicId));
            });
    }

    /** Patient uploads and the current doctor's reports are visible in care. */
    public function scopeLabReportsForDoctor(Builder $query, ClinicStaff $doctor, int $clinicId): Builder
    {
        if (! $this->isValidDoctor($doctor, $clinicId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('clinic_id', $clinicId)
            ->where(function (Builder $records) use ($doctor): void {
                $records->where('doctor_id', $doctor->id)->orWhereNull('doctor_id');
            });
    }

    public function canAccessPatient(ClinicStaff $doctor, int $clinicId, int $patientId): bool
    {
        $query = Patient::withoutGlobalScopes()->whereKey($patientId);

        return $this->scopePatientsForDoctor($query, $doctor, $clinicId)->exists();
    }

    private function isValidDoctor(ClinicStaff $doctor, int $clinicId): bool
    {
        return $doctor->staff_type === 'doctor'
            && (int) $doctor->clinic_id === $clinicId
            && (bool) $doctor->is_active;
    }

    /** @return array<int> */
    private function assignedBranchIds(ClinicStaff $doctor): array
    {
        $doctorId = (int) $doctor->id;
        if (! array_key_exists($doctorId, $this->branchIdsByDoctor)) {
            $doctor->loadMissing('branches');
            $branchIds = $doctor->branches->modelKeys();
            if ($branchIds === [] && $doctor->branch_id) {
                $branchIds = [(int) $doctor->branch_id];
            }
            $this->branchIdsByDoctor[$doctorId] = $branchIds;
        }

        return $this->branchIdsByDoctor[$doctorId];
    }
}
