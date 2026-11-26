<?php

namespace App\Providers;

class NativeAppServiceProvider
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        // Release builds use the trusted backend. Local migrations and preview
        // actors are allowed only in an explicitly enabled local development run.
        if (! app()->environment('local') || ! config('nativephp.android.allow_local_preview', false)) {
            return;
        }

        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('users')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--force' => true,
                ]);
            }

            if (! \Illuminate\Support\Facades\Schema::hasTable('patients')) {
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
            \Illuminate\Support\Facades\Log::warning('NativeApp local preview initialization failed.', [
                'exception' => get_class($e),
            ]);
        }
    }
}
