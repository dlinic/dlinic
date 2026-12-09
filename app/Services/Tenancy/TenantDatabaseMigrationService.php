<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Models\Clinic;
use App\Models\ClinicDatabaseMigration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

/**
 * Handles one-way, resumable, write-frozen promotion of a shared-database workspace clinic
 * into an isolated physical white-label tenant database with verified backups and integrity checks.
 */
class TenantDatabaseMigrationService
{
    private const CHUNK_SIZE = 200;

    /**
     * Tables with a direct `clinic_id` column, ordered parent-to-child for safe FK inserts.
     *
     * @var array<int, string>
     */
    private const DIRECT_CLINIC_TABLES = [
        // Level 1: root clinic-scoped tables
        'roles',
        'branches',
        'clinic_features',
        'clinic_billing',
        'clinic_apps',
        'clinic_policies',
        'clinic_settings',
        'clinic_appointment_settings',
        'clinic_coupons',
        'categories',
        'video_categories',
        'qa_categories',
        'clinic_store_products',
        'clinic_video_settings',
        'patients',

        // Level 2: depend on level 1
        'clinic_staff',
        'services',
        'clinic_videos',
        'stories',
        'qa_questions',
        'clinic_store_orders',
        'clinic_store_favorites',
        'clinic_store_reviews',
        'patient_dependents',
        'mobile_patient_notifications',
        'support_tickets',
        'account_deletion_requests',

        // Level 3: depend on level 2
        'schedules',
        'schedule_exceptions',
        'video_calls_schedules',
        'clinic_payment_gateways',
        'doctor_payout_requests',
        'appointments',
        'slot_reservations',
        'appointment_waitlists',
        'chat_conversations',
        'lab_reports',
        'clinic_video_likes',
        'clinic_video_saves',
        'clinic_video_views',
        'story_likes',
        'story_views',
        'qa_question_likes',
        'patient_otps',

        // Level 4: depend on level 3
        'appointment_histories',
        'video_calls',
        'payments',
        'reviews',
        'patient_disputes',
        'prescriptions',
        'medication_refill_requests',
        'medical_document_audits',
        'activity_logs',

        // Refund ledgers must survive copy, backup, verification and source cleanup.
        'payment_refund_attempts',
        'clinic_billing_refund_attempts',
        'platform_billing_activation_outbox',
    ];

    /**
     * Relational integrity assertions run on the target database before cutover.
     * Each entry: [childTable, foreignKeyColumn, parentTable, parentKeyColumn, nullable]
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string, 4: bool}>
     */
    private const RELATIONAL_INTEGRITY_RULES = [
        ['clinic_staff', 'role_id', 'roles', 'id', true],
        ['appointments', 'patient_id', 'patients', 'id', false],
        ['appointments', 'clinic_staff_id', 'clinic_staff', 'id', true],
        ['appointments', 'branch_id', 'branches', 'id', true],
        ['appointments', 'service_id', 'services', 'id', true],
        ['payments', 'appointment_id', 'appointments', 'id', true],
        ['payments', 'patient_id', 'patients', 'id', true],
        ['payment_refund_attempts', 'payment_id', 'payments', 'id', false],
        ['clinic_billing_refund_attempts', 'clinic_billing_id', 'clinic_billing', 'id', false],
        ['platform_billing_activation_outbox', 'clinic_billing_id', 'clinic_billing', 'id', false],
        ['appointment_histories', 'appointment_id', 'appointments', 'id', false],
        ['prescriptions', 'patient_id', 'patients', 'id', false],
        ['prescriptions', 'appointment_id', 'appointments', 'id', true],
        ['lab_reports', 'patient_id', 'patients', 'id', false],
        ['chat_messages', 'chat_conversation_id', 'chat_conversations', 'id', false],
        ['video_calls', 'appointment_id', 'appointments', 'id', true],
        ['video_call_signals', 'video_call_id', 'video_calls', 'id', false],
        ['clinic_store_order_items', 'order_id', 'clinic_store_orders', 'id', false],
        ['role_permission', 'role_id', 'roles', 'id', false],
        ['role_permission', 'permission_id', 'permissions', 'id', false],
        ['staff_branches', 'clinic_staff_id', 'clinic_staff', 'id', false],
        ['staff_branches', 'branch_id', 'branches', 'id', false],
    ];

    public function __construct(
        protected TenantManager $tenantManager,
    ) {}

    /**
     * Provision a dedicated physical database for a workspace clinic and migrate all its tenant data into it.
     * Supports resuming interrupted migrations and post-cutover source cleanup retries.
     */
    public function promoteClinicToDedicatedDatabase(Clinic $clinic): string
    {
        return app(ClinicOperationLock::class)->runForDatabase(
            $clinic->getDatabaseName(),
            fn () => app(ClinicOperationLock::class)->run((int) $clinic->id, fn () => $this->promoteWithOperationLock($clinic))
        );
    }

    private function promoteWithOperationLock(Clinic $clinic): string
    {
        $defaultDb = $this->tenantManager->getDefaultTenantDatabaseName();
        $sourceDb = $clinic->getDatabaseName();
        $targetDb = $this->tenantManager->generateDatabaseNameForClinic($clinic);

        if (! $this->tenantManager->isMultiDatabaseEnabled()) {
            return $targetDb;
        }

        try {
            $clinic = $clinic->fresh() ?? $clinic;
            $sourceDb = $clinic->getDatabaseName();

            $migration = ClinicDatabaseMigration::query()
                ->where('clinic_id', $clinic->id)
                ->whereNotIn('status', [
                    ClinicDatabaseMigration::STATUS_COMPLETED,
                    ClinicDatabaseMigration::STATUS_ROLLED_BACK,
                ])
                ->latest('id')
                ->first();

            if (! $migration && $sourceDb === $targetDb && ! empty($clinic->database_name) && $clinic->database_name !== $defaultDb) {
                return $targetDb;
            }

            if (! $migration) {
                $migration = ClinicDatabaseMigration::create([
                    'clinic_id' => $clinic->id,
                    'source_database' => $sourceDb,
                    'target_database' => $targetDb,
                    'status' => ClinicDatabaseMigration::STATUS_PENDING,
                    'current_step' => 'initialized',
                    'completed_tables' => [],
                    'started_at' => now(),
                ]);
            }

            if ($migration->isCutoverCompleted()) {
                return $this->resumePostCutoverCleanup($clinic, $migration);
            }

            return $this->executePreCutoverAndCutover($clinic, $migration);
        } finally {
            DB::purge('tenant_migration_source');
            DB::purge('tenant_migration_target');
        }
    }

