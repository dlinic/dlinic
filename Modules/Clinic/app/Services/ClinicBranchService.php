<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Branch;
use App\Models\Clinic;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ClinicBranchService
{
    /**
     * Verify user authorization for accessing the given clinic workspace.
     *
     * @throws ValidationException
     */
    public function authorizeClinicAccess(?Authenticatable $user, int $clinicId): void
    {
        if (!$user) {
            return;
        }

        if (method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
            if ($token) {
                $clinicAbilities = collect($token->abilities ?? [])
                    ->filter(fn($ability) => str_starts_with($ability, 'clinic:'));

                if ($clinicAbilities->isNotEmpty()) {
                    $allowedClinicIds = $clinicAbilities
                        ->map(fn($ability) => (int) str_replace('clinic:', '', $ability))
                        ->all();

                    if (!in_array($clinicId, $allowedClinicIds, true)) {
                        throw ValidationException::withMessages([
                            'clinic_id' => ['هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (Workspace مختلف).'],
                        ]);
                    }
                } elseif (!empty($user->clinic_id) && (int) $user->clinic_id !== $clinicId) {
                    throw ValidationException::withMessages([
                        'clinic_id' => ['هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (العيادة لا تتطابق مع حساب المستخدم).'],
                    ]);
                }
            }
        }
    }

    /**
     * Get active branches for a specific clinic.
     */
    public function getActiveBranches(int $clinicId): Collection
    {
        return Branch::where('clinic_id', $clinicId)
            ->where('status', 'active')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Get active branches for patient booking with their active schedules.
     */
    public function getActiveBranchesForPatient(int $clinicId, ?int $doctorId = null): Collection
    {
        return Branch::where('clinic_id', $clinicId)
            ->where('status', 'active')
            ->with(['schedules' => function ($q) use ($doctorId) {
                $q->where('is_active', true);
                if ($doctorId) {
                    $q->where(function ($sub) use ($doctorId) {
                        $sub->where('clinic_staff_id', $doctorId)
                            ->orWhereNull('clinic_staff_id');
                    });
                }
                $q->orderBy('start_time', 'asc');
            }])
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Get a specific branch for a clinic.
     */
    public function getBranch(int $clinicId, int $branchId): ?Branch
    {
        return Branch::where('clinic_id', $clinicId)
            ->where('id', $branchId)
            ->where('status', 'active')
            ->first();
    }
}

