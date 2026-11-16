<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.tenant_connection', 'tenant'));
        foreach (['prescriptions', 'lab_reports'] as $tableName) {
            if ($schema->hasTable($tableName) && ! $schema->hasColumn($tableName, 'source')) {
                $schema->table($tableName, function (Blueprint $table) {
                    $table->string('source', 32)->default('legacy');
                });
            }
        }
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.tenant_connection', 'tenant'));
        foreach (['prescriptions', 'lab_reports'] as $tableName) {
            if ($schema->hasTable($tableName) && $schema->hasColumn($tableName, 'source')) {
                $schema->table($tableName, function (Blueprint $table) {
                    $table->dropColumn('source');
                });
            }
        }
    }
};
