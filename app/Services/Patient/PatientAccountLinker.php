<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Scopes\TenantScope;
use App\Support\NationalId;
use Illuminate\Support\Collection;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Patient\Models\Patient;

/**
 * Ties a clinic's patient file (made at reception for someone without the app) to an app
 * account. A verified phone alone is not enough: numbers get sold or are typed wrong.
 *
 * In each clinic an account gets at most one file, chosen like this:
 *  1. the unlinked file with the account's national ID / passport (whatever its phone); else
 *  2. the single unlinked file on the account's phone that has no ID of its own, when its
 *     first name and birth date (or age, within a year) match the account.
 * A file with a different ID is someone else and is never linked. Anything ambiguous stays
 * unlinked: the clinic can still link it.
 */
class PatientAccountLinker
{
    /**
     * After sign-up (phone verified by OTP): link the account to the clinic files that are
     * this person's. Returns the linked files.
     *
     * @return Collection<int, Patient>
     */
    public function linkExistingClinicFiles(PatientGlobalProfile $profile): Collection
    {
        $files = $this->candidateFiles($profile)->get();

        $linked = collect();
        foreach ($files->groupBy('clinic_id') as $clinicId => $clinicFiles) {
            if ($this->accountHasFileIn($profile, (int) $clinicId)) {
                continue;
            }
            $file = $this->pickFile($profile, $clinicFiles);
            if ($file && ($done = $this->link($profile, $file))) {
                $linked->push($done);
            }
        }

        return $linked->values();
    }

    /**
     * Joining a clinic (QR or code): reuse this person's file there instead of opening a
     * second one.
     */
    public function claimClinicFile(PatientGlobalProfile $profile, int $clinicId): ?Patient
    {
        if ($this->accountHasFileIn($profile, $clinicId)) {
            return null;
        }
        $file = $this->pickFile($profile, $this->candidateFiles($profile)->where('clinic_id', $clinicId)->get());

        return $file ? $this->link($profile, $file) : null;
    }

    /**
     * Reception is opening a new clinic file: the app account it may belong to.
     *
     * - The ID typed at reception is an account's ID → that account, no question asked.
     * - Otherwise an account on the phone → reception must confirm it is the same person
     *   (needs_confirmation), unless that account has a different ID (then: nobody).
     * Accounts that already have a file in this clinic are never returned.
     *
     * @return array{profile: ?PatientGlobalProfile, needs_confirmation: bool}
     */
    public function accountForNewClinicFile(int $clinicId, ?string $phone, ?string $idHash = null): array
    {
        $none = ['profile' => null, 'needs_confirmation' => false];

        if ($idHash) {
            $byId = PatientGlobalProfile::where('national_id_hash', $idHash)->first();
            if ($byId) {
                if ($this->accountHasFileIn($byId, $clinicId)) {
                    return $none;
                }

                // A profile a family added (no account of its own): the family typed this ID, so reception
                // confirms it is the person in front of them before the family sees this file.
                return ['profile' => $byId, 'needs_confirmation' => $byId->isManagedOnly()];
            }
        }

        $phone = trim((string) $phone);
        if ($phone === '') {
            return $none;
        }
        $byPhone = PatientGlobalProfile::where('phone', $phone)->first();
        if (! $byPhone || $this->accountHasFileIn($byPhone, $clinicId)) {
            return $none;
        }
        if ($idHash && $byPhone->national_id_hash && ! hash_equals((string) $byPhone->national_id_hash, $idHash)) {
            return $none; // the account holder has another ID: this is someone else
        }

        return ['profile' => $byPhone, 'needs_confirmation' => true];
    }

    /** First name and birth date (or age) of a file agree with the account. */
    public function samePerson(PatientGlobalProfile $profile, Patient $file): bool
    {
        if (! NationalId::firstNamesMatch($profile->name, $file->name)) {
            return false;
        }

        if ($file->birth_date && $profile->birth_date) {
            return $file->birth_date->isSameDay($profile->birth_date);
        }

        $accountAge = $profile->birth_date ? $profile->birth_date->age : ($profile->age !== null ? (int) $profile->age : null);
        $fileAge = $file->birth_date ? $file->birth_date->age : ($file->age !== null ? (int) $file->age : null);
        if ($accountAge === null || $fileAge === null) {
            return false; // nothing to compare: not enough to hand over a medical file
        }

        return abs($accountAge - $fileAge) <= 1;
    }

    private function candidateFiles(PatientGlobalProfile $profile)
    {
        $phone = trim((string) $profile->phone);
        $hash = $profile->national_id_hash;

        return Patient::withoutGlobalScope(TenantScope::class)
            ->whereNull('global_profile_id')
            ->where(function ($q) use ($phone, $hash) {
                $q->whereRaw('1 = 0');
                if ($phone !== '') {
                    $q->orWhere('phone', $phone);
                }
                if ($hash) {
                    $q->orWhere('national_id_hash', $hash);
                }
            });
    }

    /** @param Collection<int, Patient> $files unlinked files of one clinic */
    private function pickFile(PatientGlobalProfile $profile, Collection $files): ?Patient
    {
        if ($profile->national_id_hash) {
            $byId = $files->filter(fn (Patient $f) => $f->national_id_hash && hash_equals((string) $f->national_id_hash, (string) $profile->national_id_hash));
            if ($byId->count() === 1) {
                return $byId->first();
            }
            if ($byId->count() > 1) {
                return null;
            }
        }

        $onPhone = $files->filter(fn (Patient $f) => ! $f->national_id_hash && trim((string) $f->phone) === trim((string) $profile->phone));
        if ($onPhone->count() !== 1) {
            return null; // several people on this number, or none
        }

        return $this->samePerson($profile, $onPhone->first()) ? $onPhone->first() : null;
    }

    private function accountHasFileIn(PatientGlobalProfile $profile, int $clinicId): bool
    {
        return Patient::withoutGlobalScope(TenantScope::class)
            ->where('clinic_id', $clinicId)
            ->where('global_profile_id', $profile->id)
            ->exists();
    }

    private function link(PatientGlobalProfile $profile, Patient $file): ?Patient
    {
        $changes = [
            'global_profile_id' => $profile->id,
            'phone' => $profile->phone, // the verified number
            'phone_verified_at' => now(),
        ];
        if (! $file->national_id_hash && $profile->national_id_hash) {
            $changes += Patient::identityAttributes($profile->id_document_type, $profile->national_id);
            $changes['national_id'] = encrypt($changes['national_id'], false);
        }

        $updated = Patient::withoutGlobalScope(TenantScope::class)
            ->whereKey($file->id)
            ->whereNull('global_profile_id')
            ->update($changes);

        return $updated ? Patient::withoutGlobalScope(TenantScope::class)->find($file->id) : null;
    }
}
