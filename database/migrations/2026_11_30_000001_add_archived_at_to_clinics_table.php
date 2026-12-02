<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('clinics') && ! Schema::connection($connection)->hasColumn('clinics', 'archived_at')) {
            Schema::connection($connection)->table('clinics', function (Blueprint $table) {
                $table->timestamp('archived_at')->nullable()->after('status')->index();
            });
        }
    }

    public function down(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('clinics') && Schema::connection($connection)->hasColumn('clinics', 'archived_at')) {
            Schema::connection($connection)->table('clinics', function (Blueprint $table) {
                $table->dropColumn('archived_at');
            });
        }
    }
};
