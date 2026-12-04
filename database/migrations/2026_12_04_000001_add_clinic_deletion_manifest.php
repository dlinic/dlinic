<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        if (! $schema->hasColumn('clinics', 'deletion_manifest')) {
            $schema->table('clinics', fn (Blueprint $table) => $table->json('deletion_manifest')->nullable());
        }
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        if ($schema->hasColumn('clinics', 'deletion_manifest')) {
            $schema->table('clinics', fn (Blueprint $table) => $table->dropColumn('deletion_manifest'));
        }
    }
};
