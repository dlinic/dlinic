<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DatabaseIsolationGuardTest extends TestCase
{
    #[DataProvider('unsafeConnectionUrls')]
    public function test_connection_urls_cannot_redirect_database_refresh_to_a_business_database(array $overrides): void
    {
        $process = new Process([PHP_BINARY, base_path('tests/evidence/database_isolation_guard_probe.php')], base_path(), array_merge([
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => '',
            'DB_CENTRAL_URL' => '',
            'TENANCY_CENTRAL_CONNECTION' => 'sqlite',
            'TENANCY_TENANT_CONNECTION' => 'sqlite',
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'array',
            'BROADCAST_CONNECTION' => 'null',
        ], $overrides));
        $process->setTimeout(60);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('Rejected before database refresh.', $process->getOutput());
    }

    public static function unsafeConnectionUrls(): array
    {
        // Port 1 is deliberately unusable: even a broken guard cannot reach business data.
        return [
            'default URL overrides SQLite memory configuration' => [[
                'DB_URL' => 'mysql://root@127.0.0.1:1/business_guard_probe',
            ]],
            'central URL overrides the dedicated test schema' => [[
                'DB_CONNECTION' => 'mysql',
                'DB_DATABASE' => 'dlinic_booking_race_test_guard_probe',
                'DB_CENTRAL_DATABASE' => 'dlinic_booking_race_test_guard_probe',
                'DB_TENANT_DATABASE' => 'dlinic_booking_race_test_guard_probe',
                'TENANCY_CENTRAL_CONNECTION' => 'central',
                'TENANCY_TENANT_CONNECTION' => 'tenant',
                'DB_CENTRAL_URL' => 'mysql://root@127.0.0.1:1/business_guard_probe',
            ]],
        ];
    }
}
