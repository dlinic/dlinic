<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;

class DoctorKycService
{
    public function listing(array $filters): array
    {
        $query = ClinicStaff::query()
            ->select([
                'id', 'clinic_id', 'name', 'phone', 'title', 'specialty',
                'medical_syndicate_number', 'medical_license_number', 'kyc_status', 'created_at',
            ])
            ->with(['clinic:id,name'])
            ->where('staff_type', 'doctor')
            ->latest('id');
        if (! empty($filters['status'])) $query->where('kyc_status', $filters['status']);
        if (! empty($filters['clinic_id'])) $query->where('clinic_id', $filters['clinic_id']);
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('medical_syndicate_number', 'like', "%{$search}%")
                ->orWhere('medical_license_number', 'like', "%{$search}%"));
        }

        $statusCounts = ClinicStaff::where('staff_type', 'doctor')
            ->selectRaw("SUM(CASE WHEN kyc_status = 'pending' THEN 1 ELSE 0 END) as pending_count")
            ->selectRaw("SUM(CASE WHEN kyc_status = 'approved' THEN 1 ELSE 0 END) as approved_count")
            ->selectRaw("SUM(CASE WHEN kyc_status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
            ->first();

        return [
            'doctors' => $query->paginate(15)->withQueryString(),
            'clinics' => Clinic::orderBy('name')->get(['id', 'name']),
            'pendingCount' => (int) ($statusCounts->pending_count ?? 0),
            'approvedCount' => (int) ($statusCounts->approved_count ?? 0),
            'rejectedCount' => (int) ($statusCounts->rejected_count ?? 0),
        ];
    }

    public function find(int $doctorId): ClinicStaff
    {
        return ClinicStaff::with(['clinic:id,name'])->findOrFail($doctorId);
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
