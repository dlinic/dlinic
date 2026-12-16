<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Models\ClinicStaff;

/**
 * Permanently removes test/demo clinics and every row that belongs to them.
 *
 * The admin "delete clinic" button refuses clinics that have patients, bookings or payments,
 * which is right for real clinics. This command is for clearing out seeded test clinics.
 * It is a dry run unless --force is given, and it only touches the clinics you name.
 *
 *   php artisan clinics:purge elamal-pediatrics elsherif-dental-center            (shows what would go)
 *   php artisan clinics:purge elamal-pediatrics elsherif-dental-center --force    (deletes)
 */
class PurgeClinicsCommand extends Command
{
    protected $signature = 'clinics:purge
        {slugs* : Slugs of the clinics to remove}
        {--force : Delete for real (without it nothing is changed)}';

    protected $description = 'Permanently delete test clinics and all of their data (dry run unless --force).';

    /** Polymorphic owner columns that point at clinic people. */
    private const MORPH_TABLES = [
        'personal_access_tokens' => 'tokenable',
        'device_tokens' => 'tokenable',
        'notifications' => 'notifiable',
    ];

    public function handle(TenantManager $tenantManager): int
    {
        $slugs = array_values(array_unique(array_map('strval', (array) $this->argument('slugs'))));
        $clinics = Clinic::query()->whereIn('slug', $slugs)->get();
        $missing = array_diff($slugs, $clinics->pluck('slug')->all());
        if ($missing !== []) {
            $this->error('No clinic with slug: '.implode(', ', $missing).'. Nothing was changed.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        foreach ($clinics as $clinic) {
            $this->line('');
            $this->info(($force ? 'Deleting' : 'Would delete')." #{$clinic->id} {$clinic->name} ({$clinic->slug})");
        }

        if ($force && $this->input->isInteractive()
            && ! $this->confirm('This permanently deletes the clinics above and all of their data. Continue?')) {
            $this->warn('Cancelled. Nothing was changed.');

            return self::FAILURE;
        }

        foreach ($clinics as $clinic) {
            $this->purgeClinic($tenantManager, $clinic, $force);
        }

        $this->line('');
        $force
            ? $this->info('Done. Uploaded files (logos, avatars) stay on disk; they are no longer linked to anything.')
            : $this->warn('Dry run only. Add --force to delete.');

        return self::SUCCESS;
    }

    private function purgeClinic(TenantManager $tenantManager, Clinic $clinic, bool $force): void
    {
        $clinicId = (int) $clinic->id;
        $centralName = (new Clinic())->getConnectionName();
        $central = DB::connection($centralName);

        $globalProfileIds = [];
        $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinicId, $force, $central, &$globalProfileIds): void {
            $tenant = DB::connection((new ClinicStaff())->getConnectionName());
            $globalProfileIds = $tenant->getSchemaBuilder()->hasTable('patients')
                ? $tenant->table('patients')->where('clinic_id', $clinicId)->whereNotNull('global_profile_id')->pluck('global_profile_id')->map('intval')->unique()->values()->all()
                : [];

            $this->purgeConnection($tenant, $clinicId, $force, 'clinic database');

            // Single-database setups keep central tables in the same database; don't scan it twice.
            if ($tenant->getDatabaseName() !== $central->getDatabaseName() || $tenant->getName() !== $central->getName()) {
                $this->purgeConnection($central, $clinicId, $force, 'central database');
            }
        });

        $this->purgeOrphanedGlobalProfiles($tenantManager, $central, $globalProfileIds, $force);

