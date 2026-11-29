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
        if (! Schema::hasTable('patients')) {
            return;
        }

        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'locale')) {
                $table->string('locale', 10)->default('ar')->after('global_profile_id');
            }

            if (! Schema::hasColumn('patients', 'theme_mode')) {
                $table->string('theme_mode', 20)->default('light')->after('locale');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('patients')) {
            return;
        }

        Schema::table('patients', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('patients', 'locale')) {
                $columnsToDrop[] = 'locale';
            }
            if (Schema::hasColumn('patients', 'theme_mode')) {
                $columnsToDrop[] = 'theme_mode';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
