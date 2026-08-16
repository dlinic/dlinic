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
        Schema::table('clinic_apps', function (Blueprint $table) {
            if (!Schema::hasColumn('clinic_apps', 'google_play_url')) {
                $table->string('google_play_url')->nullable()->after('status');
            }
            if (!Schema::hasColumn('clinic_apps', 'app_store_url')) {
                $table->string('app_store_url')->nullable()->after('google_play_url');
            }
            if (!Schema::hasColumn('clinic_apps', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('app_store_url');
            }
            if (!Schema::hasColumn('clinic_apps', 'build_logs')) {
                $table->longText('build_logs')->nullable()->after('rejection_reason');
            }
            if (!Schema::hasColumn('clinic_apps', 'build_artifacts')) {
                $table->json('build_artifacts')->nullable()->after('build_logs');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clinic_apps', function (Blueprint $table) {
            if (Schema::hasColumn('clinic_apps', 'google_play_url')) {
                $table->dropColumn('google_play_url');
            }
            if (Schema::hasColumn('clinic_apps', 'app_store_url')) {
                $table->dropColumn('app_store_url');
            }
            if (Schema::hasColumn('clinic_apps', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
            if (Schema::hasColumn('clinic_apps', 'build_logs')) {
                $table->dropColumn('build_logs');
            }
            if (Schema::hasColumn('clinic_apps', 'build_artifacts')) {
                $table->dropColumn('build_artifacts');
            }
        });
    }
};
