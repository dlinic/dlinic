<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['prescriptions', 'lab_reports'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'source')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('source', 32)->default('legacy');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['prescriptions', 'lab_reports'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'source')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('source');
                });
            }
        }
    }
};
