<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class NativeAndroidSyncFailureTest extends TestCase
{
    public function test_a_failed_sync_aborts_the_native_build(): void
    {
        Artisan::shouldReceive('call')->once()->with('native:sync-android-config')->andReturn(1);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('build/run aborted');
        $input = new ArrayInput(['platform' => 'android'], new InputDefinition([new InputArgument('platform')]));
        Event::dispatch(new CommandStarting('native:build', $input, new BufferedOutput));
    }

    public function test_a_failed_verification_aborts_the_native_run(): void
    {
        Artisan::shouldReceive('call')->once()->with('native:sync-android-config')->andReturn(0);
        Artisan::shouldReceive('call')->once()->with('native:sync-android-config', ['--check' => true])->andReturn(1);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('build/run aborted');
        $input = new ArrayInput(['os' => 'android'], new InputDefinition([new InputArgument('os')]));
        Event::dispatch(new CommandStarting('native:run', $input, new BufferedOutput));
    }

    public function test_the_real_android_package_command_also_aborts_on_sync_failure(): void
    {
        Artisan::shouldReceive('call')->once()->with('native:sync-android-config')->andReturn(1);
        $input = new ArrayInput(['platform' => 'android'], new InputDefinition([new InputArgument('platform')]));
        $this->expectException(\RuntimeException::class);
        Event::dispatch(new CommandStarting('native:package', $input, new BufferedOutput));
    }

    public function test_an_explicit_ios_run_does_not_require_android_sources(): void
    {
        Artisan::shouldReceive('call')->never();
        $input = new ArrayInput(['os' => 'ios'], new InputDefinition([new InputArgument('os')]));
        Event::dispatch(new CommandStarting('native:run', $input, new BufferedOutput));
        $this->assertFalse(\App\Support\NativeAndroidCommandGuard::targetsAndroid($input));
    }

    public function test_the_ios_package_flag_overrides_an_android_argument(): void
    {
        Artisan::shouldReceive('call')->never();
        $input = new ArrayInput(['platform' => 'android', '--ios' => true], new InputDefinition([
            new InputArgument('platform'), new InputOption('ios', null, InputOption::VALUE_NONE),
        ]));
        Event::dispatch(new CommandStarting('native:package', $input, new BufferedOutput));
        $this->assertFalse(\App\Support\NativeAndroidCommandGuard::targetsAndroid($input));
    }
}
