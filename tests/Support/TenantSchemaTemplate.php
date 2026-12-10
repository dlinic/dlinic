<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * One MySQL database per test process with the clinic (tenant) migrations applied.
 * TemporaryMysqlDatabases::createTemporaryTenantDatabase copies its tables.
 */
final class TenantSchemaTemplate
{
    private static ?string $name = null;

    public static function name(): string
    {
        if (self::$name !== null) {
            return self::$name;
        }

        $name = 'dlinic_test_tmp_template_'.bin2hex(random_bytes(5));
        $base = config('database.connections.mysql');
        config(['database.connections.temporary_mysql_template' => array_merge($base, ['database' => $name])]);
        $admin = new \PDO("mysql:host={$base['host']};port={$base['port']}", $base['username'], $base['password']);
        $admin->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Dropped when the test process ends (the application is gone by then, so plain PDO).
        register_shutdown_function(static function () use ($name, $base): void {
            try {
                (new \PDO("mysql:host={$base['host']};port={$base['port']}", $base['username'], $base['password']))
                    ->exec("DROP DATABASE IF EXISTS `{$name}`");
            } catch (\Throwable) {
                // A leftover dlinic_test_tmp_* database is safe to drop by hand.
            }
        });

        try {
            $exit = Artisan::call('migrate', [
                '--database' => 'temporary_mysql_template',
                '--path' => app(TenantManager::class)->getTenantMigrationPaths(),
                '--force' => true,
            ]);
            if ($exit !== 0) {
                throw new \RuntimeException('Tenant template migration failed: '.Artisan::output());
            }
        } finally {
            DB::purge('temporary_mysql_template');
        }

        return self::$name = $name;
    }
}
