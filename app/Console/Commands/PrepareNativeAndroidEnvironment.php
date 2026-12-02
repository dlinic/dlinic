<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PrepareNativeAndroidEnvironment extends Command
{
    protected $signature = 'nativephp:prepare-android';

    protected $description = 'Prepare the Android SQLite schema after a new app bundle is installed';

    public function handle(): int
    {
        foreach ([
            ['optimize:clear', []],
            ['storage:unlink', []],
            ['storage:link', []],
            ['migrate', ['--force' => true]],
            ['migrate', ['--force' => true, '--path' => 'database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Clinic/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Appointment/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/ClinicVideo/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Notification/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Patient/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/VideoCall/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Chat/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Auth/database/migrations/tenant']],
            ['migrate', ['--force' => true, '--path' => 'Modules/Payment/database/migrations/tenant']],
            // Freeze Android-specific settings so later persistent boots skip
            // reparsing all framework and package configuration files.
            ['config:cache', []],
        ] as [$command, $arguments]) {
            if ($this->call($command, $arguments) !== self::SUCCESS) {
                if ($this->output !== null) {
                    $this->error("Android app preparation stopped after {$command} failed.");
                }

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
