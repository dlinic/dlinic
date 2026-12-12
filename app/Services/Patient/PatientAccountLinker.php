<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Scopes\TenantScope;
use Illuminate\Support\Collection;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Patient\Models\Patient;

/**
 * Ties a clinic's patient file (made at reception for someone without the app) to the app
 * account with the same verified phone number.
 *
 * Rule: an account has at most one file per clinic. A file is linked only when it is the
 * single unlinked file on that phone in that clinic and the account has none there yet.
 * Several files on one phone (a mother's number used for her children) are left unlinked:
 * which of them is the account holder is decided with the family-members work.
 */
class PatientAccountLinker
{
    /**
     * After sign-up (phone verified by OTP): link the account to the clinic files reception
     * already made under its phone number. Returns the linked files.
     *
     * @return Collection<int, Patient>
     */
    public function linkExistingClinicFiles(PatientGlobalProfile $profile): Collection
    {
        $phone = trim((string) $profile->phone);
        if ($phone === '') {
            return collect();
        }

        $files = Patient::withoutGlobalScope(TenantScope::class)
            ->where('phone', $phone)
            ->get(['id', 'clinic_id', 'global_profile_id']);

        $linked = collect();
        foreach ($files->groupBy('clinic_id') as $clinicId => $clinicFiles) {
            if ($clinicFiles->contains(fn (Patient $file) => (int) $file->global_profile_id === (int) $profile->id)) {
                continue;
            }
            $unlinked = $clinicFiles->whereNull('global_profile_id');
            if ($unlinked->count() !== 1) {
                continue;
            }

            $file = $unlinked->first();
            $updated = Patient::withoutGlobalScope(TenantScope::class)
                ->whereKey($file->id)
                ->whereNull('global_profile_id')
                ->update(['global_profile_id' => $profile->id, 'phone_verified_at' => now()]);
            if ($updated) {
                $linked->push(Patient::withoutGlobalScope(TenantScope::class)->find($file->id));
            }
        }

        return $linked->filter()->values();
    }

    /**
     * Reception is making a new clinic file on this phone: the app account it should belong
     * to, when the number has an account and that account has no file in this clinic yet.
     */
    public function accountForNewClinicFile(int $clinicId, string $phone): ?int
    {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }

        $profileId = PatientGlobalProfile::where('phone', $phone)->value('id');
        if (! $profileId) {
            return null;
        }

        $alreadyHasFile = Patient::withoutGlobalScope(TenantScope::class)
            ->where('clinic_id', $clinicId)
            ->where('global_profile_id', $profileId)
            ->exists();

        return $alreadyHasFile ? null : (int) $profileId;
    }

    /**
     * Joining a clinic (QR or code): reuse the clinic file reception already made on this
     * phone instead of opening a second one, under the same one-unlinked-file rule.
     */
    public function claimClinicFile(PatientGlobalProfile $profile, int $clinicId): ?Patient
    {
        $unlinked = Patient::withoutGlobalScope(TenantScope::class)
            ->where('clinic_id', $clinicId)
            ->where('phone', trim((string) $profile->phone))
            ->whereNull('global_profile_id')
            ->get();
        if ($unlinked->count() !== 1) {
            return null;
        }

        $file = $unlinked->first();
        $updated = Patient::withoutGlobalScope(TenantScope::class)
            ->whereKey($file->id)
            ->whereNull('global_profile_id')
            ->update(['global_profile_id' => $profile->id, 'phone_verified_at' => now()]);

        return $updated ? $file->fresh() : null;
    }
}
