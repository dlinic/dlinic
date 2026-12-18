<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\Clinic;
use App\Models\TrialPhoneBlock;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use App\Services\Tenancy\TenantManager;
use App\Support\SchemaSnapshot;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicService;
use Modules\Payment\Models\ClinicBilling;

/**
 * An ended free trial that never subscribes: a warning a week before 90 days, archived at 90
 * (the doctor can still subscribe and get everything back), a warning a week before 180 days,
 * and deleted for good at 180. Days count from the day the trial ended. A clinic that ever paid
 * is never touched. A deleted trial leaves only a hash of the doctor's phone (TrialPhoneBlock),
 * so the same number cannot start a second free trial.
 */
class TrialCleanupService
{
    public const ARCHIVE_AFTER_DAYS = 90;

    public const PURGE_AFTER_DAYS = 180;

    public const WARN_DAYS_BEFORE = 7;

    /** Tables the regular clinic deletion removes, or keeps on purpose (the platform's audit trail). */
    private const LEFT_TO_CLINIC_DELETION = [
        'roles', 'clinic_staff', 'clinic_features', 'clinic_apps',
        'activity_logs', 'media_storage_entries',
        'role_permission', 'personal_access_tokens', 'device_tokens',
    ];

    /** Real work with patients or money: a trial holding any of it is left for an admin to look at. */
    private const KEPT_IF_PRESENT = [
        'appointments', 'patients', 'payments', 'prescriptions', 'lab_reports',
        'reviews', 'patient_disputes', 'support_tickets',
    ];

    public function __construct(
        private TenantManager $tenantManager,
        private ActivityLogService $activityLogService,
        private DoctorSubscriptionNotificationService $notificationService,
        private ClinicService $clinicService,
        private FileUploadService $fileUploadService,
    ) {}

    public function run(): array
    {
        return [
            'archive_warned' => $this->warnBeforeArchive(),
            'archived' => $this->archiveEndedTrials(),
            'purge_warned' => $this->warnBeforePurge(),
            'purged' => $this->purgeArchivedTrials(),
        ];
    }

    public function warnBeforeArchive(): int
    {
        $sent = 0;
        $this->endedTrials(self::ARCHIVE_AFTER_DAYS - self::WARN_DAYS_BEFORE)
            ->whereNull('archived_at')
            ->whereNull('trial_archive_warned_at')
            ->chunkById(100, function ($clinics) use (&$sent): void {
                foreach ($clinics as $clinic) {
                    if ($this->hasPaid($clinic)) {
                        continue;
                    }
                    $this->notifyDoctor(
                        $clinic,
                        'trial_archive_warning',
                        __('عيادتك التجريبية هتتأرشف بعد أسبوع'),
                        __('انتهت التجربة المجانية لعيادة :clinic من 3 شهور تقريباً. بعد أسبوع هتتأرشف العيادة، وتقدر ترجّعها بكل بياناتها لو اشتركت. اضغط هنا لاختيار باقتك.', ['clinic' => $clinic->name]),
                    );
                    $clinic->forceFill(['trial_archive_warned_at' => now()])->saveQuietly();
                    $sent++;
                }
            });

        return $sent;
    }

    public function archiveEndedTrials(): int
    {
        $archived = 0;
        $this->endedTrials(self::ARCHIVE_AFTER_DAYS)
            ->whereNull('archived_at')
            ->chunkById(100, function ($clinics) use (&$archived): void {
                foreach ($clinics as $clinic) {
                    if ($this->hasPaid($clinic)) {
                        continue;
                    }
                    try {
                        $clinic->update([
                            'status' => 'suspended',
                            'archived_at' => now(),
                            'archive_reason' => 'trial_expired',
                            // Still the system's stop, so a payment brings the clinic back.
                            'subscription_suspended_at' => $clinic->subscription_suspended_at ?? now(),
                        ]);
                        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                        ClinicService::forgetDropdownCaches();
                        $this->log($clinic, 'trial_archived', "تمت أرشفة العيادة التجريبية '{$clinic->name}' تلقائياً بعد ".self::ARCHIVE_AFTER_DAYS.' يوماً من انتهاء التجربة دون اشتراك.');
                        $archived++;
                    } catch (\Throwable $e) {
                        Log::warning('[TrialCleanup] Failed archiving ended trial clinic #'.$clinic->id.': '.$e->getMessage());
                    }
                }
            });

        return $archived;
    }

