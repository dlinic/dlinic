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
        if (Schema::hasTable('clinic_staff')) {
            Schema::table('clinic_staff', function (Blueprint $table) {
                if (! Schema::hasColumn('clinic_staff', 'locale')) {
                    $table->string('locale', 10)->default('ar')->after('email');
                }
                if (! Schema::hasColumn('clinic_staff', 'theme_mode')) {
                    $table->string('theme_mode', 20)->default('light')->after('locale');
                }
            });
        }

        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                if (! Schema::hasColumn('patients', 'locale')) {
                    $table->string('locale', 10)->default('ar')->after('email');
                }
                if (! Schema::hasColumn('patients', 'theme_mode')) {
                    $table->string('theme_mode', 20)->default('light')->after('locale');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('clinic_staff')) {
            Schema::table('clinic_staff', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('clinic_staff', 'theme_mode')) {
                    $columns[] = 'theme_mode';
                }
                if (Schema::hasColumn('clinic_staff', 'locale')) {
                    $columns[] = 'locale';
                }
                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('patients', 'theme_mode')) {
                    $columns[] = 'theme_mode';
                }
                if (Schema::hasColumn('patients', 'locale')) {
                    $columns[] = 'locale';
                }
                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
