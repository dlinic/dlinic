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
        $this->assertCount(11, $command->calls);
        $this->assertSame('optimize:clear', $command->calls[0][0]);
        $this->assertSame('storage:unlink', $command->calls[1][0]);
        $this->assertSame('storage:link', $command->calls[2][0]);
        $this->assertSame('migrate', $command->calls[3][0]);
        $this->assertSame('Modules/Chat/database/migrations/tenant', $command->calls[9][1]['--path']);
        $this->assertSame('config:cache', $command->calls[10][0]);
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
