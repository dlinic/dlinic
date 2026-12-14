<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;

/**
 * Size limits for every clinic: at most 5 branches, and at most 10 staff members per branch
 * (the doctor not counted).
 */
final class ClinicLimits
{
    public const MAX_BRANCHES = 5;

    public const MAX_STAFF_PER_BRANCH = 10;

    /** The message to show when the clinic already has the most branches, or null when one more fits. */
    public static function branchLimitMessage(int $clinicId): ?string
    {
        $count = Branch::withoutGlobalScopes()->where('clinic_id', $clinicId)->count();

        return $count >= self::MAX_BRANCHES
            ? __('وصلت العيادة للحد الأقصى من الفروع (:max فروع).', ['max' => self::MAX_BRANCHES])
            : null;
    }

    /**
     * The message to show when putting a staff member on these branches would pass the limit,
     * or null when it fits. $staffId is the member being edited (already counted where they are).
     *
     * @param  array<int, int|string>  $branchIds
     */
    public static function staffLimitMessage(int $clinicId, array $branchIds, ?int $staffId = null): ?string
    {
        $branchIds = array_values(array_unique(array_map('intval', array_filter($branchIds))));

        foreach ($branchIds as $branchId) {
            $count = DB::table('staff_branches')
                ->join('clinic_staff', 'clinic_staff.id', '=', 'staff_branches.clinic_staff_id')
                ->where('staff_branches.branch_id', $branchId)
                ->where('clinic_staff.clinic_id', $clinicId)
                ->where('clinic_staff.staff_type', '!=', 'doctor')
                ->when($staffId, fn ($q) => $q->where('clinic_staff.id', '!=', $staffId))
                ->distinct()
                ->count('clinic_staff.id');

            if ($count >= self::MAX_STAFF_PER_BRANCH) {
                $name = Branch::withoutGlobalScopes()->whereKey($branchId)->value('name');

                return __('الفرع :branch وصل للحد الأقصى من الموظفين (:max موظفين).', [
                    'branch' => (string) $name,
                    'max' => self::MAX_STAFF_PER_BRANCH,
                ]);
            }
        }

        // Staff with no branch chosen still count toward the clinic as a whole.
        if ($branchIds === []) {
            $branches = max(1, Branch::withoutGlobalScopes()->where('clinic_id', $clinicId)->count());
            $total = ClinicStaff::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('staff_type', '!=', 'doctor')
                ->when($staffId, fn ($q) => $q->whereKeyNot($staffId))
                ->count();

            if ($total >= $branches * self::MAX_STAFF_PER_BRANCH) {
                return __('وصلت العيادة للحد الأقصى من الموظفين (:max موظفين لكل فرع).', ['max' => self::MAX_STAFF_PER_BRANCH]);
            }
        }

        return null;
    }
}
