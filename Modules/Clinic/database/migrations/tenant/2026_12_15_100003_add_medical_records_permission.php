<?php

use App\Support\MedicalRecordsPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant copy of the staff permissions: add "view medical records" with the central id,
 * and give it to every role that already does clinical work (manages patients or
 * prescriptions), so nurses keep the records while reception loses them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_permission')) {
            return;
        }
        $db = DB::connection();

        $centralId = null;
        try {
            $centralId = DB::connection(config('tenancy.central_connection', 'central'))
                ->table('permissions')->where('key', MedicalRecordsPermission::KEY)->value('id');
        } catch (\Throwable) {
            // No central connection here: the tenant row gets its own id.
        }

        $permissionId = MedicalRecordsPermission::sync($db, $centralId ? (int) $centralId : null);
        MedicalRecordsPermission::dropStorePermission($db, true);

        $clinicalIds = $db->table('permissions')->whereIn('key', MedicalRecordsPermission::CLINICAL_KEYS)->pluck('id');
        $roleIds = $db->table('role_permission')->whereIn('permission_id', $clinicalIds)->distinct()->pluck('role_id');
        $already = $db->table('role_permission')->where('permission_id', $permissionId)->pluck('role_id')->all();
        $now = now();
        $rows = $roleIds->reject(fn ($roleId) => in_array($roleId, $already))
            ->map(fn ($roleId) => ['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => $now, 'updated_at' => $now])
            ->values()->all();
        foreach (array_chunk($rows, 500) as $chunk) {
            $db->table('role_permission')->insert($chunk);
        }
    }

    public function down(): void
    {
        // Kept: roles may already rely on it.
    }
};
