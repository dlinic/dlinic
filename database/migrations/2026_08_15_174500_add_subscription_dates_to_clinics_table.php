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
        Schema::table('clinics', function (Blueprint $table) {
            if (!Schema::hasColumn('clinics', 'starts_at')) {
                $table->date('starts_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('clinics', 'ends_at')) {
                $table->date('ends_at')->nullable()->after('starts_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            if (Schema::hasColumn('clinics', 'starts_at')) {
                $table->dropColumn('starts_at');
            }
            if (Schema::hasColumn('clinics', 'ends_at')) {
                $table->dropColumn('ends_at');
            }
        });
    }
};
