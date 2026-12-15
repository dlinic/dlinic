<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The oldest version of a clinic's own (white-label) app that may still be used: an older
 * install is asked to update before it continues. Empty means no version is forced.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinic_apps') || Schema::hasColumn('clinic_apps', 'min_supported_version')) {
            return;
        }

        Schema::table('clinic_apps', function (Blueprint $table) {
            $table->string('min_supported_version', 50)->nullable()->after('version');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_apps') && Schema::hasColumn('clinic_apps', 'min_supported_version')) {
            Schema::table('clinic_apps', function (Blueprint $table) {
                $table->dropColumn('min_supported_version');
            });
        }
    }
};
