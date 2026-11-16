<?php

namespace App\Providers;

use Native\Laravel\Facades\Window;
use Native\Laravel\Contracts\ProvidesPhpIni;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        Window::open();

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('users')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--force' => true,
                ]);
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('patients')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--path' => app(\App\Services\Tenancy\TenantManager::class)->getTenantMigrationPaths(),
                    '--force' => true,
                ]);
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('patients') && \App\Models\Patient::withoutGlobalScopes()->count() === 0) {
                \Illuminate\Support\Facades\Artisan::call('db:seed', [
                    '--class' => 'MoSaberE2ESeeder',
                    '--force' => true,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('NativeApp seed check error: ' . $e->getMessage());
        }
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
        ];
    }
}
