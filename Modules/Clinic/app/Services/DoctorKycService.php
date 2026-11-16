<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;

class DoctorKycService
{
    public function listing(array $filters): array
    {
        $query = ClinicStaff::query()->with(['clinic', 'role'])->where('staff_type', 'doctor')->latest();
        if (! empty($filters['status'])) $query->where('kyc_status', $filters['status']);
        if (! empty($filters['clinic_id'])) $query->where('clinic_id', $filters['clinic_id']);
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('medical_syndicate_number', 'like', "%{$search}%")
                ->orWhere('medical_license_number', 'like', "%{$search}%"));
        }

        return [
            'doctors' => $query->paginate(15)->withQueryString(),
            'clinics' => Clinic::orderBy('name')->get(),
            'pendingCount' => ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'pending')->count(),
            'approvedCount' => ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'approved')->count(),
            'rejectedCount' => ClinicStaff::where('staff_type', 'doctor')->where('kyc_status', 'rejected')->count(),
        ];
    }

    public function find(int $doctorId): ClinicStaff
    {
        return ClinicStaff::with(['clinic', 'role'])->findOrFail($doctorId);
    }

    public function approve(int $doctorId, ?int $adminId): ClinicStaff
    {
        $doctor = ClinicStaff::findOrFail($doctorId);
        $doctor->update(['kyc_status' => 'approved', 'kyc_verified_at' => now(), 'kyc_verified_by' => $adminId, 'is_active' => true]);

        return $doctor;
    }

    public function reject(int $doctorId, string $reason, ?int $adminId): ClinicStaff
    {
        $doctor = ClinicStaff::findOrFail($doctorId);
        $doctor->update(['kyc_status' => 'rejected', 'kyc_notes' => $reason, 'kyc_verified_at' => now(), 'kyc_verified_by' => $adminId, 'is_active' => false]);

        return $doctor;
    }
}