    public function warnBeforePurge(): int
    {
        $sent = 0;
        $this->endedTrials(self::PURGE_AFTER_DAYS - self::WARN_DAYS_BEFORE)
            ->where('archive_reason', 'trial_expired')
            ->whereNull('trial_purge_warned_at')
            ->chunkById(100, function ($clinics) use (&$sent): void {
                foreach ($clinics as $clinic) {
                    if ($this->hasPaid($clinic)) {
                        continue;
                    }
                    $this->notifyDoctor(
                        $clinic,
                        'trial_purge_warning',
                        __('بيانات عيادتك التجريبية هتتمسح نهائياً بعد أسبوع'),
                        __('بعد أسبوع هتتمسح بيانات عيادة :clinic نهائياً ومش هينفع ترجع. لو عايز تحتفظ بيها اشترك دلوقتي. اضغط هنا لاختيار باقتك.', ['clinic' => $clinic->name]),
                    );
                    $clinic->forceFill(['trial_purge_warned_at' => now()])->saveQuietly();
                    $sent++;
                }
            });

        return $sent;
    }

    public function purgeArchivedTrials(): int
    {
        $purged = 0;
        $this->endedTrials(self::PURGE_AFTER_DAYS)
            ->where('archive_reason', 'trial_expired')
            ->chunkById(50, function ($clinics) use (&$purged): void {
                foreach ($clinics as $clinic) {
                    try {
                        if ($this->purge($clinic)) {
                            $purged++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('[TrialCleanup] Failed deleting ended trial clinic #'.$clinic->id.': '.$e->getMessage());
                    }
                }
            });

        return $purged;
    }

    /**
     * Deletes one ended, archived, never-paid trial clinic and everything it holds.
     */
    public function purge(Clinic $clinic): bool
    {
        $clinic = $clinic->fresh();
        if (! $clinic || ! $clinic->isTrial() || $clinic->archive_reason !== 'trial_expired' || $this->hasPaid($clinic)) {
            return false;
        }

        $kept = $this->tenantManager->runInDatabase($clinic->getDatabaseName(), fn (): array => $this->keptRows($clinic));
        if ($kept !== []) {
            Log::warning('[TrialCleanup] Ended trial clinic #'.$clinic->id.' holds patient or money records; left for an admin.', $kept);

            return false;
        }

        // The phone is remembered first: even if a step below fails, no second free trial.
        TrialPhoneBlock::remember($clinic->doctor_phone);

        $avatars = $this->tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic): array {
            $db = $this->tenantConnection();
            $avatars = $db->table('clinic_staff')->where('clinic_id', $clinic->id)->whereNotNull('avatar')->pluck('avatar')->all();
            $this->removeClinicRows($db, (int) $clinic->id);

            return $avatars;
        });

        $result = $this->clinicService->deleteWithBlockers($clinic);
        if (! ($result['deleted'] ?? false)) {
            Log::warning('[TrialCleanup] Ended trial clinic #'.$clinic->id.' could not be deleted.', $result['blockers'] ?? []);

            return false;
        }

        foreach ($avatars as $path) {
            if (is_string($path) && $path !== '' && $this->fileUploadService->isSafeRelativePath($path)) {
                $this->fileUploadService->delete($path);
            }
        }

