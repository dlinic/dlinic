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
        if (! Schema::hasTable('clinic_staff')) {
            return;
        }

        Schema::table('clinic_staff', function (Blueprint $table) {
            if (! Schema::hasColumn('clinic_staff', 'locale')) {
                $table->string('locale', 10)->default('ar')->after('last_login_at');
            }

            if (! Schema::hasColumn('clinic_staff', 'theme_mode')) {
                $table->string('theme_mode', 20)->default('light')->after('locale');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('clinic_staff')) {
            return;
        }

        Schema::table('clinic_staff', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('clinic_staff', 'locale')) {
                $columnsToDrop[] = 'locale';
            }
            if (Schema::hasColumn('clinic_staff', 'theme_mode')) {
                $columnsToDrop[] = 'theme_mode';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
