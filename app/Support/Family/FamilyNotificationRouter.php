<?php

namespace App\Support\Family;

use App\Models\Family\PatientFamilyLink;
use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\Patient;

/**
 * Who else gets a patient's notification, by kind:
 *
 * | member              | booking news               | payment                 | medical / chat          |
 * |---------------------|----------------------------|-------------------------|-------------------------|
 * | managed by family   | guardian                   | guardian                | guardian                |
 * | independent         | both, if guardian booked it| the guardian who booked | guardian only if allowed|
 *
 * The guardian's copy names the member ("لـ أحمد: ...").
 */
class FamilyNotificationRouter
{
    public const BOOKING = 'booking';
    public const PAYMENT = 'payment';
    public const MEDICAL = 'medical';
    public const OTHER = 'other';

    public static function category(?string $type): string
    {
        $type = strtolower((string) $type);
        if ($type === '' || str_starts_with($type, 'family_') || str_contains($type, 'store') || str_contains($type, 'clinic_content')) {
            return self::OTHER;
        }
        if (str_contains($type, 'pay') || str_contains($type, 'refund') || str_contains($type, 'deposit')) {
            return self::PAYMENT;
        }
        if (str_contains($type, 'appointment') || str_contains($type, 'queue') || str_contains($type, 'day_cancel') || str_contains($type, 'reminder') || str_contains($type, 'booking')) {
            return self::BOOKING;
        }
        if (str_contains($type, 'prescription') || str_contains($type, 'lab') || str_contains($type, 'message') || str_contains($type, 'chat') || str_contains($type, 'record') || str_contains($type, 'qa')) {
            return self::MEDICAL;
        }

        return self::OTHER;
    }

    /**
     * Guardians who also get this notification about $file.
     *
     * @return array<int, array{link: PatientFamilyLink, files: array<int, int>, member_first_name: string}>
     */
    public static function guardiansFor(Patient $file, string $category, ?Appointment $appointment = null): array
    {
        if (! $file->global_profile_id || $category === self::OTHER) {
            return [];
        }

        $out = [];
        foreach (FamilyAccess::guardianLinksOf((int) $file->global_profile_id) as $link) {
            if (! self::guardianGets($link, $category, $appointment)) {
                continue;
            }
            $files = Patient::withoutGlobalScopes()->where('global_profile_id', $link->guardian_profile_id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($files) {
                $out[] = ['link' => $link, 'files' => $files, 'member_first_name' => \Illuminate\Support\Str::before(trim((string) $file->name).' ', ' ')];
            }
        }

        return $out;
    }

    /** Does the member themself get it? (Not the payment of a booking someone in the family made and pays.) */
    public static function memberGets(Patient $file, string $category, ?Appointment $appointment = null): bool
    {
        if ($category !== self::PAYMENT || ! $appointment || ! $appointment->booked_by_patient_id) {
            return true;
        }

        return (int) $appointment->booked_by_patient_id === (int) $file->id;
    }

    private static function guardianGets(PatientFamilyLink $link, string $category, ?Appointment $appointment): bool
    {
        if (! $link->isIndependent()) {
            return true;
        }

        $guardianBookedIt = $appointment && $appointment->booked_by_patient_id
            && (int) Patient::withoutGlobalScopes()->whereKey($appointment->booked_by_patient_id)->value('global_profile_id') === (int) $link->guardian_profile_id;

        return match ($category) {
            self::BOOKING, self::PAYMENT => $guardianBookedIt,
            self::MEDICAL => $link->guardian_sees_medical,
            default => false,
        };
    }

    private static bool $copying = false;

    /**
     * A notification saved in a member's in-app list also lands in their guardians' list
     * (in the same clinic), naming the member, by the same rules as push.
     */
    public static function copyInAppToGuardians(\Modules\Notification\Models\MobilePatientNotification $note): void
    {
        if (self::$copying || ! $note->patient_id) {
            return;
        }
        $category = self::category($note->type);
        if ($category === self::OTHER) {
            return;
        }
        $file = Patient::withoutGlobalScopes()->find($note->patient_id);
        if (! $file || ! $file->global_profile_id) {
            return;
        }
        $appointment = null;
        if (preg_match('/appointment_id=(\d+)/', (string) $note->action_url, $m)) {
            $appointment = Appointment::withoutGlobalScopes()->find((int) $m[1]);
        } elseif ($note->reference_type === 'appointment' && $note->reference_id) {
            $appointment = Appointment::withoutGlobalScopes()->find((int) $note->reference_id);
        }

        self::$copying = true;
        try {
            foreach (self::guardiansFor($file, $category, $appointment) as $guardian) {
                $target = Patient::withoutGlobalScopes()->whereIn('id', $guardian['files'])->where('clinic_id', $file->clinic_id)->first();
                if (! $target) {
                    continue;
                }
                $copy = $note->replicate(['read_at']);
                $copy->patient_id = $target->id;
                $copy->title = self::prefixed((string) $note->title, $guardian['member_first_name']);
                if ($note->title_en) {
                    $copy->title_en = 'For '.$guardian['member_first_name'].' — '.$note->title_en;
                }
                if ($category === self::MEDICAL) {
                    $copy->action_url = '/mobile/profile/family-members';
                }
                $copy->save();
            }
        } catch (\Throwable $e) {
            report($e);
        } finally {
            self::$copying = false;
        }
    }

    public static function prefixed(string $title, string $memberFirstName): string
    {
        return __('لـ :name', ['name' => $memberFirstName]).' — '.$title;
    }
}
