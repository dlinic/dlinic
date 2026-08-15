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
        Schema::table('clinic_features', function (Blueprint $table) {
            if (!Schema::hasColumn('clinic_features', 'notes')) {
                $table->text('notes')->nullable()->after('disabled_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clinic_features', function (Blueprint $table) {
            if (Schema::hasColumn('clinic_features', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }
};