        $this->report('clinics', 1, 'central database');
        if ($force) {
            $central->table('clinics')->where('id', $clinicId)->delete();
            \Modules\Clinic\Services\ClinicFeatureService::forgetClinicCaches($clinicId, (string) $clinic->slug);
            \Modules\Clinic\Services\ClinicService::forgetDropdownCaches();
        }
    }

    /** Delete every row of this clinic in one database, children before parents. */
    private function purgeConnection(Connection $db, int $clinicId, bool $force, string $label): void
    {
        $schema = $db->getSchemaBuilder();
        $layout = \App\Support\SchemaSnapshot::of($db);
        $tables = array_values(array_filter($schema->getTableListing(null, false), static fn (string $table): bool => $table !== 'migrations'));

        // Rows owned directly by the clinic.
        $scopes = [];
        foreach ($tables as $table) {
            if ($table !== 'clinics' && $layout->hasColumn($table, 'clinic_id')) {
                $scopes[$table] = ['depth' => 0, 'query' => static fn () => $db->table($table)->where('clinic_id', $clinicId)];
            }
        }

        // Rows that only point at clinic rows (messages of a conversation, pivot rows, ...).
        $foreignKeys = [];
        foreach ($tables as $table) {
            foreach ($layout->foreignKeys($table) as $foreignKey) {
                if (count($foreignKey['columns']) === 1 && $foreignKey['foreign_columns'] === ['id']) {
                    $foreignKeys[$table][] = [$foreignKey['columns'][0], $foreignKey['foreign_table']];
                }
            }
        }
        $childRules = [];
        for ($depth = 1, $changed = true; $changed && $depth < 10; $depth++) {
            $changed = false;
            foreach ($foreignKeys as $table => $keys) {
                foreach ($keys as [$column, $parent]) {
                    $ruleKey = $table.'.'.$column;
                    if (isset($childRules[$ruleKey]) || ! isset($scopes[$parent]) || $parent === $table) {
                        continue;
                    }
                    $parentQuery = $scopes[$parent]['query'];
                    $childRules[$ruleKey] = [
                        'table' => $table,
                        'depth' => $depth,
                        'query' => static fn () => $db->table($table)->whereIn($column, $parentQuery()->select('id')),
                    ];
                    $scopes[$table] ??= ['depth' => $depth, 'query' => $childRules[$ruleKey]['query']];
                    $changed = true;
                }
            }
        }

        // Tokens and notifications of the clinic's staff and patients.
        $morphRules = [];
        foreach (self::MORPH_TABLES as $table => $morph) {
            if (! in_array($table, $tables, true) || ! $layout->hasColumn($table, $morph.'_type')) {
                continue;
            }
            foreach ([
                'clinic_staff' => [ClinicStaff::class, \App\Models\ClinicStaff::class],
                'patients' => [\Modules\Patient\Models\Patient::class, \App\Models\Patient::class],
            ] as $ownerTable => $types) {
                if (! isset($scopes[$ownerTable])) {
                    continue;
                }
                $ownerQuery = $scopes[$ownerTable]['query'];
                $morphRules[] = [
                    'table' => $table,
                    'query' => static fn () => $db->table($table)->whereIn($morph.'_type', $types)->whereIn($morph.'_id', $ownerQuery()->select('id')),
                ];
            }
        }

        // Group every delete by table, then order tables so a table is emptied before any table it
        // references (appointments before services, messages before conversations). This keeps the
        // deletes valid even where foreign-key checks can't be switched off.
        $stepsByTable = [];
        foreach ($childRules as $rule) {
            $stepsByTable[$rule['table']][] = $rule['query'];
        }
        foreach ($scopes as $table => $scope) {
            if ($scope['depth'] === 0) {
                $stepsByTable[$table][] = $scope['query'];
            }
        }
        $parentsOf = [];
        foreach (array_keys($stepsByTable) as $table) {
            foreach ($foreignKeys[$table] ?? [] as [, $parent]) {
                if ($parent !== $table && isset($stepsByTable[$parent])) {
                    $parentsOf[$table][$parent] = true;
                }
            }
        }
        $remaining = array_keys($stepsByTable);
        $ordered = [];
        while ($remaining !== []) {
            $ready = array_values(array_filter($remaining, static function (string $table) use ($remaining, $parentsOf): bool {
                foreach ($remaining as $other) {
                    if ($other !== $table && isset($parentsOf[$other][$table])) {
                        return false; // something still points at this table
                    }
                }

                return true;
            }));
            $ready = $ready !== [] ? $ready : $remaining; // a reference cycle: fall back to any order
            $ordered = [...$ordered, ...$ready];
            $remaining = array_values(array_diff($remaining, $ready));
        }

        // Tokens first: they are found through the staff and patient rows deleted later.
        $plan = $morphRules;
        foreach ($ordered as $table) {
            foreach ($stepsByTable[$table] as $query) {
                $plan[] = ['table' => $table, 'query' => $query];
            }
        }

        // One line per table. A table reached through several links counts the same rows more than
        // once, so show the largest match; tokens of staff and of patients are different rows, so add them.
        $summary = [];
        foreach ($morphRules as $step) {
            $summary[$step['table']] = ($summary[$step['table']] ?? 0) + ($step['query'])()->count();
        }
        foreach ($stepsByTable as $table => $queries) {
            foreach ($queries as $query) {
                $summary[$table] = max($summary[$table] ?? 0, $query()->count());
            }
        }
        ksort($summary);
        foreach ($summary as $table => $count) {
            $this->report($table, $count, $label);
        }
        if (! $force) {
            return;
        }

        $schema->disableForeignKeyConstraints();
        try {
            $db->transaction(function () use ($plan): void {
                foreach ($plan as $step) {
                    ($step['query'])()->delete();
                }
            });
        } finally {
            $schema->enableForeignKeyConstraints();
        }
    }

    /** A patient's Dlinic account goes only if no clinic left on the platform still has that patient. */
    private function purgeOrphanedGlobalProfiles(TenantManager $tenantManager, Connection $central, array $profileIds, bool $force): void
    {
        if ($profileIds === [] || ! $central->getSchemaBuilder()->hasTable('patient_global_profiles')) {
            return;
        }

        $stillUsed = [];
        $tenantManager->forEachDatabase(function () use ($profileIds, &$stillUsed): void {
            $db = DB::connection((new ClinicStaff())->getConnectionName());
            if ($db->getSchemaBuilder()->hasTable('patients')) {
                $stillUsed = array_merge($stillUsed, $db->table('patients')->whereIn('global_profile_id', $profileIds)
                    ->pluck('global_profile_id')->map('intval')->all());
            }
        }, null, false);

        $orphans = array_values(array_diff($profileIds, $stillUsed));
        $this->report('patient_global_profiles', count($orphans), 'central database');
        if (! $force || $orphans === []) {
            return;
        }

        $schema = $central->getSchemaBuilder();
        $layout = \App\Support\SchemaSnapshot::of($central);
        $schema->disableForeignKeyConstraints();
        try {
            $central->transaction(function () use ($central, $schema, $layout, $orphans): void {
                foreach ($schema->getTableListing(null, false) as $table) {
                    foreach ($layout->foreignKeys($table) as $foreignKey) {
                        if ($foreignKey['foreign_table'] === 'patient_global_profiles' && count($foreignKey['columns']) === 1) {
                            $central->table($table)->whereIn($foreignKey['columns'][0], $orphans)->delete();
                        }
                    }
                    $morph = self::MORPH_TABLES[$table] ?? null;
                    if ($morph !== null && $layout->hasColumn($table, $morph.'_type')) {
                        $central->table($table)
                            ->whereIn($morph.'_type', [\Modules\Auth\Models\PatientGlobalProfile::class, \App\Models\PatientGlobalProfile::class])
                            ->whereIn($morph.'_id', $orphans)->delete();
                    }
                }
                $central->table('patient_global_profiles')->whereIn('id', $orphans)->delete();
            });
        } finally {
            $schema->enableForeignKeyConstraints();
        }
    }

    private function report(string $table, int $count, string $label): void
    {
        if ($count > 0) {
            $this->line(sprintf('  %-40s %6d  (%s)', $table, $count, $label));
        }
    }
}
