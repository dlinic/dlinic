<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connections = array_values(array_unique([
            config('tenancy.central_connection', 'central'),
            config('database.default'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (! Schema::connection($connection)->hasTable('permissions')) {
                    continue;
                }

                $now = now();
                $exists = DB::connection($connection)
                    ->table('permissions')
                    ->where('key', 'manage_subscriptions')
                    ->exists();

                if ($exists) {
                    DB::connection($connection)
                        ->table('permissions')
                        ->where('key', 'manage_subscriptions')
                        ->update([
                            'name' => 'إدارة باقة العيادة والاشتراكات',
                            'description' => 'عرض باقة العيادة الحالية وتجديد الاشتراك أو الترقية وإضافة ميزات مدفوعة.',
                            'is_active' => true,
                            'feature_id' => null,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::connection($connection)
                        ->table('permissions')
                        ->insert([
                            'key' => 'manage_subscriptions',
                            'name' => 'إدارة باقة العيادة والاشتراكات',
                            'description' => 'عرض باقة العيادة الحالية وتجديد الاشتراك أو الترقية وإضافة ميزات مدفوعة.',
                            'is_active' => true,
                            'feature_id' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                }
            } catch (\Throwable) {
                // Skip connections that do not host the central permissions catalog.
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = array_values(array_unique([
            config('tenancy.central_connection', 'central'),
            config('database.default'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('permissions')) {
                    DB::connection($connection)
                        ->table('permissions')
                        ->where('key', 'manage_subscriptions')
                        ->delete();
                }
            } catch (\Throwable) {
            }
        }
    }
};
