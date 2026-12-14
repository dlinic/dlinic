<?php

namespace App\Support\Family;

use App\Models\Family\PatientFamilyLink;
use Modules\Appointment\Models\Appointment;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Patient\Models\Patient;

/**
 * Who may act for whom in the patient app.
 *
 * - An account acts on its own clinic files (one per clinic).
 * - A guardian also acts on the clinic files of family members who are not independent.
 * - Once a member is independent the guardian can still book for them and manage the
 *   bookings the guardian made, but medical data is the member's unless they allow it.
 */
class FamilyAccess
{
    /** @var array<string, mixed> per-request memo */
    private static array $memo = [];

    public static function flush(): void
    {
        self::$memo = [];
    }

    /** Clinic files of the account itself (all clinics). @return array<int, int> */
    public static function ownPatientIds(Patient|PatientGlobalProfile $actor): array
    {
        if ($actor instanceof PatientGlobalProfile) {
            return self::filesOfProfiles([$actor->id]);
        }

        $ids = [(int) $actor->id];
        if ($actor->global_profile_id) {
            $ids = array_merge($ids, self::filesOfProfiles([(int) $actor->global_profile_id]));
        }

        return array_values(array_unique($ids));
    }

    /** Own files + files of members the account fully manages. @return array<int, int> */
    public static function bookingPatientIds(Patient|PatientGlobalProfile $actor): array
    {
        $profileId = self::profileId($actor);
        $ids = self::ownPatientIds($actor);
        if ($profileId) {
            $ids = array_merge($ids, self::filesOfProfiles(self::memberProfileIds($profileId, dependentOnly: true)));
        }

        return array_values(array_unique($ids));
    }

