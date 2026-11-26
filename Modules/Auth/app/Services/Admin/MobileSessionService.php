<?php

declare(strict_types=1);

namespace Modules\Auth\Services\Admin;

use Illuminate\Support\Facades\DB;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class MobileSessionService
{
    public function paginate(array $filters): array
    {
        $query = DB::table('personal_access_tokens')
            ->select(['id', 'tokenable_type', 'tokenable_id', 'name', 'abilities', 'last_used_at', 'created_at'])
            ->latest('last_used_at');

        if (! empty($filters['token_name'])) {
            $query->where('name', $filters['token_name']);
        }
        if (($filters['tokenable_type'] ?? null) === 'patient') {
            $query->where('tokenable_type', 'like', '%Patient%');
        } elseif (($filters['tokenable_type'] ?? null) === 'staff') {
            $query->where('tokenable_type', 'like', '%Staff%');
        }

        $tokens = $query->paginate(20)->withQueryString();
        $patientIds = [];
        $staffIds = [];
        foreach ($tokens as $token) {
            if (str_contains($token->tokenable_type, 'Patient')) {
                $patientIds[] = $token->tokenable_id;
            } elseif (str_contains($token->tokenable_type, 'Staff')) {
                $staffIds[] = $token->tokenable_id;
            }
        }

        $patients = $patientIds === []
            ? collect()
            : Patient::select(['id', 'clinic_id', 'name', 'phone'])
                ->with(['clinic:id,name'])
                ->whereIn('id', array_unique($patientIds))
                ->get()
                ->keyBy('id');
        $staffs = $staffIds === []
            ? collect()
            : ClinicStaff::select(['id', 'clinic_id', 'name', 'phone'])
                ->with(['clinic:id,name'])
                ->whereIn('id', array_unique($staffIds))
                ->get()
                ->keyBy('id');
        foreach ($tokens as $token) {
            if (str_contains($token->tokenable_type, 'Patient')) {
                $token->user = $patients->get($token->tokenable_id);
                $token->role_label = 'مريض (Patient)';
            } elseif (str_contains($token->tokenable_type, 'Staff')) {
                $token->user = $staffs->get($token->tokenable_id);
                $token->role_label = 'طاقم / طبيب (Staff)';
            } else {
                $token->user = null;
                $token->role_label = 'مستخدم نظام';
            }
        }

        $tokenCounts = DB::table('personal_access_tokens')
            ->selectRaw('COUNT(*) as total_tokens')
            ->selectRaw("SUM(CASE WHEN tokenable_type LIKE '%Patient%' THEN 1 ELSE 0 END) as patient_tokens")
            ->selectRaw("SUM(CASE WHEN tokenable_type LIKE '%Staff%' THEN 1 ELSE 0 END) as staff_tokens")
            ->first();

        return [
            'tokens' => $tokens,
            'totalTokens' => (int) ($tokenCounts->total_tokens ?? 0),
            'patientTokensCount' => (int) ($tokenCounts->patient_tokens ?? 0),
            'staffTokensCount' => (int) ($tokenCounts->staff_tokens ?? 0),
        ];
    }

    public function revoke(int $id): void
    {
        DB::table('personal_access_tokens')->where('id', $id)->delete();
    }

    public function revokeAll(string $tokenableType, int $tokenableId): void
    {
        DB::table('personal_access_tokens')
            ->where('tokenable_type', $tokenableType)
            ->where('tokenable_id', $tokenableId)
            ->delete();
    }
}
