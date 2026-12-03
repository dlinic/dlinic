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
        if (Schema::hasTable('clinic_policies') && ! Schema::hasColumn('clinic_policies', 'meta')) {
            Schema::table('clinic_policies', function (Blueprint $table) {
                $table->json('meta')->nullable()->after('content');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('clinic_policies') && Schema::hasColumn('clinic_policies', 'meta')) {
            Schema::table('clinic_policies', function (Blueprint $table) {
                $table->dropColumn('meta');
            });
        }
    }
};
