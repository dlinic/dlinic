<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinic_apps') && ! Schema::hasColumn('clinic_apps', 'app_mode')) {
            Schema::table('clinic_apps', function (Blueprint $table) {
                $table->string('app_mode', 20)->default('white_label');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clinic_apps') && Schema::hasColumn('clinic_apps', 'app_mode')) {
            Schema::table('clinic_apps', fn (Blueprint $table) => $table->dropColumn('app_mode'));
        }
    }
};
