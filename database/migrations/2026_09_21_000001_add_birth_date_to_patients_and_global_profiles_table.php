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
        if (Schema::hasTable('patient_global_profiles') && !Schema::hasColumn('patient_global_profiles', 'birth_date')) {
            Schema::table('patient_global_profiles', function (Blueprint $table) {
                $table->date('birth_date')->nullable()->after('password');
            });
        }

        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                if (!Schema::hasColumn('patients', 'birth_date')) {
                    $table->date('birth_date')->nullable()->after('email');
                }
                if (!Schema::hasColumn('patients', 'gender')) {
                    $table->enum('gender', ['male', 'female'])->nullable()->after('birth_date');
                }
                if (!Schema::hasColumn('patients', 'age')) {
                    $table->unsignedTinyInteger('age')->nullable()->after('gender');
                }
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

        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                $columnsToDrop = [];
                if (Schema::hasColumn('patients', 'birth_date')) {
                    $columnsToDrop[] = 'birth_date';
                }
                if (Schema::hasColumn('patients', 'gender')) {
                    $columnsToDrop[] = 'gender';
                }
                if (Schema::hasColumn('patients', 'age')) {
                    $columnsToDrop[] = 'age';
                }
                if (!empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }
    }
};
