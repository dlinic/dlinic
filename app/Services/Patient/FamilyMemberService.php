<?php

namespace App\Services\Patient;

use App\Models\Family\PatientFamilyLink;
use App\Support\NationalId;
use App\Support\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Patient\Models\Patient;

/**
 * Family members of an app account.
 *
 * A member is a real patient profile (its own clinic files, bookings, prescriptions). The
 * family adds it without a password; the member can later sign up with the same national ID
 * and take it over. Adults need a national ID; children under 16 may be added without one
 * (the guardian is reminded to add it from the birth certificate).
 */
class FamilyMemberService
{
    public const CHILD_AGE = 16;

    public const MAX_MEMBERS = 15;

    /** @return array<int, array<string, mixed>> */
    public function members(PatientGlobalProfile $guardian): array
    {
        return PatientFamilyLink::active()
            ->where('guardian_profile_id', $guardian->id)
            ->with('member')
            ->orderBy('id')
            ->get()
            ->filter(fn (PatientFamilyLink $link) => $link->member !== null)
            ->map(fn (PatientFamilyLink $link) => $this->present($link))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    public function present(PatientFamilyLink $link): array
    {
        $member = $link->member;
        $age = $this->ageOf($member);

        return [
            'link_id' => $link->id,
            'profile_id' => $member->id,
            'name' => $member->name,
            'relationship' => $link->relationship,
            'relationship_label' => PatientFamilyLink::relationshipLabel($link->relationship),
            'age' => $age,
            'gender' => $member->gender,
            'phone' => $member->phone,
            'has_national_id' => $member->hasIdentityDocument(),
            'national_id_masked' => $member->maskedIdentityDocument(),
            'needs_national_id' => ! $member->hasIdentityDocument(),
            'independent' => $link->isIndependent(),
            'sees_medical' => $link->guardianSeesMedical(),
        ];
    }

    /**
     * @param  array<string, mixed>  $input  name, relationship, national_id, birth_date, gender, phone
     * @return array{ok: bool, errors?: array<string, string>, member?: array<string, mixed>}
     */
    public function add(PatientGlobalProfile $guardian, array $input): array
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) ($input['name'] ?? '')));
        $relationship = (string) ($input['relationship'] ?? '');
        $idNumber = NationalId::normalize($input['national_id'] ?? null);
        $phone = PhoneNormalizer::normalize($input['phone'] ?? null);
        $errors = [];

        if (NationalId::nameWordCount($name) < 4) {
            $errors['name'] = __('اكتب الاسم رباعياً كما في البطاقة أو شهادة الميلاد.');
        }
        if (! in_array($relationship, PatientFamilyLink::RELATIONSHIPS, true)) {
            $errors['relationship'] = __('اختر صلة القرابة.');
        }

        $birthDate = null;
        $gender = null;
        $hash = null;
        if ($idNumber !== '') {
            $parsed = NationalId::parse($idNumber);
            if (! $parsed) {
                $errors['national_id'] = __('الرقم القومي غير صحيح (14 رقماً).');
            } else {
                $birthDate = $parsed['birth_date'];
                $gender = $parsed['gender'];
                $hash = NationalId::hash(NationalId::TYPE_NATIONAL_ID, $idNumber);
            }
        } else {
            try {
                $birthDate = ! empty($input['birth_date']) ? Carbon::parse((string) $input['birth_date'])->startOfDay() : null;
            } catch (\Throwable) {
                $birthDate = null;
            }
            if (! $birthDate || $birthDate->isFuture()) {
                $errors['birth_date'] = __('اكتب تاريخ الميلاد.');
            } elseif ($birthDate->age >= self::CHILD_AGE) {
                $errors['national_id'] = __('الرقم القومي مطلوب لمن عمره 16 سنة أو أكثر.');
            }
            $gender = in_array($input['gender'] ?? null, ['male', 'female'], true) ? $input['gender'] : null;
            if (! $gender) {
                $errors['gender'] = __('اختر النوع.');
            }
        }

        if ($phone !== '') {
            if (! PhoneNormalizer::isValid($phone)) {
                $errors['phone'] = __('رقم الهاتف غير صالح.');
            } elseif ($phone === PhoneNormalizer::normalize($guardian->phone)) {
                $errors['phone'] = __('ده رقمك إنت. سيب الخانة فاضية لو الفرد ملوش رقم، والعيادة هتكلمك إنت.');
            } elseif (PatientGlobalProfile::where('phone', $phone)->exists()) {
                $errors['phone'] = __('الرقم ده مسجل لشخص تاني في التطبيق.');
            }
        }

        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $activeCount = PatientFamilyLink::active()->where('guardian_profile_id', $guardian->id)->count();
        if ($activeCount >= self::MAX_MEMBERS) {
            return ['ok' => false, 'errors' => ['name' => __('وصلت للحد الأقصى لأفراد العائلة.')]];
        }

        $existing = null;
        if ($hash) {
            if ($guardian->national_id_hash && hash_equals((string) $guardian->national_id_hash, $hash)) {
                return ['ok' => false, 'errors' => ['national_id' => __('ده رقمك القومي إنت.')]];
            }
            $existing = PatientGlobalProfile::where('national_id_hash', $hash)->first();
            if ($existing) {
                $error = $this->existingProfileError($guardian, $existing);
                if ($error) {
                    return ['ok' => false, 'errors' => ['national_id' => $error]];
                }
            }
        }

        $link = DB::connection((new PatientFamilyLink)->getConnectionName())->transaction(function () use ($guardian, $existing, $name, $relationship, $idNumber, $birthDate, $gender, $phone) {
            $member = $existing ?? PatientGlobalProfile::create([
                'name' => $name,
                'phone' => $phone !== '' ? $phone : null,
                'password' => null,
                'birth_date' => $birthDate?->toDateString(),
                'age' => $birthDate?->age,
                'gender' => $gender,
                'locale' => $guardian->locale ?: 'ar',
                'theme_mode' => $guardian->theme_mode ?: 'light',
            ] + PatientGlobalProfile::identityAttributes(NationalId::TYPE_NATIONAL_ID, $idNumber));

            return PatientFamilyLink::updateOrCreate(
                ['guardian_profile_id' => $guardian->id, 'member_profile_id' => $member->id],
                ['relationship' => $relationship, 'status' => PatientFamilyLink::STATUS_ACTIVE]
            );
        });

        return ['ok' => true, 'member' => $this->present($link->fresh('member'))];
    }

    /**
     * Add the missing national ID (a child's, from the birth certificate) or change phone/relationship.
     *
     * @return array{ok: bool, errors?: array<string, string>, member?: array<string, mixed>}
     */
    public function update(PatientGlobalProfile $guardian, int $linkId, array $input): array
    {
        $link = $this->ownedLink($guardian, $linkId);
        if (! $link) {
            return ['ok' => false, 'errors' => ['name' => __('الفرد غير موجود.')]];
        }
        $member = $link->member;
        if (! $member->isManagedOnly()) {
            // An independent member manages their own data.
            if (isset($input['relationship']) && in_array($input['relationship'], PatientFamilyLink::RELATIONSHIPS, true)) {
                $link->update(['relationship' => $input['relationship']]);
            }

            return ['ok' => true, 'member' => $this->present($link->fresh('member'))];
        }

        $errors = [];
        $updates = [];
        $identity = [];

        $idNumber = NationalId::normalize($input['national_id'] ?? null);
        if ($idNumber !== '' && ! $member->hasIdentityDocument()) {
            $parsed = NationalId::parse($idNumber);
            if (! $parsed) {
                $errors['national_id'] = __('الرقم القومي غير صحيح (14 رقماً).');
            } else {
                $hash = NationalId::hash(NationalId::TYPE_NATIONAL_ID, $idNumber);
                if ($member->birth_date && ! $member->birth_date->isSameDay($parsed['birth_date'])) {
                    $errors['national_id'] = __('تاريخ الميلاد في الرقم القومي مختلف عن المسجل لهذا الفرد.');
                } elseif (PatientGlobalProfile::where('national_id_hash', $hash)->whereKeyNot($member->id)->exists()) {
                    $errors['national_id'] = __('الرقم القومي ده مسجل لشخص تاني.');
                } else {
                    $identity = PatientGlobalProfile::identityAttributes(NationalId::TYPE_NATIONAL_ID, $idNumber);
                    $updates['birth_date'] = $parsed['birth_date']->toDateString();
                    $updates['gender'] = $parsed['gender'];
                }
            }
        }

        if (array_key_exists('phone', $input)) {
            $phone = PhoneNormalizer::normalize($input['phone']);
            if ($phone === '') {
                $updates['phone'] = null;
            } elseif (! PhoneNormalizer::isValid($phone)) {
                $errors['phone'] = __('رقم الهاتف غير صالح.');
            } elseif ($phone === PhoneNormalizer::normalize($guardian->phone)) {
                $errors['phone'] = __('ده رقمك إنت. سيب الخانة فاضية لو الفرد ملوش رقم، والعيادة هتكلمك إنت.');
            } elseif (PatientGlobalProfile::where('phone', $phone)->whereKeyNot($member->id)->exists()) {
                $errors['phone'] = __('الرقم ده مسجل لشخص تاني في التطبيق.');
            } else {
                $updates['phone'] = $phone;
            }
        }

        if (isset($input['relationship'])) {
            if (! in_array($input['relationship'], PatientFamilyLink::RELATIONSHIPS, true)) {
                $errors['relationship'] = __('اختر صلة القرابة.');
            }
        }

        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $member->forceFill($updates + $identity)->save();
        if ($identity) {
            // The clinic files of this member get the ID too, so reception finds them by it.
            Patient::withoutGlobalScopes()->where('global_profile_id', $member->id)->whereNull('national_id_hash')
                ->get()->each(fn (Patient $file) => $file->forceFill($identity)->save());
        }
        if (isset($input['relationship'])) {
            $link->update(['relationship' => $input['relationship']]);
        }

        return ['ok' => true, 'member' => $this->present($link->fresh('member'))];
    }

    /** Remove a member from the family list. Their profile and clinic files stay (medical records are theirs). */
    public function remove(PatientGlobalProfile $guardian, int $linkId): bool
    {
        $link = $this->ownedLink($guardian, $linkId);
        if (! $link) {
            return false;
        }
        $link->update(['status' => PatientFamilyLink::STATUS_REMOVED]);

        $member = $link->member;
        $stillUsed = PatientFamilyLink::active()->where('member_profile_id', $member->id)->exists()
            || Patient::withoutGlobalScopes()->where('global_profile_id', $member->id)->exists();
        if ($member->isManagedOnly() && ! $stillUsed) {
            $link->delete();
            $member->delete(); // added by mistake: nothing was ever booked for them
        }

        return true;
    }

    /**
     * The member's clinic file in this clinic, made on their first booking there.
     *
     * A file the clinic already has with the member's national ID (made at reception before the
     * family added them) is linked, but marked for reception to confirm it is the same person:
     * until then the family does not see the history that was there before.
     */
    public function clinicFileFor(PatientGlobalProfile $member, int $clinicId): Patient
    {
        $file = Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('global_profile_id', $member->id)->first();
        if ($file) {
            return $file;
        }

        if ($member->national_id_hash) {
            $known = Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)
                ->where('national_id_hash', $member->national_id_hash)->whereNull('global_profile_id')
                ->orderBy('id')->first();
            if ($known) {
                $notes = is_array($known->notes) ? $known->notes : (json_decode((string) $known->notes, true) ?: []);
                $notes['family_confirm_pending'] = true;
                $known->forceFill(['global_profile_id' => $member->id, 'notes' => $notes])->save();

                return $known;
            }
        }

        return Patient::create([
            'clinic_id' => $clinicId,
            'name' => $member->name,
            'phone' => $member->phone ?: null,
            'birth_date' => $member->birth_date?->toDateString(),
            'age' => $this->ageOf($member),
            'gender' => $member->gender,
            'global_profile_id' => $member->id,
            'locale' => $member->locale ?: 'ar',
            'theme_mode' => $member->theme_mode ?: 'light',
        ] + ($member->national_id_hash ? [
            'id_document_type' => $member->id_document_type,
            'national_id' => $member->national_id,
            'national_id_hash' => $member->national_id_hash,
        ] : []));
    }

    /**
     * The member signed up and took over their profile: from now on their medical file is
     * theirs (the guardian can still book for them), and each guardian is told.
     */
    public function markIndependent(PatientGlobalProfile $member, string $verifiedPhone): void
    {
        Patient::withoutGlobalScopes()->where('global_profile_id', $member->id)->get()
            ->each(fn (Patient $file) => $file->forceFill(['phone' => $verifiedPhone, 'phone_verified_at' => now()])->save());

        $links = PatientFamilyLink::active()->where('member_profile_id', $member->id)->whereNull('member_independent_at')->with('guardian')->get();
        foreach ($links as $link) {
            $link->update(['member_independent_at' => now(), 'guardian_sees_medical' => false]);
            $this->tellGuardian($link, $member);
        }
    }

    /** People managing this account (seen by the member after they become independent). */
    public function guardiansOf(PatientGlobalProfile $member): array
    {
        return PatientFamilyLink::active()->where('member_profile_id', $member->id)->with('guardian')->get()
            ->filter(fn (PatientFamilyLink $l) => $l->guardian !== null)
            ->map(fn (PatientFamilyLink $l) => [
                'link_id' => $l->id,
                'name' => $l->guardian->name,
                'relationship_label' => PatientFamilyLink::relationshipLabel($l->relationship),
                'sees_medical' => (bool) $l->guardian_sees_medical,
            ])->values()->all();
    }

    /** The member decides whether a guardian may see their medical file, or removes them. */
    public function setGuardianAccess(PatientGlobalProfile $member, int $linkId, ?bool $seesMedical, bool $remove = false): bool
    {
        $link = PatientFamilyLink::active()->whereKey($linkId)->where('member_profile_id', $member->id)->first();
        if (! $link || $member->isManagedOnly()) {
            return false;
        }
        if ($remove) {
            $link->update(['status' => PatientFamilyLink::STATUS_REMOVED]);
        } elseif ($seesMedical !== null) {
            $link->update(['guardian_sees_medical' => $seesMedical]);
        }

        return true;
    }

    private function tellGuardian(PatientFamilyLink $link, PatientGlobalProfile $member): void
    {
        $file = Patient::withoutGlobalScopes()->where('global_profile_id', $link->guardian_profile_id)->latest('updated_at')->first();
        if (! $file) {
            return;
        }
        $first = \Illuminate\Support\Str::before(trim((string) $member->name).' ', ' ');
        $title = $first.' عمل حساب لنفسه على التطبيق';
        $message = 'ملفه الطبي وروشتاته بقت خاصة بيه، ومش هتوصلك إلا لو هو سمحلك. تقدر تفضل تحجزله، والحجوزات اللي بتعملها هتوصل بياناتها ليكم إنتو الاتنين.';
        $titleEn = $first.' now has their own account';
        $messageEn = 'Their medical file and prescriptions are now private unless they allow you. You can still book for them, and both of you get the details of bookings you make.';

        try {
            \Modules\Notification\Models\MobilePatientNotification::create([
                'clinic_id' => $file->clinic_id, 'patient_id' => $file->id, 'type' => 'family_member_independent',
                'title' => $title, 'title_en' => $titleEn, 'message' => $message, 'message_en' => $messageEn,
                'action_url' => '/mobile/profile/family-members', 'action_label' => 'أفراد العائلة', 'action_label_en' => 'Family members',
                'icon' => 'family_restroom', 'color' => 'primary',
            ]);
            $isEn = ($file->globalProfile?->locale ?? $file->locale) === 'en';
            app(\Modules\Notification\Services\PushNotificationService::class)
                ->sendToUser($file, $isEn ? $titleEn : $title, $isEn ? $messageEn : $message, ['type' => 'family_member_independent', 'url' => '/mobile/profile/family-members']);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** The active link of this guardian, or null (another family's member is never returned). */
    public function ownedLink(PatientGlobalProfile $guardian, int $linkId): ?PatientFamilyLink
    {
        $link = PatientFamilyLink::active()->whereKey($linkId)->where('guardian_profile_id', $guardian->id)->with('member')->first();

        return $link && $link->member ? $link : null;
    }

    public function ageOf(PatientGlobalProfile $profile): ?int
    {
        if ($profile->birth_date) {
            return $profile->birth_date->age;
        }

        return $profile->age !== null ? (int) $profile->age : null;
    }

    /** Why a profile found by national ID cannot be added (null = it can: re-adding your own former member). */
    private function existingProfileError(PatientGlobalProfile $guardian, PatientGlobalProfile $existing): ?string
    {
        $mine = PatientFamilyLink::where('guardian_profile_id', $guardian->id)->where('member_profile_id', $existing->id)->first();
        if ($mine && $mine->status === PatientFamilyLink::STATUS_ACTIVE) {
            return __('الفرد ده مضاف بالفعل في عائلتك.');
        }
        if (! $existing->isManagedOnly()) {
            return __('صاحب الرقم القومي ده عنده حساب في التطبيق. مينفعش تضيفه بنفسك.');
        }
        if ($mine) {
            return null; // you removed them earlier: add them back
        }

        // Added by another family, or known to a clinic: their medical file must not reach a new account.
        return __('الرقم القومي ده مسجل بالفعل في حساب عائلة تانية.');
    }
}
