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
            if (! Schema::hasColumn('clinic_staff', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('password');
            }

            if (! Schema::hasColumn('clinic_staff', 'password_changed_at')) {
                $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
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
            if (Schema::hasColumn('clinic_staff', 'must_change_password')) {
                $columnsToDrop[] = 'must_change_password';
            }
            if (Schema::hasColumn('clinic_staff', 'password_changed_at')) {
                $columnsToDrop[] = 'password_changed_at';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
