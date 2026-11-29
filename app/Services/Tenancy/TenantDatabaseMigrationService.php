<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Models\Clinic;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

/**
 * Handles one-way promotion of a shared-database workspace clinic
 * into an isolated physical white-label tenant database.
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
    ];

    public function __construct(
        protected TenantManager $tenantManager,
    ) {}

    /**
     * Provision a dedicated physical database for a workspace clinic and migrate all its tenant data into it.
     */
    public function promoteClinicToDedicatedDatabase(Clinic $clinic): string
    {
        $defaultDb = $this->tenantManager->getDefaultTenantDatabaseName();
        $sourceDb = $clinic->getDatabaseName();
        $targetDb = $this->tenantManager->generateDatabaseNameForClinic($clinic);

        if ($sourceDb === $targetDb && ! empty($clinic->database_name) && $clinic->database_name !== $defaultDb) {
            return $targetDb;
        }

        if (! $this->tenantManager->isMultiDatabaseEnabled()) {
            return $targetDb;
        }

        $lock = Cache::lock("tenant_db_promotion_clinic_{$clinic->id}", 120);
        if (! $lock->get()) {
            throw new \RuntimeException('عملية ترحيل قاعدة بيانات العيادة قيد التنفيذ بالفعل، يرجى المحاولة بعد قليل.');
        }

        $originalDatabaseName = $clinic->database_name;

        try {
            // Provision target physical database & schema while keeping central clinic pointer intact until copy succeeds.
            $clinic->database_name = $targetDb;
            $this->tenantManager->provisionTenantDatabase($clinic);

            // Restore original database_name in memory/DB until data copy completes cleanly.
            if ($clinic->database_name !== $originalDatabaseName) {
                $clinic->database_name = $originalDatabaseName;
                $clinic->saveQuietly();
            }

            $tenantTemplate = config('database.connections.' . $this->tenantManager->getTenantConnectionName());
            config([
                'database.connections.tenant_migration_source' => array_merge($tenantTemplate, ['database' => $sourceDb]),
                'database.connections.tenant_migration_target' => array_merge($tenantTemplate, ['database' => $targetDb]),
            ]);
            DB::purge('tenant_migration_source');
            DB::purge('tenant_migration_target');

            $this->migrateClinicData(
                clinicId: (int) $clinic->id,
                sourceConnection: 'tenant_migration_source',
                targetConnection: 'tenant_migration_target',
                deleteFromSource: false
            );

            // Switch central clinic pointer to the dedicated database atomically before cleaning up shared source rows.
            $clinic->database_name = $targetDb;
            $clinic->saveQuietly();

            $this->deleteClinicDataFromSource((int) $clinic->id, 'tenant_migration_source');

            return $targetDb;
        } catch (\Throwable $e) {
            $clinic->database_name = $originalDatabaseName;
            $clinic->saveQuietly();
            throw $e;
        } finally {
            DB::purge('tenant_migration_source');
            DB::purge('tenant_migration_target');
            $lock->release();
        }
    }

    /**
     * Copy all tenant rows belonging to a clinic from sourceConnection to targetConnection preserving exact IDs.
     *
     * @return array<string, int> Copied row counts per table
     */
    public function migrateClinicData(
        int $clinicId,
        string $sourceConnection,
        string $targetConnection,
        bool $deleteFromSource = true
    ): array {
        $copiedCounts = [];
        $sourceDb = DB::connection($sourceConnection);
        $targetDb = DB::connection($targetConnection);

        $this->syncPermissionsBetweenConnections($sourceConnection, $targetConnection);

        $parentSets = $this->collectParentIdSets($clinicId, $sourceConnection);

        $targetDb->transaction(function () use (
            $clinicId,
            $sourceConnection,
            $targetConnection,
            $sourceDb,
            $targetDb,
            $parentSets,
            &$copiedCounts
        ): void {
            foreach (self::DIRECT_CLINIC_TABLES as $table) {
                if (! $this->tablesExist($sourceConnection, $targetConnection, $table)) {
                    continue;
                }

                $count = $this->copyTableRows(
                    sourceConnection: $sourceConnection,
                    targetConnection: $targetConnection,
                    table: $table,
                    applyFilter: fn ($query) => $query->where('clinic_id', $clinicId)
                );
                $copiedCounts[$table] = $count;
            }

            foreach ($this->childTableFilterSpecs($parentSets) as $table => $filterClosure) {
                if (! $this->tablesExist($sourceConnection, $targetConnection, $table)) {
                    continue;
                }

                $count = $this->copyTableRows(
                    sourceConnection: $sourceConnection,
                    targetConnection: $targetConnection,
                    table: $table,
                    applyFilter: $filterClosure,
                    idColumn: $this->primaryKeyColumn($table)
                );
                $copiedCounts[$table] = $count;
            }
        });

        $this->verifyCopiedCounts($clinicId, $sourceConnection, $targetConnection, $parentSets, $copiedCounts);

        if ($deleteFromSource) {
            $this->deleteClinicDataFromSource($clinicId, $sourceConnection, $parentSets);
        }

        return $copiedCounts;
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
        $sourceDb = DB::connection($sourceConnection);
        $pluckIds = function (string $table) use ($sourceConnection, $sourceDb, $clinicId): array {
            if (! Schema::connection($sourceConnection)->hasTable($table)) {
                return [];
            }

            return $sourceDb->table($table)->where('clinic_id', $clinicId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        };

        return [
            'roles'         => $pluckIds('roles'),
            'branches'      => $pluckIds('branches'),
            'staff'         => $pluckIds('clinic_staff'),
            'patients'      => $pluckIds('patients'),
            'conversations' => $pluckIds('chat_conversations'),
            'video_calls'   => $pluckIds('video_calls'),
            'store_orders'  => $pluckIds('clinic_store_orders'),
        ];
    }

    /**
     * Child/pivot/polymorphic tables that do not carry `clinic_id` directly.
     *
     * @param  array<string, array<int, int>>  $parentSets
     * @return array<string, \Closure(\Illuminate\Database\Query\Builder): void>
     */
    protected function childTableFilterSpecs(array $parentSets): array
    {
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
            $query = $sourceDb->table($table)->orderBy($idColumn);
            $applyFilter($query);

            $query->chunkById(self::CHUNK_SIZE, function ($rows) use ($targetDb, $table, &$copied): void {
                $payload = $rows->map(fn ($row) => (array) $row)->all();
                if ($payload !== []) {
                    $targetDb->table($table)->insertOrIgnore($payload);
                    $copied += count($payload);
                }
            }, $idColumn);

            return $copied;
        }

        $query = $sourceDb->table($table);
        $applyFilter($query);
        $rows = $query->get();

        foreach ($rows->chunk(self::CHUNK_SIZE) as $chunk) {
            $payload = $chunk->map(fn ($row) => (array) $row)->all();
            if ($payload !== []) {
                $targetDb->table($table)->insertOrIgnore($payload);
                $copied += count($payload);
            }
        }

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
     * @param  array<string, array<int, int>>  $parentSets
     * @param  array<string, int>  $copiedCounts
     */
    protected function verifyCopiedCounts(
        int $clinicId,
        string $sourceConnection,
        string $targetConnection,
        array $parentSets,
        array $copiedCounts
    ): void {
        $sourceDb = DB::connection($sourceConnection);
        $targetDb = DB::connection($targetConnection);

        foreach (self::DIRECT_CLINIC_TABLES as $table) {
            if (! array_key_exists($table, $copiedCounts)) {
                continue;
            }

            $sourceCount = $sourceDb->table($table)->where('clinic_id', $clinicId)->count();
            $targetCount = $targetDb->table($table)->where('clinic_id', $clinicId)->count();

            if ($targetCount < $sourceCount) {
                throw new \RuntimeException(
                    "Tenant migration verification failed on table '{$table}' for clinic #{$clinicId}: expected {$sourceCount} rows, copied {$targetCount}."
                );
            }
        }

        foreach ($this->childTableFilterSpecs($parentSets) as $table => $filterClosure) {
            if (! array_key_exists($table, $copiedCounts)) {
                continue;
            }

            $sq = $sourceDb->table($table);
            $filterClosure($sq);
            $sourceCount = $sq->count();

            $tq = $targetDb->table($table);
            $filterClosure($tq);
            $targetCount = $tq->count();

            if ($targetCount < $sourceCount) {
                throw new \RuntimeException(
                    "Tenant migration verification failed on child table '{$table}' for clinic #{$clinicId}: expected {$sourceCount} rows, copied {$targetCount}."
                );
            }
        }
    }
}