    /**
     * Files whose medical records (prescriptions, results, history) this account may open:
     * its own, members it manages, and independent members who allowed it. A clinic file
     * still waiting for reception to confirm it is the member is left out.
     *
     * @return array<int, int>
     */
    public static function medicalPatientIds(Patient|PatientGlobalProfile $actor): array
    {
        $ids = self::ownPatientIds($actor);
        $profileId = self::profileId($actor);
        if (! $profileId) {
            return $ids;
        }
        $memberIds = PatientFamilyLink::active()->where('guardian_profile_id', $profileId)->get()
            ->filter(fn (PatientFamilyLink $l) => $l->guardianSeesMedical())
            ->pluck('member_profile_id')->map(fn ($id) => (int) $id)->all();
        if ($memberIds) {
            $files = Patient::withoutGlobalScopes()->whereIn('global_profile_id', $memberIds)->get(['id', 'notes']);
            foreach ($files as $file) {
                if (! self::waitingForClinicConfirmation($file)) {
                    $ids[] = (int) $file->id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /** A clinic file the family linked by national ID that reception has not confirmed yet. */
    public static function waitingForClinicConfirmation(Patient $file): bool
    {
        $notes = is_array($file->notes) ? $file->notes : (json_decode((string) $file->notes, true) ?: []);

        return ! empty($notes['family_confirm_pending']);
    }

    /** May this patient account see / pay / cancel / move this booking? */
    public static function canActOnAppointment(Patient|PatientGlobalProfile $actor, Appointment $appointment): bool
    {
        if (in_array((int) $appointment->patient_id, self::bookingPatientIds($actor), true)) {
            return true;
        }

        // A booking the guardian made for a member who has since become independent.
        $bookedBy = (int) ($appointment->booked_by_patient_id ?? 0);
        if ($bookedBy && in_array($bookedBy, self::ownPatientIds($actor), true)) {
            $memberProfileId = (int) (Patient::withoutGlobalScopes()->whereKey($appointment->patient_id)->value('global_profile_id') ?? 0);
            $profileId = self::profileId($actor);

            return $memberProfileId && $profileId && in_array($memberProfileId, self::memberProfileIds($profileId, dependentOnly: false), true);
        }

        return false;
    }

    /**
     * The active link through which this account manages a member (null if it does not).
     */
    public static function linkFor(int $guardianProfileId, int $memberProfileId): ?PatientFamilyLink
    {
        return PatientFamilyLink::active()
            ->where('guardian_profile_id', $guardianProfileId)
            ->where('member_profile_id', $memberProfileId)
            ->first();
    }

    /** Active links of guardians managing this member profile. @return \Illuminate\Support\Collection<int, PatientFamilyLink> */
    public static function guardianLinksOf(int $memberProfileId)
    {
        // Memo per request only (staff lists ask for the same patients many times).
        $key = spl_object_id(request()).':guardians:'.$memberProfileId;
        if (count(self::$memo) > 500) {
            self::$memo = [];
        }

        return self::$memo[$key] ??= PatientFamilyLink::active()->where('member_profile_id', $memberProfileId)->with('guardian')->get();
    }

    /**
     * Load the guardian links of every patient in a staff list with one query, so the
     * per-row guardianLabel()/contactPhone() calls read the memo instead of the database.
     *
     * @param  iterable<mixed>  $rows  patients, or rows with a ->patient
     */
    public static function preloadFor(iterable $rows): void
    {
        $profileIds = [];
        foreach ($rows as $row) {
            $patient = $row instanceof Patient ? $row : (is_object($row) && isset($row->patient) ? $row->patient : null);
            $profileId = (int) ($patient?->global_profile_id ?? 0);
            if ($profileId > 0) {
                $profileIds[$profileId] = true;
            }
        }
        $prefix = spl_object_id(request()).':guardians:';
        $profileIds = array_values(array_filter(array_keys($profileIds), fn ($id) => ! isset(self::$memo[$prefix.$id])));
        if ($profileIds === []) {
            return;
        }
        if (count(self::$memo) + count($profileIds) > 500) {
            self::$memo = [];
        }

        $links = PatientFamilyLink::active()->whereIn('member_profile_id', $profileIds)->with('guardian')->get()->groupBy('member_profile_id');
        foreach ($profileIds as $id) {
            self::$memo[$prefix.$id] = $links->get($id, collect())->values();
        }
    }

    /** "تبع سامح" label for staff screens: the first guardian's first name, or null. */
    public static function guardianLabel(?Patient $file): ?string
    {
        if (! $file || ! $file->global_profile_id) {
            return null;
        }
        $link = self::guardianLinksOf((int) $file->global_profile_id)->first(fn ($l) => ! $l->isIndependent());
        $name = trim((string) $link?->guardian?->name);

        return $name !== '' ? __('تبع :name', ['name' => \Illuminate\Support\Str::before($name.' ', ' ')]) : null;
    }

    /**
     * Number the clinic should call: the patient's own, else the guardian's (a child without a phone).
     */
    public static function contactPhone(?Patient $file): ?string
    {
        if (! $file) {
            return null;
        }
        $own = trim((string) $file->phone);
        if ($own !== '') {
            return $own;
        }
        if (! $file->global_profile_id) {
            return null;
        }
        $link = self::guardianLinksOf((int) $file->global_profile_id)->first(fn ($l) => ! $l->isIndependent());
        $guardianPhone = trim((string) $link?->guardian?->phone);

        return $guardianPhone !== '' ? $guardianPhone : null;
    }

    /** @return array<int, int> */
    public static function memberProfileIds(int $guardianProfileId, bool $dependentOnly): array
    {
        return PatientFamilyLink::active()
            ->where('guardian_profile_id', $guardianProfileId)
            ->when($dependentOnly, fn ($q) => $q->whereNull('member_independent_at'))
            ->pluck('member_profile_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private static function profileId(Patient|PatientGlobalProfile $actor): ?int
    {
        return $actor instanceof PatientGlobalProfile ? (int) $actor->id : ($actor->global_profile_id ? (int) $actor->global_profile_id : null);
    }

    /** @param array<int, int> $profileIds @return array<int, int> */
    private static function filesOfProfiles(array $profileIds): array
    {
        if (! $profileIds) {
            return [];
        }

        return Patient::withoutGlobalScopes()
            ->whereIn('global_profile_id', $profileIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
