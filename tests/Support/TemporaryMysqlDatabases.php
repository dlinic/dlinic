<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * Real, separate MySQL databases for tests that check one-database-per-clinic
 * behaviour. Each database is named dlinic_test_tmp_* (so the TestCase guard
 * accepts it) and is dropped again after each test (Laravel calls
 * tearDownTemporaryMysqlDatabases for every test that uses this trait).
 *
 * Databases are created and dropped through their own connection, because
 * CREATE/DROP DATABASE ends any open transaction on the connection that runs
 * it, and RefreshDatabase keeps one open on the default connection.
 */
trait TemporaryMysqlDatabases
{
    /** @var array<int, string> */
    private array $temporaryMysqlDatabases = [];

    /** Name of the connection the suite itself runs on (central database). */
    protected function suiteConnection(): string
    {
        return 'mysql';
    }

    protected function createTemporaryMysqlDatabase(string $label): string
    {
        $label = substr(preg_replace('/[^a-z0-9_]/', '_', strtolower($label)) ?? 'db', 0, 24);
        $name = 'dlinic_test_tmp_'.$label.'_'.bin2hex(random_bytes(5));

        $this->temporaryMysqlAdmin()->statement("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->temporaryMysqlDatabases[] = $name;

        return $name;
    }

    /**
     * A temporary database that already has the clinic (tenant) tables and a filled
     * migrations table, so a later `migrate --path=<tenant paths>` has nothing to do.
     *
     * Running the ~135 tenant migrations takes ~35s per database on MySQL; they run
     * once per test process into a template, and each database copies the template's
     * table definitions (~4s).
     */
    protected function createTemporaryTenantDatabase(string $label): string
    {
        $name = $this->createTemporaryMysqlDatabase($label);
        $template = TenantSchemaTemplate::name();
        $admin = $this->temporaryMysqlAdmin();

        $admin->statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($admin->select('SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?', [$template, 'BASE TABLE']) as $row) {
                $create = array_values((array) $admin->selectOne("SHOW CREATE TABLE `{$template}`.`{$row->t}`"))[1];
                $admin->statement(preg_replace('/^CREATE TABLE `/', "CREATE TABLE `{$name}`.`", $create, 1));
            }
            $admin->statement("INSERT INTO `{$name}`.`migrations` SELECT * FROM `{$template}`.`migrations`");
        } finally {
            $admin->statement('SET FOREIGN_KEY_CHECKS=1');
        }

        return $name;
    }

    /** @return array<string, mixed> A connection config for $database, copied from the suite's MySQL connection. */
    protected function temporaryMysqlConnection(string $database): array
    {
        return array_merge(config('database.connections.'.$this->suiteConnection()), ['database' => $database]);
    }

    protected function tearDownTemporaryMysqlDatabases(): void
    {
        if ($this->temporaryMysqlDatabases === []) {
            return;
        }

        // An open connection to a database (with an unfinished transaction) would block DROP DATABASE.
        foreach (array_keys(DB::getConnections()) as $connection) {
            if (! in_array($connection, [$this->suiteConnection(), 'temporary_mysql_admin'], true)) {
                DB::purge($connection);
            }
        }

        $admin = $this->temporaryMysqlAdmin();
        foreach ($this->temporaryMysqlDatabases as $name) {
            $admin->statement("DROP DATABASE IF EXISTS `{$name}`");
        }
        $this->temporaryMysqlDatabases = [];
        DB::disconnect('temporary_mysql_admin');
    }

    private function temporaryMysqlAdmin(): \Illuminate\Database\Connection
    {
        if (! config('database.connections.temporary_mysql_admin')) {
            config(['database.connections.temporary_mysql_admin' => config('database.connections.'.$this->suiteConnection())]);
        }

        return DB::connection('temporary_mysql_admin');
    }
}