    /**
     * Roll back an incomplete pre-cutover migration and unfreeze clinic writes.
     */
    public function rollbackPreCutoverMigration(Clinic $clinic): void
    {
        app(ClinicOperationLock::class)->runForDatabase($clinic->getDatabaseName(), function () use ($clinic): void {
            app(ClinicOperationLock::class)->run((int) $clinic->id, fn () => $this->rollbackWithOperationLock($clinic));
        });
    }

    private function rollbackWithOperationLock(Clinic $clinic): void
    {
        $migration = ClinicDatabaseMigration::query()
            ->where('clinic_id', $clinic->id)
            ->whereNotIn('status', [
                ClinicDatabaseMigration::STATUS_COMPLETED,
                ClinicDatabaseMigration::STATUS_ROLLED_BACK,
            ])
            ->latest('id')
            ->first();

        if ($migration && $migration->isCutoverCompleted()) {
            throw new \RuntimeException(__('لا يمكن التراجع بعد تحويل مؤشر العيادة إلى القاعدة المستقلة. يمكن استئناف تنظيف المصدر فقط.'));
        }

        $this->tenantManager->unfreezeClinicWrites($clinic);

        if ($migration) {
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_ROLLED_BACK,
                'current_step' => 'rolled_back',
            ]);
        }
    }

    protected function executePreCutoverAndCutover(Clinic $clinic, ClinicDatabaseMigration $migration): string
    {
        $originalDatabaseName = $clinic->database_name;
        $sourceDb = $migration->source_database;
        $targetDb = $migration->target_database;
        $wasResumedAfterUnfreeze = $migration->status === ClinicDatabaseMigration::STATUS_FAILED && ! $clinic->isWriteFrozen();

        try {
            // 1. Enable write freeze and drain any in-flight HTTP requests before reading source.
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_FREEZING,
                'current_step' => 'freezing_writes',
                'frozen_at' => $migration->frozen_at ?? now(),
                'error_message' => null,
            ]);

            $this->tenantManager->freezeClinicWrites($clinic, 'database_promotion');
            $this->tenantManager->drainInflightRequests(
                (int) $clinic->id,
                (int) config('tenancy.migration_drain_timeout_seconds', 10)
            );

            // 2. Provision target physical database & schema while keeping central clinic pointer intact.
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_PROVISIONING,
                'current_step' => 'provisioning_target',
            ]);

            $this->tenantManager->inMigrationContext(function () use ($clinic, $targetDb, $originalDatabaseName): void {
                $clinic->database_name = $targetDb;
                $this->tenantManager->provisionTenantDatabase($clinic);

                if ($clinic->database_name !== $originalDatabaseName) {
                    $clinic->database_name = $originalDatabaseName;
                    $clinic->saveQuietly();
                }
            });

            $this->configureMigrationConnections($sourceDb, $targetDb);

            // 3. Create clinic-scoped backup and verify its restore before touching target data.
            if ($wasResumedAfterUnfreeze || empty($migration->backup_path) || ! is_file($migration->backup_path) || $migration->backup_verified_at === null) {
                $migration->update([
                    'status' => ClinicDatabaseMigration::STATUS_BACKING_UP,
                    'current_step' => 'creating_and_verifying_backup',
                ]);

                $backupInfo = $this->createAndVerifyClinicBackup(
                    clinicId: (int) $clinic->id,
                    sourceConnection: 'tenant_migration_source',
                    migrationId: (int) $migration->id
                );

                $migration->update([
                    'backup_path' => $backupInfo['path'],
                    'backup_checksum' => $backupInfo['checksum'],
                    'backup_verified_at' => $backupInfo['verified_at'],
                ]);
            }

            // 4. Resumable data copy using upsert + checkpointing.
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_COPYING,
                'current_step' => 'copying_tables',
            ]);

            $completedTables = is_array($migration->completed_tables) ? $migration->completed_tables : [];

            $copiedCounts = $this->migrateClinicData(
                clinicId: (int) $clinic->id,
                sourceConnection: 'tenant_migration_source',
                targetConnection: 'tenant_migration_target',
                deleteFromSource: false,
                completedTables: $completedTables,
                onTableCompleted: function (string $table, array $checkpoint) use ($migration, &$completedTables): void {
                    $completedTables[$table] = $checkpoint;
                    $migration->update([
                        'completed_tables' => $completedTables,
                    ]);
                }
            );

            // 5. Content checksum + relational integrity verification.
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_VERIFYING,
                'current_step' => 'verifying_content_and_relationships',
                'verification_summary' => [
                    'copied_counts' => $copiedCounts,
                    'verified_at' => now()->toIso8601String(),
                ],
            ]);

            // 6. Point-of-no-return cutover: switch pointer & unfreeze writes atomically.
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_CUTTING_OVER,
                'current_step' => 'switching_pointer',
            ]);

            DB::connection($clinic->getConnectionName())->transaction(function () use ($clinic, $migration, $targetDb): void {
                $lockedClinic = Clinic::query()->lockForUpdate()->findOrFail($clinic->id);
                $lockedMigration = ClinicDatabaseMigration::query()->lockForUpdate()->findOrFail($migration->id);
                $lockedClinic->database_name = $targetDb;
                $lockedClinic->write_frozen_at = null;
                $lockedClinic->write_freeze_reason = null;
                $lockedClinic->saveQuietly();

                $lockedMigration->update([
                    'status' => ClinicDatabaseMigration::STATUS_CLEANING_SOURCE,
                    'current_step' => 'cleaning_source',
                    'cutover_at' => now(),
                ]);
            });
            $clinic->refresh();
            $migration->refresh();
        } catch (\Throwable $e) {
            if (! $migration->fresh()?->isCutoverCompleted()) {
                $clinic->database_name = $originalDatabaseName;
                $this->tenantManager->unfreezeClinicWrites($clinic);

                $migration->update([
                    'status' => ClinicDatabaseMigration::STATUS_FAILED,
                    'error_message' => $e->getMessage(),
                ]);
            }

            throw $e;
        }

        // 7. Post-cutover cleanup: if this fails, NEVER revert the pointer!
        $this->executeSourceCleanup($clinic, $migration);

        return $targetDb;
    }

    protected function resumePostCutoverCleanup(Clinic $clinic, ClinicDatabaseMigration $migration): string
    {
        $targetDb = $migration->target_database;

        if ($clinic->database_name !== $targetDb) {
            $clinic->database_name = $targetDb;
            $clinic->saveQuietly();
        }

        if ($clinic->isWriteFrozen()) {
            $this->tenantManager->unfreezeClinicWrites($clinic);
        }

        $this->configureMigrationConnections($migration->source_database, $targetDb);

        $migration->update([
            'status' => ClinicDatabaseMigration::STATUS_CLEANING_SOURCE,
            'current_step' => 'cleaning_source',
            'error_message' => null,
        ]);

        $this->executeSourceCleanup($clinic, $migration);

        return $targetDb;
    }

    protected function executeSourceCleanup(Clinic $clinic, ClinicDatabaseMigration $migration): void
    {
        try {
            $this->deleteClinicDataFromSource((int) $clinic->id, 'tenant_migration_source');

            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_COMPLETED,
                'current_step' => 'completed',
                'completed_at' => now(),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $migration->update([
                'status' => ClinicDatabaseMigration::STATUS_CLEANUP_FAILED,
                'current_step' => 'cleanup_failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::critical('Post-cutover source cleanup failed; clinic pointer kept on dedicated database.', [
                'clinic_id' => $clinic->id,
                'migration_id' => $migration->id,
                'target_database' => $migration->target_database,
                'source_database' => $migration->source_database,
                'exception' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    protected function configureMigrationConnections(string $sourceDb, string $targetDb): void
    {
        $tenantTemplate = config('database.connections.' . $this->tenantManager->getTenantConnectionName());
        $simulating = (bool) config('tenancy.simulate_multi_database_in_tests', false);

        $resolvedSource = $simulating
            ? (config("tenancy.test_database_paths.{$sourceDb}") ?: $sourceDb)
            : $sourceDb;
        $resolvedTarget = $simulating
            ? (config("tenancy.test_database_paths.{$targetDb}") ?: $targetDb)
            : $targetDb;

        config([
            'database.connections.tenant_migration_source' => array_merge($tenantTemplate, ['database' => $resolvedSource]),
            'database.connections.tenant_migration_target' => array_merge($tenantTemplate, ['database' => $resolvedTarget]),
        ]);
        DB::purge('tenant_migration_source');
        DB::purge('tenant_migration_target');
    }

    /**
     * Copy all tenant rows belonging to a clinic from sourceConnection to targetConnection preserving exact IDs.
     * Uses upsert + stale row pruning so retries never leave outdated rows in the target.
     *
     * @param  array<string, array{rows?: int, checksum?: string, completed_at?: string}>  $completedTables
     * @param  callable(string, array{rows: int, checksum: string, completed_at: string}): void|null  $onTableCompleted
     * @return array<string, int> Copied row counts per table
     */
    public function migrateClinicData(
        int $clinicId,
        string $sourceConnection,
        string $targetConnection,
        bool $deleteFromSource = true,
        array $completedTables = [],
        ?callable $onTableCompleted = null
    ): array {
        $copiedCounts = [];
        $targetDb = DB::connection($targetConnection);

        $this->syncPermissionsBetweenConnections($sourceConnection, $targetConnection);

        $parentSets = $this->collectParentIdSets($clinicId, $sourceConnection);

        $targetDb->transaction(function () use (
            $clinicId,
            $sourceConnection,
            $targetConnection,
            $parentSets,
            $completedTables,
            $onTableCompleted,
            &$copiedCounts
        ): void {
            foreach (self::DIRECT_CLINIC_TABLES as $table) {
                if (! $this->tablesExist($sourceConnection, $targetConnection, $table)) {
                    continue;
                }

                $filter = fn ($query) => $query->where('clinic_id', $clinicId);
                $count = $this->copyOrVerifyCheckpointTable(
                    sourceConnection: $sourceConnection,
                    targetConnection: $targetConnection,
                    table: $table,
                    applyFilter: $filter,
                    idColumn: 'id',
                    completedTables: $completedTables,
                    onTableCompleted: $onTableCompleted
                );
                $copiedCounts[$table] = $count;
            }

            foreach ($this->childTableFilterSpecs($parentSets) as $table => $filterClosure) {
                if (! $this->tablesExist($sourceConnection, $targetConnection, $table)) {
                    continue;
                }

                $count = $this->copyOrVerifyCheckpointTable(
                    sourceConnection: $sourceConnection,
                    targetConnection: $targetConnection,
                    table: $table,
                    applyFilter: $filterClosure,
                    idColumn: $this->primaryKeyColumn($table),
                    completedTables: $completedTables,
                    onTableCompleted: $onTableCompleted
                );
                $copiedCounts[$table] = $count;
            }
        });

        $this->verifyMigratedData($clinicId, $sourceConnection, $targetConnection, $parentSets, $copiedCounts);

        if ($deleteFromSource) {
            $this->deleteClinicDataFromSource($clinicId, $sourceConnection, $parentSets);
        }

        return $copiedCounts;
    }

    /**
     * @param  array<string, array{rows?: int, checksum?: string, completed_at?: string}>  $completedTables
     */
    protected function copyOrVerifyCheckpointTable(
        string $sourceConnection,
        string $targetConnection,
        string $table,
        \Closure $applyFilter,
        ?string $idColumn,
        array $completedTables,
        ?callable $onTableCompleted
    ): int {
        $sourceDigest = $this->computeTableChecksum($sourceConnection, $table, $applyFilter, $idColumn);

        if (isset($completedTables[$table]['checksum']) && $completedTables[$table]['checksum'] === $sourceDigest['checksum']) {
            $targetDigest = $this->computeTableChecksum($targetConnection, $table, $applyFilter, $idColumn);
            if ($targetDigest['checksum'] === $sourceDigest['checksum'] && $targetDigest['count'] === $sourceDigest['count']) {
                return $targetDigest['count'];
            }
        }

        $count = $this->copyTableRows(
            sourceConnection: $sourceConnection,
            targetConnection: $targetConnection,
            table: $table,
            applyFilter: $applyFilter,
            idColumn: $idColumn
        );

        if ($onTableCompleted !== null) {
            $onTableCompleted($table, [
                'rows' => $count,
                'checksum' => $sourceDigest['checksum'],
                'completed_at' => now()->toIso8601String(),
            ]);
        }

        return $count;
    }

    /**
     * Create a clinic-scoped compressed backup and verify it by restoring into an isolated database
     * and comparing row counts and content checksums.
     *
     * @return array{path: string, checksum: string, verified_at: \Illuminate\Support\Carbon}
     */
    public function createAndVerifyClinicBackup(int $clinicId, string $sourceConnection, int $migrationId): array
    {
        $backupDir = storage_path("app/private/tenant-backups/clinic_{$clinicId}");
        if (! is_dir($backupDir)) {
            mkdir($backupDir, 0750, true);
        }

        $timestamp = now()->format('Ymd_His').'_'.bin2hex(random_bytes(4));
        $backupPath = $backupDir . DIRECTORY_SEPARATOR . "migration_{$migrationId}_{$timestamp}.json.gz";

        $sourceDb = DB::connection($sourceConnection);
        $parentSets = $this->collectParentIdSets($clinicId, $sourceConnection);

        $filters = ['permissions' => static fn ($query) => $query];
        foreach (self::DIRECT_CLINIC_TABLES as $table) {
            $filters[$table] = static fn ($query) => $query->where('clinic_id', $clinicId);
        }
        $filters += $this->childTableFilterSpecs($parentSets);

        $stream = gzopen($backupPath.'.part', 'wb6');
        if ($stream === false) {
            throw new \RuntimeException('Unable to create streaming tenant backup.');
        }
        $writeRecord = static function (array $record) use ($stream): void {
            $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)."\n";
            if (gzwrite($stream, $line) !== strlen($line)) {
                throw new \RuntimeException('Unable to write complete tenant backup record.');
            }
        };
        try {
            $writeRecord(['version' => 2, 'clinic_id' => $clinicId, 'migration_id' => $migrationId, 'created_at' => now()->toIso8601String()]);
            foreach ($filters as $table => $filter) {
                if (! Schema::connection($sourceConnection)->hasTable($table)) {
                    continue;
                }
                $query = $sourceDb->table($table);
                $filter($query);
                $writeRecord(['table' => $table, 'rows' => []]);
                $writeChunk = static fn ($rows) => $writeRecord(['table' => $table, 'rows' => $rows->map(static fn ($row) => (array) $row)->all()]);
                $idColumn = $this->primaryKeyColumn($table);
                if ($idColumn !== null && Schema::connection($sourceConnection)->hasColumn($table, $idColumn)) {
                    $query->chunkById(self::CHUNK_SIZE, $writeChunk, $idColumn);
                } else {
                    foreach (Schema::connection($sourceConnection)->getColumnListing($table) as $column) {
                        $query->orderBy($column);
                    }
                    $query->chunk(self::CHUNK_SIZE, $writeChunk);
                }
            }
            $writeRecord(['complete' => true]);
        } catch (\Throwable $exception) {
            gzclose($stream);
            @unlink($backupPath.'.part');
            throw $exception;
        }
        if (! gzclose($stream) || ! rename($backupPath.'.part', $backupPath)) {
            throw new \RuntimeException('Unable to finalize tenant backup.');
        }
        $fileChecksum = hash_file('sha256', $backupPath) ?: '';
        file_put_contents($backupPath . '.sha256', $fileChecksum);

        $this->verifyBackupRestore($backupPath, $clinicId, $sourceConnection);

        return [
            'path' => $backupPath,
            'checksum' => $fileChecksum,
            'verified_at' => now(),
        ];
    }

    /**
     * Restore a clinic backup file into the given target connection.
     *
     * @return array<string, int> Restored row counts per table
     */
    public function restoreClinicBackup(string $backupPath, string $targetConnection, ?int $expectedClinicId = null): array
    {
        if (! is_file($backupPath)) {
            throw new \RuntimeException("Backup file not found: {$backupPath}");
        }

        $checksumFile = $backupPath . '.sha256';
        if (is_file($checksumFile)) {
            $expectedSha = trim((string) file_get_contents($checksumFile));
            $actualSha = hash_file('sha256', $backupPath) ?: '';
            if ($expectedSha !== '' && ! hash_equals($expectedSha, $actualSha)) {
                throw new \RuntimeException("Backup integrity checksum mismatch for {$backupPath}.");
            }
        }

        $stream = gzopen($backupPath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Unable to open tenant backup.');
        }
        $firstLine = gzgets($stream, 65536);
        $header = is_string($firstLine) ? json_decode($firstLine, true) : null;
        if (is_array($header) && ($header['version'] ?? null) === 2) {
            try {
                return $this->restoreStreamingBackup($stream, $header, $targetConnection, $expectedClinicId);
            } finally {
                gzclose($stream);
            }
        }
        gzrewind($stream);
        // Preserve legacy small backups without allowing a compressed file to exhaust memory.
        $decodedJson = stream_get_contents($stream, 8 * 1024 * 1024 + 1);
        gzclose($stream);
        if ($decodedJson === false || strlen($decodedJson) > 8 * 1024 * 1024) {
            throw new \RuntimeException('Legacy backup exceeds the safe restore limit; create a version 2 streaming backup.');
        }


        $envelope = json_decode($decodedJson, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($envelope) || ! isset($envelope['tables']) || ! is_array($envelope['tables'])) {
            throw new \RuntimeException("Invalid backup envelope structure in {$backupPath}.");
        }

        if ($expectedClinicId !== null && (int) ($envelope['clinic_id'] ?? 0) !== $expectedClinicId) {
            throw new \RuntimeException("Backup clinic_id mismatch: expected #{$expectedClinicId}.");
        }

        $targetDb = DB::connection($targetConnection);
        $restoredCounts = [];

        $targetDb->transaction(function () use ($targetConnection, $targetDb, $envelope, &$restoredCounts): void {
            foreach ($envelope['tables'] as $table => $rows) {
                if (! is_array($rows) || ! Schema::connection($targetConnection)->hasTable($table)) {
                    continue;
                }

                if ($rows === []) {
                    $restoredCounts[$table] = 0;
                    continue;
                }

                $idCol = $table === 'permissions' ? 'id' : $this->primaryKeyColumn($table);
                $hasId = $idCol !== null && Schema::connection($targetConnection)->hasColumn($table, $idCol);

                foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                    if ($hasId) {
                        $columns = array_keys($chunk[0]);
                        $updateCols = array_values(array_diff($columns, [$idCol]));
                        if ($updateCols === []) {
                            $targetDb->table($table)->insertOrIgnore($chunk);
                        } else {
                            $targetDb->table($table)->upsert($chunk, [$idCol], $updateCols);
                        }
                    } else {
                        $targetDb->table($table)->insertOrIgnore($chunk);
                    }
                }

                $restoredCounts[$table] = count($rows);
            }
        });

        return $restoredCounts;
    }

    /** @param resource $stream */
    private function restoreStreamingBackup($stream, array $header, string $targetConnection, ?int $expectedClinicId): array
    {
        if ($expectedClinicId !== null && (int) ($header['clinic_id'] ?? 0) !== $expectedClinicId) {
            throw new \RuntimeException("Backup clinic_id mismatch: expected #{$expectedClinicId}.");
        }
        $targetDb = DB::connection($targetConnection);

        return $targetDb->transaction(function () use ($stream, $targetDb, $targetConnection): array {
            $counts = [];
            $allowedTables = array_fill_keys(array_merge(['permissions'], self::DIRECT_CLINIC_TABLES, array_keys($this->childTableFilterSpecs([]))), true);
            while (($line = gzgets($stream)) !== false) {
                $record = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (($record['complete'] ?? false) === true) {
                    if (gzgets($stream) !== false) {
                        throw new \RuntimeException('Unexpected data after backup completion marker.');
                    }

                    return $counts;
                }
                $table = $record['table'] ?? '';
                $rows = $record['rows'] ?? null;
                if (! isset($allowedTables[$table]) || ! is_array($rows)
                    || ! Schema::connection($targetConnection)->hasTable($table)) {
                    throw new \RuntimeException('Invalid or missing table in streaming tenant backup.');
                }
                $counts[$table] = ($counts[$table] ?? 0) + count($rows);
                if ($rows === []) {
                    continue;
                }
                $idColumn = $this->primaryKeyColumn($table);
                if ($idColumn !== null && Schema::connection($targetConnection)->hasColumn($table, $idColumn)) {
                    $updateColumns = array_values(array_diff(array_keys($rows[0]), [$idColumn]));
                    if ($updateColumns !== []) {
                        $targetDb->table($table)->upsert($rows, [$idColumn], $updateColumns);
                    } else {
                        $targetDb->table($table)->insertOrIgnore($rows);
                    }
                } else {
                    $targetDb->table($table)->insertOrIgnore($rows);
                }
            }
            throw new \RuntimeException('Incomplete streaming tenant backup.');
        });
    }

    /**
     * Test-restore the backup into an isolated SQLite verification database and compare
     * every table's row count and content checksum against the source connection.
     */
    public function verifyBackupRestore(string $backupPath, int $clinicId, string $sourceConnection): void
    {
        $verifyDbPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "myclinic_backup_verify_{$clinicId}_" . uniqid('', true) . '.sqlite';
        touch($verifyDbPath);

        $previousDefault = DB::getDefaultConnection();
        $tenantConn = $this->tenantManager->getTenantConnectionName();
        $previousTenantConfig = config("database.connections.{$tenantConn}");

        try {
            $verifyConfig = [
                'driver' => 'sqlite',
                'database' => $verifyDbPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];

            config([
                'database.connections.tenant_backup_verify' => $verifyConfig,
                "database.connections.{$tenantConn}" => $verifyConfig,
            ]);
            DB::purge('tenant_backup_verify');
            DB::purge($tenantConn);

            Artisan::call('migrate', [
                '--database' => 'tenant_backup_verify',
                '--path' => $this->tenantManager->getTenantMigrationPaths(),
                '--force' => true,
            ]);

            $this->restoreClinicBackup($backupPath, 'tenant_backup_verify', $clinicId);

            $parentSets = $this->collectParentIdSets($clinicId, $sourceConnection);

            foreach (self::DIRECT_CLINIC_TABLES as $table) {
                if (! $this->tablesExist($sourceConnection, 'tenant_backup_verify', $table)) {
                    continue;
                }
                $filter = fn ($q) => $q->where('clinic_id', $clinicId);
                $srcDigest = $this->computeTableChecksum($sourceConnection, $table, $filter, 'id');
                $bakDigest = $this->computeTableChecksum('tenant_backup_verify', $table, $filter, 'id');

                if ($srcDigest['count'] !== $bakDigest['count'] || $srcDigest['checksum'] !== $bakDigest['checksum']) {
                    throw new \RuntimeException(
                        "Backup restore verification failed on table '{$table}' for clinic #{$clinicId}."
                    );
                }
            }

            foreach ($this->childTableFilterSpecs($parentSets) as $table => $filterClosure) {
                if (! $this->tablesExist($sourceConnection, 'tenant_backup_verify', $table)) {
                    continue;
                }
                $idCol = $this->primaryKeyColumn($table);
                $srcDigest = $this->computeTableChecksum($sourceConnection, $table, $filterClosure, $idCol);
                $bakDigest = $this->computeTableChecksum('tenant_backup_verify', $table, $filterClosure, $idCol);

                if ($srcDigest['count'] !== $bakDigest['count'] || $srcDigest['checksum'] !== $bakDigest['checksum']) {
                    throw new \RuntimeException(
                        "Backup restore verification failed on child table '{$table}' for clinic #{$clinicId}."
                    );
                }
            }
        } finally {
            config(["database.connections.{$tenantConn}" => $previousTenantConfig]);
            DB::purge($tenantConn);
            DB::setDefaultConnection($previousDefault);
            DB::disconnect('tenant_backup_verify');
            DB::purge('tenant_backup_verify');

            if (is_file($verifyDbPath)) {
                @unlink($verifyDbPath);
            }
        }
    }

    /**
     * Remove migrated clinic data from the shared source database in reverse FK dependency order.
     *
     * @param  array<string, array<int, int>>|null  $parentSets
     */
    public function deleteClinicDataFromSource(
        int $clinicId,
        string $sourceConnection,
        ?array $parentSets = null
    ): void {
        $parentSets ??= $this->collectParentIdSets($clinicId, $sourceConnection);
        $sourceDb = DB::connection($sourceConnection);

        $sourceDb->transaction(function () use ($clinicId, $sourceConnection, $sourceDb, $parentSets): void {
            foreach (array_reverse($this->childTableFilterSpecs($parentSets), true) as $table => $filterClosure) {
                if (! Schema::connection($sourceConnection)->hasTable($table)) {
                    continue;
                }

                $query = $sourceDb->table($table);
                $filterClosure($query);
                $query->delete();
            }

            foreach (array_reverse(self::DIRECT_CLINIC_TABLES) as $table) {
                if (! Schema::connection($sourceConnection)->hasTable($table)) {
                    continue;
                }

                $sourceDb->table($table)->where('clinic_id', $clinicId)->delete();
            }
        });
    }

    /**
     * @return array{
     *     roles: array<int, int>,
     *     branches: array<int, int>,
     *     staff: array<int, int>,
     *     patients: array<int, int>,
     *     conversations: array<int, int>,
     *     video_calls: array<int, int>,
     *     store_orders: array<int, int>
     * }
     */
    protected function collectParentIdSets(int $clinicId, string $sourceConnection): array
    {
        // Parent membership is resolved by scoped SQL subqueries on each connection.
        // Never materialize every patient/staff/parent ID into PHP memory.
        return ['clinic_id' => $clinicId];
    }

    /**
     * Child/pivot/polymorphic tables that do not carry `clinic_id` directly.
     *
     * @param  array<string, array<int, int>>  $parentSets
     * @return array<string, \Closure(\Illuminate\Database\Query\Builder): void>
     */
    protected function childTableFilterSpecs(array $parentSets): array
    {
        if (isset($parentSets['clinic_id'])) {
            return $this->scopedChildTableFilters((int) $parentSets['clinic_id']);
        }
        $patientTypes = array_values(array_unique([Patient::class, \App\Models\Patient::class]));
        $staffTypes = array_values(array_unique([ClinicStaff::class, \App\Models\ClinicStaff::class]));

        return [
            'role_permission' => function ($query) use ($parentSets): void {
                if ($parentSets['roles'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereIn('role_id', $parentSets['roles']);
            },
            'doctor_certificates' => function ($query) use ($parentSets): void {
                if ($parentSets['staff'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereIn('clinic_staff_id', $parentSets['staff']);
            },
            'doctor_awards' => function ($query) use ($parentSets): void {
                if ($parentSets['staff'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereIn('clinic_staff_id', $parentSets['staff']);
            },
            'staff_branches' => function ($query) use ($parentSets): void {
                if ($parentSets['staff'] === [] && $parentSets['branches'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->where(function ($sub) use ($parentSets): void {
                    if ($parentSets['staff'] !== []) {
                        $sub->whereIn('clinic_staff_id', $parentSets['staff']);
                    }
                    if ($parentSets['branches'] !== []) {
                        $sub->orWhereIn('branch_id', $parentSets['branches']);
                    }
                });
            },
            'chat_messages' => function ($query) use ($parentSets): void {
                if ($parentSets['conversations'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereIn('chat_conversation_id', $parentSets['conversations']);
            },
            'video_call_signals' => function ($query) use ($parentSets): void {
                if ($parentSets['video_calls'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereIn('video_call_id', $parentSets['video_calls']);
            },
            'clinic_store_order_items' => function ($query) use ($parentSets): void {
                if ($parentSets['store_orders'] === []) {
                    $query->whereRaw('1 = 0');
                    return;
                }
                $query->whereIn('order_id', $parentSets['store_orders']);
            },
            'personal_access_tokens' => function ($query) use ($parentSets, $patientTypes, $staffTypes): void {
                $this->applyPolymorphicOwnerFilter($query, $parentSets, $patientTypes, $staffTypes);
            },
            'device_tokens' => function ($query) use ($parentSets, $patientTypes, $staffTypes): void {
                $this->applyPolymorphicOwnerFilter($query, $parentSets, $patientTypes, $staffTypes);
            },
        ];
    }

    private function scopedChildTableFilters(int $clinicId): array
    {
        $parentIds = static function ($query, string $parent) use ($clinicId) {
            return $query->getConnection()->table($parent)->select('id')->where('clinic_id', $clinicId);
        };
        $filters = [];
        foreach ([
            'role_permission' => ['role_id', 'roles'],
            'doctor_certificates' => ['clinic_staff_id', 'clinic_staff'],
            'doctor_awards' => ['clinic_staff_id', 'clinic_staff'],
            'chat_messages' => ['chat_conversation_id', 'chat_conversations'],
            'video_call_signals' => ['video_call_id', 'video_calls'],
            'clinic_store_order_items' => ['order_id', 'clinic_store_orders'],
        ] as $table => [$foreignKey, $parent]) {
            $filters[$table] = static fn ($query) => $query->whereIn($foreignKey, $parentIds($query, $parent));
        }
        $filters['staff_branches'] = static fn ($query) => $query->where(function ($sub) use ($parentIds): void {
            $sub->whereIn('clinic_staff_id', $parentIds($sub, 'clinic_staff'))
                ->orWhereIn('branch_id', $parentIds($sub, 'branches'));
        });
        $ownerFilter = static function ($query) use ($parentIds): void {
            $query->where(function ($sub) use ($parentIds): void {
                $sub->where(function ($patients) use ($parentIds): void {
                    $patients->whereIn('tokenable_type', [Patient::class, \App\Models\Patient::class])
                        ->whereIn('tokenable_id', $parentIds($patients, 'patients'));
                })->orWhere(function ($staff) use ($parentIds): void {
                    $staff->whereIn('tokenable_type', [ClinicStaff::class, \App\Models\ClinicStaff::class])
                        ->whereIn('tokenable_id', $parentIds($staff, 'clinic_staff'));
                });
            });
        };
        $filters['personal_access_tokens'] = $ownerFilter;
        $filters['device_tokens'] = $ownerFilter;

        return $filters;
    }

    /**
     * @param  array<string, array<int, int>>  $parentSets
     * @param  array<int, string>  $patientTypes
     * @param  array<int, string>  $staffTypes
     */
    protected function applyPolymorphicOwnerFilter(
        $query,
        array $parentSets,
        array $patientTypes,
        array $staffTypes
    ): void {
        if ($parentSets['patients'] === [] && $parentSets['staff'] === []) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->where(function ($sub) use ($parentSets, $patientTypes, $staffTypes): void {
            if ($parentSets['patients'] !== []) {
                $sub->orWhere(fn ($p) => $p->whereIn('tokenable_type', $patientTypes)->whereIn('tokenable_id', $parentSets['patients']));
            }
            if ($parentSets['staff'] !== []) {
                $sub->orWhere(fn ($s) => $s->whereIn('tokenable_type', $staffTypes)->whereIn('tokenable_id', $parentSets['staff']));
            }
        });
    }

    protected function copyTableRows(
        string $sourceConnection,
        string $targetConnection,
        string $table,
        \Closure $applyFilter,
        ?string $idColumn = 'id'
    ): int {
        $sourceDb = DB::connection($sourceConnection);
        $targetDb = DB::connection($targetConnection);

        $copied = 0;
        $hasIdColumn = $idColumn !== null && Schema::connection($sourceConnection)->hasColumn($table, $idColumn);

        if ($hasIdColumn) {
            // Prune any stale rows in target that no longer exist in source for this clinic scope.
            $targetCleanupQuery = $targetDb->table($table);
            $applyFilter($targetCleanupQuery);
            $targetCleanupQuery->select($idColumn)->chunkById(self::CHUNK_SIZE, function ($rows) use ($sourceDb, $targetDb, $table, $idColumn, $applyFilter): void {
                $targetIds = $rows->pluck($idColumn)->all();
                $sourceQuery = $sourceDb->table($table)->whereIn($idColumn, $targetIds);
                $applyFilter($sourceQuery);
                $missingIds = array_values(array_diff($targetIds, $sourceQuery->pluck($idColumn)->all()));
                if ($missingIds !== []) {
                    $targetDb->table($table)->whereIn($idColumn, $missingIds)->delete();
                }
            }, $idColumn);

            $query = $sourceDb->table($table)->orderBy($idColumn);
            $applyFilter($query);

            $query->chunkById(self::CHUNK_SIZE, function ($rows) use ($targetDb, $table, $idColumn, &$copied): void {
                $payload = $rows->map(fn ($row) => (array) $row)->all();
                if ($payload !== []) {
                    $columns = array_keys($payload[0]);
                    $updateColumns = array_values(array_diff($columns, [$idColumn]));

                    if ($updateColumns === []) {
                        $targetDb->table($table)->insertOrIgnore($payload);
                    } else {
                        $targetDb->table($table)->upsert($payload, [$idColumn], $updateColumns);
                    }
                    $copied += count($payload);
                }
            }, $idColumn);

            return $copied;
        }

        // Pivot tables without surrogate ID: clear clinic-scoped rows in target and re-insert fresh.
        $targetDeleteQuery = $targetDb->table($table);
        $applyFilter($targetDeleteQuery);
        $targetDeleteQuery->delete();

        $query = $sourceDb->table($table);
        $applyFilter($query);
        foreach (Schema::connection($sourceConnection)->getColumnListing($table) as $column) {
            $query->orderBy($column);
        }
        $query->chunk(self::CHUNK_SIZE, function ($chunk) use ($targetDb, $table, &$copied): void {
            $payload = $chunk->map(fn ($row) => (array) $row)->all();
            if ($payload !== []) {
                $targetDb->table($table)->insert($payload);
                $copied += count($payload);
            }
        });

        return $copied;
    }

    protected function primaryKeyColumn(string $table): ?string
    {
        return match ($table) {
            'role_permission', 'staff_branches' => null,
            default => 'id',
        };
    }

    protected function tablesExist(string $sourceConnection, string $targetConnection, string $table): bool
    {
        return Schema::connection($sourceConnection)->hasTable($table)
            && Schema::connection($targetConnection)->hasTable($table);
    }

    protected function syncPermissionsBetweenConnections(string $sourceConnection, string $targetConnection): void
    {
        if (! $this->tablesExist($sourceConnection, $targetConnection, 'permissions')) {
            return;
        }

        $sourcePermissions = DB::connection($sourceConnection)->table('permissions')->get();
        if ($sourcePermissions->isEmpty()) {
            return;
        }

        $rows = $sourcePermissions->map(fn ($row) => (array) $row)->all();
        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            DB::connection($targetConnection)->table('permissions')->upsert(
                $chunk,
                ['id'],
                ['key', 'name', 'description', 'is_active', 'feature_id']
            );
        }
    }

    /**
     * Compute deterministic row count and SHA-256 content checksum for a scoped table query.
     *
     * @return array{count: int, checksum: string}
     */
    protected function computeTableChecksum(
        string $connection,
        string $table,
        \Closure $applyFilter,
        ?string $idColumn = 'id'
    ): array {
        $db = DB::connection($connection);
        $ctx = hash_init('sha256');
        $count = 0;
        $numericColumns = [];
        foreach (Schema::connection($connection)->getColumns($table) as $column) {
            if (preg_match('/^(?:tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double|real|boolean|bool)$/i', $column['type_name'])) {
                $numericColumns[$column['name']] = true;
            }
        }
        $normalize = static function ($row) use ($numericColumns): string {
            $values = (array) $row;
            ksort($values);
            foreach ($values as $column => $value) {
                if ($value !== null && isset($numericColumns[$column])) {
                    $values[$column] = (string) \Brick\Math\BigDecimal::of(is_bool($value) ? (int) $value : (string) $value)->stripTrailingZeros();
                }
            }

            return json_encode($values, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        };

        $hasIdColumn = $idColumn !== null && Schema::connection($connection)->hasColumn($table, $idColumn);

        if ($hasIdColumn) {
            $query = $db->table($table)->orderBy($idColumn);
            $applyFilter($query);

            $query->chunkById(self::CHUNK_SIZE, function ($rows) use ($ctx, &$count, $normalize): void {
                foreach ($rows as $row) {
                    hash_update($ctx, $normalize($row)."\n");
                    $count++;
                }
            }, $idColumn);
        } else {
            $query = $db->table($table);
            $applyFilter($query);
            foreach (Schema::connection($connection)->getColumnListing($table) as $column) {
                $query->orderBy($column);
            }
            $query->chunk(self::CHUNK_SIZE, function ($rows) use ($ctx, &$count, $normalize): void {
                foreach ($rows as $row) {
                    hash_update($ctx, $normalize($row)."\n");
                    $count++;
                }
            });
        }

        return [
            'count' => $count,
            'checksum' => hash_final($ctx),
        ];
    }

    /**
     * Verify exact row counts, content checksums, cross-tenant isolation, and relational integrity.
     *
     * @param  array<string, array<int, int>>  $parentSets
     * @param  array<string, int>  $copiedCounts
     */
    protected function verifyMigratedData(
        int $clinicId,
        string $sourceConnection,
        string $targetConnection,
        array $parentSets,
        array $copiedCounts
    ): void {
        $targetDb = DB::connection($targetConnection);

        foreach (self::DIRECT_CLINIC_TABLES as $table) {
            if (! array_key_exists($table, $copiedCounts)) {
                continue;
            }

            $filter = fn ($q) => $q->where('clinic_id', $clinicId);
            $srcDigest = $this->computeTableChecksum($sourceConnection, $table, $filter, 'id');
            $dstDigest = $this->computeTableChecksum($targetConnection, $table, $filter, 'id');

            if ($dstDigest['count'] !== $srcDigest['count']) {
                throw new \RuntimeException(
                    "Tenant migration count verification failed on table '{$table}' for clinic #{$clinicId}: expected {$srcDigest['count']} rows, got {$dstDigest['count']}."
                );
            }

            if ($dstDigest['checksum'] !== $srcDigest['checksum']) {
                throw new \RuntimeException(
                    "Tenant migration content checksum mismatch on table '{$table}' for clinic #{$clinicId}."
                );
            }

            $foreignRows = $targetDb->table($table)->where('clinic_id', '!=', $clinicId)->count();
            if ($foreignRows > 0) {
                throw new \RuntimeException(
                    "Tenant isolation verification failed on table '{$table}': found {$foreignRows} rows belonging to other clinics."
                );
            }
        }

        foreach ($this->childTableFilterSpecs($parentSets) as $table => $filterClosure) {
            if (! array_key_exists($table, $copiedCounts)) {
                continue;
            }

            $idCol = $this->primaryKeyColumn($table);
            $srcDigest = $this->computeTableChecksum($sourceConnection, $table, $filterClosure, $idCol);
            $dstDigest = $this->computeTableChecksum($targetConnection, $table, $filterClosure, $idCol);

            if ($dstDigest['count'] !== $srcDigest['count']) {
                throw new \RuntimeException(
                    "Tenant migration count verification failed on child table '{$table}' for clinic #{$clinicId}: expected {$srcDigest['count']} rows, got {$dstDigest['count']}."
                );
            }

            if ($dstDigest['checksum'] !== $srcDigest['checksum']) {
                throw new \RuntimeException(
                    "Tenant migration content checksum mismatch on child table '{$table}' for clinic #{$clinicId}."
                );
            }
        }

        $this->verifyRelationalIntegrity($clinicId, $targetConnection);
    }

    /**
     * Ensure zero orphaned foreign-key references exist in the target database.
     */
    protected function verifyRelationalIntegrity(int $clinicId, string $targetConnection): void
    {
        $targetDb = DB::connection($targetConnection);

        foreach (self::RELATIONAL_INTEGRITY_RULES as [$childTable, $fkCol, $parentTable, $parentCol, $nullable]) {
            if (! Schema::connection($targetConnection)->hasTable($childTable)
                || ! Schema::connection($targetConnection)->hasTable($parentTable)
                || ! Schema::connection($targetConnection)->hasColumn($childTable, $fkCol)
                || ! Schema::connection($targetConnection)->hasColumn($parentTable, $parentCol)) {
                continue;
            }

            $query = $targetDb->table("{$childTable} as child")
                ->leftJoin("{$parentTable} as parent", "child.{$fkCol}", '=', "parent.{$parentCol}")
                ->whereNull("parent.{$parentCol}");

            if ($nullable) {
                $query->whereNotNull("child.{$fkCol}");
            }

            $orphanCount = $query->count();
            if ($orphanCount > 0) {
                throw new \RuntimeException(
                    "Relational integrity check failed for clinic #{$clinicId}: {$orphanCount} orphaned row(s) in '{$childTable}.{$fkCol}' referencing '{$parentTable}.{$parentCol}'."
                );
            }
        }
    }
}
