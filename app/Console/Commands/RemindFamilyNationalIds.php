<?php

namespace App\Console\Commands;

use App\Models\Family\PatientFamilyLink;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Notification\Services\PushNotificationService;
use Modules\Patient\Models\Patient;

/**
 * Every 3 days, remind a guardian to add the national ID of children added without one
 * (it is on the computerised birth certificate; it keeps the child's file from being mixed up
 * and lets them take it over when they grow up).
 */
class RemindFamilyNationalIds extends Command
{
    protected $signature = 'family:remind-national-ids';

    protected $description = 'Remind guardians every 3 days to add the national ID of family members who have none';

    public const EVERY_DAYS = 3;

    public function handle(PushNotificationService $push, TenantManager $tenantManager): int
    {
        $due = now()->subDays(self::EVERY_DAYS);
        $dueLinks = fn () => PatientFamilyLink::active()
            ->whereNull('member_independent_at')
            ->where(fn ($q) => $q->where('id_reminder_sent_at', '<=', $due)
                ->orWhere(fn ($q) => $q->whereNull('id_reminder_sent_at')->where('created_at', '<=', $due)));

        $sent = 0;
        $failed = 0;
        // 200 guardians at a time, so the links of every family are never all in memory together.
        $guardianIds = $dueLinks()->distinct()->orderBy('guardian_profile_id')->pluck('guardian_profile_id')->map(fn ($id) => (int) $id);
        foreach ($guardianIds->chunk(200) as $guardianChunk) {
            $groups = $dueLinks()
                ->whereIn('guardian_profile_id', $guardianChunk->all())
                ->with('member')
                ->get()
                ->filter(fn (PatientFamilyLink $l) => $l->member && $l->member->isManagedOnly() && ! $l->member->hasIdentityDocument())
                ->groupBy('guardian_profile_id');
            // Family links are central; the guardian's clinic file can be in any clinic database.
            // One read-only pass over the databases per chunk (not one pass per guardian).
            $databases = $this->latestFileDatabases($tenantManager, $groups->keys()->map(fn ($id) => (int) $id)->all());
            foreach ($groups as $guardianId => $group) {
                $database = $databases[(int) $guardianId] ?? null;
                try {
                    if ($database !== null && $tenantManager->runInDatabase($database, fn () => $this->remindGuardian($push, (int) $guardianId, $group))) {
                        $sent++;
                    }
                } catch (\Throwable $e) {
                    // One guardian's clinic database failing never stops the others; retried next run.
                    $failed++;
                    report($e);

                    continue;
                }
                PatientFamilyLink::whereKey($group->pluck('id'))->update(['id_reminder_sent_at' => now()]);
            }
        }

        $this->info("Reminded {$sent} guardian(s).");
        if ($failed > 0) {
            $this->error("Could not remind {$failed} guardian(s).");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * For each guardian, the clinic database holding their most recently updated file.
     *
     * @param  list<int>  $guardianIds
     * @return array<int, string>
     */
    private function latestFileDatabases(TenantManager $tenantManager, array $guardianIds): array
    {
        if ($guardianIds === []) {
            return [];
        }
        $latest = [];
        $best = [];
        $perDatabase = $tenantManager->forEachDatabaseReadOnly(function () use ($guardianIds): array {
            $rows = [];
            foreach (array_chunk($guardianIds, 500) as $chunk) {
                // `+` keeps the guardian ids as keys (array_merge would renumber them).
                $rows += Patient::withoutGlobalScopes()->whereIn('global_profile_id', $chunk)
                    ->groupBy('global_profile_id')->selectRaw('global_profile_id, MAX(updated_at) AS latest')
                    ->pluck('latest', 'global_profile_id')->all();
            }

            return $rows;
        });
        foreach ($perDatabase as $database => $rows) {
            foreach ((array) $rows as $guardianId => $updatedAt) {
                if ($updatedAt !== null && (! isset($latest[$guardianId]) || (string) $updatedAt > $latest[$guardianId])) {
                    $latest[$guardianId] = (string) $updatedAt;
                    $best[(int) $guardianId] = (string) $database;
                }
            }
        }

        return $best;
    }

    /** Save the in-app card and send the push, inside the clinic database of the guardian's file. */
    private function remindGuardian(PushNotificationService $push, int $guardianId, \Illuminate\Support\Collection $group): bool
    {
        $file = Patient::withoutGlobalScopes()->where('global_profile_id', $guardianId)->latest('updated_at')->first();
        if (! $file) {
            return false;
        }

        $names = $group->map(fn ($l) => \Illuminate\Support\Str::before(trim($l->member->name), ' '))->implode('، ');
        $title = 'أضف الرقم القومي لـ'.$names;
        $message = 'الرقم القومي للطفل مكتوب في شهادة الميلاد المميكنة (14 رقماً). إضافته بتحمي ملفه الطبي من إنه يتلخبط مع حد تاني، وبتخليه يستلم ملفه بنفسه لما يكبر.';
        $titleEn = 'Add the national ID for '.$names;
        $messageEn = "A child's national ID is on the computerised birth certificate (14 digits). It keeps their medical file from being mixed up with someone else's and lets them take it over when they grow up.";

        MobilePatientNotification::create([
            'clinic_id' => $file->clinic_id, 'patient_id' => $file->id, 'type' => 'family_national_id',
            'title' => $title, 'title_en' => $titleEn, 'message' => $message, 'message_en' => $messageEn,
            'action_url' => '/mobile/profile/family-members',
            'action_label' => 'إضافة الرقم القومي', 'action_label_en' => 'Add national ID',
            'icon' => 'badge', 'color' => 'warning',
        ]);
        $isEn = ($file->globalProfile?->locale ?? $file->locale) === 'en';
        try {
            $push->sendToUser($file, $isEn ? $titleEn : $title, $isEn ? $messageEn : $message, ['type' => 'family_national_id', 'url' => '/mobile/profile/family-members']);
        } catch (\Throwable $e) {
            report($e);
        }

        return true;
    }
}
