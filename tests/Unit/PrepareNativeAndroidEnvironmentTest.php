<?php

namespace Tests\Unit;

use App\Console\Commands\PrepareNativeAndroidEnvironment;
use PHPUnit\Framework\TestCase;

class PrepareNativeAndroidEnvironmentTest extends TestCase
{
    public function test_android_preparation_runs_required_operations_without_seeding_demo_data(): void
    {
        $command = new class extends PrepareNativeAndroidEnvironment
        {
            public array $calls = [];

            public function call($command, array $arguments = [])
            {
                $this->calls[] = [$command, $arguments];

                return self::SUCCESS;
            }
        };

        $this->assertSame(PrepareNativeAndroidEnvironment::SUCCESS, $command->handle());
        $this->assertCount(15, $command->calls);
        $this->assertSame('optimize:clear', $command->calls[0][0]);
        $this->assertSame('storage:unlink', $command->calls[1][0]);
        $this->assertSame('storage:link', $command->calls[2][0]);
        $this->assertSame('migrate', $command->calls[3][0]);
        $this->assertSame('config:cache', $command->calls[14][0]);

        $migrationPaths = array_values(array_filter(
            array_map(
                static fn (array $call): ?string => $call[1]['--path'] ?? null,
                $command->calls
            )
        ));

        foreach ([
            'database/migrations/tenant',
            'Modules/Clinic/database/migrations/tenant',
            'Modules/Appointment/database/migrations/tenant',
            'Modules/ClinicVideo/database/migrations/tenant',
            'Modules/Notification/database/migrations/tenant',
            'Modules/Patient/database/migrations/tenant',
            'Modules/VideoCall/database/migrations/tenant',
            'Modules/Chat/database/migrations/tenant',
            'Modules/Auth/database/migrations/tenant',
            'Modules/Payment/database/migrations/tenant',
        ] as $expectedPath) {
            $this->assertContains($expectedPath, $migrationPaths);
        }

        $this->assertNotContains('db:seed', array_column($command->calls, 0));
    }

    public function test_android_preparation_stops_after_a_failed_operation(): void
    {
        $command = new class extends PrepareNativeAndroidEnvironment
        {
            public array $calls = [];

            public function call($command, array $arguments = [])
            {
                $this->calls[] = $command;

                return count($this->calls) === 4 ? self::FAILURE : self::SUCCESS;
            }
        };

        $this->assertSame(PrepareNativeAndroidEnvironment::FAILURE, $command->handle());
        $this->assertSame(['optimize:clear', 'storage:unlink', 'storage:link', 'migrate'], $command->calls);
    }
}