        return true;
    }

    /** Ended, never-converted trials whose trial ended at least $days days ago. */
    private function endedTrials(int $days): Builder
    {
        return Clinic::query()
            ->where('is_trial', true)
            ->whereNull('trial_converted_at')
            ->whereNotNull('trial_expired_at')
            ->where('trial_expired_at', '<=', now()->subDays($days))
            ->orderBy('id');
    }

    private function hasPaid(Clinic $clinic): bool
    {
        return $this->tenantManager->runInDatabase(
            $clinic->getDatabaseName(),
            fn (): bool => ClinicBilling::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('payment_status', 'paid')
                ->exists()
        );
    }

    /** @return array<string, int> */
    private function keptRows(Clinic $clinic): array
    {
        $db = $this->tenantConnection();
        $schema = $db->getSchemaBuilder();
        $kept = [];
        foreach (self::KEPT_IF_PRESENT as $table) {
            if ($schema->hasTable($table) && $schema->hasColumn($table, 'clinic_id')) {
                $count = $db->table($table)->where('clinic_id', $clinic->id)->count();
                if ($count > 0) {
                    $kept[$table] = $count;
                }
            }
        }

        return $kept;
    }

    /**
     * Every row of the clinic in its tenant tables (branches, schedules, services, settings,
     * notifications, unpaid checkout attempts…) and the rows that hang off them. The regular
     * clinic deletion then removes its staff, roles, files and the clinic itself.
     */
    private function removeClinicRows(Connection $db, int $clinicId): void
    {
        $layout = SchemaSnapshot::of($db);
        $tables = array_values(array_filter(
            $db->getSchemaBuilder()->getTableListing(null, false),
            fn (string $table): bool => ! in_array($table, self::LEFT_TO_CLINIC_DELETION, true)
        ));
        $clinicTables = array_values(array_filter($tables, fn (string $table): bool => $layout->hasColumn($table, 'clinic_id')));

        $db->statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $db->transaction(function () use ($db, $layout, $tables, $clinicTables, $clinicId): void {
                // Rows without a clinic_id of their own that point at one of the clinic's rows.
                foreach ($tables as $child) {
                    if ($layout->hasColumn($child, 'clinic_id')) {
                        continue;
                    }
                    foreach ($layout->foreignKeys($child) as $foreignKey) {
                        $parent = $foreignKey['foreign_table'];
                        if (! in_array($parent, $clinicTables, true)
                            || $foreignKey['foreign_columns'] !== ['id'] || count($foreignKey['columns']) !== 1) {
                            continue;
                        }
                        $db->table($child)
                            ->whereIn($foreignKey['columns'][0], $db->table($parent)->select('id')->where('clinic_id', $clinicId))
                            ->delete();
                    }
                }
                foreach ($clinicTables as $table) {
                    $db->table($table)->where('clinic_id', $clinicId)->delete();
                }
            });
        } finally {
            $db->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function notifyDoctor(Clinic $clinic, string $type, string $title, string $message): void
    {
        try {
            $this->tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $type, $title, $message): void {
                $this->notificationService->dispatchDoctorChannels(
                    clinic: $clinic,
                    doctorOwner: $clinic->doctorOwner(),
                    notificationType: $type,
                    title: $title,
                    message: $message,
                    actionUrl: '/mobile/doctor-admin/subscription',
                    actionLabel: __('باقتي والاشتراك بالمنصة'),
                    icon: 'hourglass_disabled',
                    color: 'rose'
                );
            });
        } catch (\Throwable $e) {
            Log::warning('[TrialCleanup] Failed notifying trial clinic #'.$clinic->id.': '.$e->getMessage());
        }
    }

    private function log(Clinic $clinic, string $action, string $description): void
    {
        $this->tenantManager->runInDatabase($clinic->getDatabaseName(), fn () => $this->activityLogService->log(
            $clinic->id, $action, $description, $clinic, 'System', 0
        ));
    }

    private function tenantConnection(): Connection
    {
        return DB::connection((new ClinicStaff())->getConnectionName());
    }
}
