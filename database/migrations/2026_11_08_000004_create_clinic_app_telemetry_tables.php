<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                // 1. Add telemetry columns to clinic_apps table
                if (Schema::connection($connection)->hasTable('clinic_apps')) {
                    Schema::connection($connection)->table('clinic_apps', function (Blueprint $table) use ($connection) {
                        if (!Schema::connection($connection)->hasColumn('clinic_apps', 'last_reported_version')) {
                            $table->string('last_reported_version')->nullable()->after('version');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_apps', 'last_reported_build_id')) {
                            $table->string('last_reported_build_id')->nullable()->after('build_number');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_apps', 'last_telemetry_ping_at')) {
                            $table->timestamp('last_telemetry_ping_at')->nullable()->after('build_logs');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_apps', 'crash_reports_count')) {
                            $table->unsignedInteger('crash_reports_count')->default(0)->after('last_telemetry_ping_at');
                        }
                    });
                }

                // 2. Create clinic_app_crash_logs table
                if (!Schema::connection($connection)->hasTable('clinic_app_crash_logs')) {
                    Schema::connection($connection)->create('clinic_app_crash_logs', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_app_id')->nullable()->index();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('app_version')->nullable();
                        $table->string('build_id')->nullable();
                        $table->string('platform', 50)->default('android');
                        $table->text('error_message');
                        $table->longText('stack_trace')->nullable();
                        $table->json('device_info')->nullable();
                        $table->string('status', 30)->default('open');
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors if schema already up to date
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('clinic_app_crash_logs')) {
                    Schema::connection($connection)->dropIfExists('clinic_app_crash_logs');
                }

                if (Schema::connection($connection)->hasTable('clinic_apps')) {
                    Schema::connection($connection)->table('clinic_apps', function (Blueprint $table) use ($connection) {
                        $cols = array_filter(['last_reported_version', 'last_reported_build_id', 'last_telemetry_ping_at', 'crash_reports_count'], function ($col) use ($connection) {
                            return Schema::connection($connection)->hasColumn('clinic_apps', $col);
                        });
                        if (!empty($cols)) {
                            $table->dropColumn($cols);
                        }
                    });
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
