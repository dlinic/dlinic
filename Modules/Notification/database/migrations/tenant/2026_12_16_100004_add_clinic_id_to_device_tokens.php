<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Device tokens carry the clinic of the patient file or staff member they belong to, so a
 * clinic's devices are found without looking up each owner. Existing rows are filled from
 * their owner; new ones by DeviceToken itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('device_tokens') || Schema::hasColumn('device_tokens', 'clinic_id')) {
            return;
        }

        Schema::table('device_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('clinic_id')->nullable()->after('id');
            $table->index('clinic_id', 'device_tokens_clinic_index');
        });

        $owners = [
            'patients' => ['App\\Models\\Patient', 'Modules\\Patient\\Models\\Patient'],
            'clinic_staff' => ['App\\Models\\ClinicStaff', 'Modules\\Clinic\\Models\\ClinicStaff'],
        ];
        foreach ($owners as $table => $types) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            DB::table('device_tokens')->whereNull('clinic_id')->whereIn('tokenable_type', $types)
                ->select(['id', 'tokenable_id'])->orderBy('id')
                ->chunkById(500, function ($tokens) use ($table): void {
                    $clinics = DB::table($table)->whereIn('id', $tokens->pluck('tokenable_id')->unique()->all())->pluck('clinic_id', 'id');
                    foreach ($tokens as $token) {
                        $clinicId = $clinics[$token->tokenable_id] ?? null;
                        if ($clinicId) {
                            DB::table('device_tokens')->where('id', $token->id)->update(['clinic_id' => $clinicId]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('device_tokens') && Schema::hasColumn('device_tokens', 'clinic_id')) {
            Schema::table('device_tokens', function (Blueprint $table) {
                $table->dropIndex('device_tokens_clinic_index');
                $table->dropColumn('clinic_id');
            });
        }
    }
};
