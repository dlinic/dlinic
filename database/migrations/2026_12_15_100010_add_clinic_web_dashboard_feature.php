<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (! Schema::connection($connection)->hasTable('features')) {
            return;
        }

        $now = now();
        $payload = [
            'name' => 'لوحة تحكم العيادة للويب',
            'name_en' => 'Clinic Web Dashboard',
            'description' => 'إتاحة لوحة تحكم ويب متكاملة للطبيب وطاقم العيادة عبر نطاق فرعي (Subdomain) مخصص للعيادة.',
            'description_en' => 'Full web dashboard for the doctor and clinic staff via a dedicated clinic subdomain.',
            'price' => 500.00,
            'price_type' => 'monthly',
            'is_active' => true,
            'updated_at' => $now,
        ];

        $existing = DB::connection($connection)->table('features')
            ->where('key', 'clinic-web-dashboard')
            ->first();

        if ($existing) {
            DB::connection($connection)->table('features')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            DB::connection($connection)->table('features')->insert(array_merge($payload, [
                'key' => 'clinic-web-dashboard',
                'created_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        $connection = config('tenancy.central_connection', 'central');

        if (Schema::connection($connection)->hasTable('features')) {
            DB::connection($connection)->table('features')
                ->where('key', 'clinic-web-dashboard')
                ->delete();
        }
    }
};
