<?php

use App\Support\MedicalRecordsPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Central copy of the staff permissions: add "view medical records", drop the store's permission.
return new class extends Migration
{
    public function up(): void
    {
        $conn = config('tenancy.central_connection', 'central');
        if (! Schema::connection($conn)->hasTable('permissions')) {
            return;
        }
        $db = DB::connection($conn);
        $nextId = ((int) $db->table('permissions')->max('id')) + 1;
        MedicalRecordsPermission::sync($db, $nextId);
        MedicalRecordsPermission::dropStorePermission($db, Schema::connection($conn)->hasTable('role_permission'));
    }

    public function down(): void
    {
        // Kept: roles may already rely on it.
    }
};
