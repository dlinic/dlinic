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
        if (Schema::hasTable('patient_global_profiles') && ! Schema::hasColumn('patient_global_profiles', 'birth_date')) {
            Schema::table('patient_global_profiles', function (Blueprint $table) {
                $table->date('birth_date')->nullable()->after('password');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('patient_global_profiles') && Schema::hasColumn('patient_global_profiles', 'birth_date')) {
            Schema::table('patient_global_profiles', function (Blueprint $table) {
                $table->dropColumn('birth_date');
            });
        }
    }
};
