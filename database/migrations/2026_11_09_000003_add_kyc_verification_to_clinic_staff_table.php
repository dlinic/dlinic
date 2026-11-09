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
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('clinic_staff')) {
                    Schema::connection($connection)->table('clinic_staff', function (Blueprint $table) use ($connection) {
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'medical_syndicate_number')) {
                            $table->string('medical_syndicate_number')->nullable()->after('specialty');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'syndicate_card_path')) {
                            $table->string('syndicate_card_path')->nullable()->after('medical_syndicate_number');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'medical_license_number')) {
                            $table->string('medical_license_number')->nullable()->after('syndicate_card_path');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'medical_license_path')) {
                            $table->string('medical_license_path')->nullable()->after('medical_license_number');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'facility_license_path')) {
                            $table->string('facility_license_path')->nullable()->after('medical_license_path');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'kyc_status')) {
                            $table->string('kyc_status', 30)->default('approved')->after('facility_license_path');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'kyc_notes')) {
                            $table->text('kyc_notes')->nullable()->after('kyc_status');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'kyc_verified_at')) {
                            $table->timestamp('kyc_verified_at')->nullable()->after('kyc_notes');
                        }
                        if (!Schema::connection($connection)->hasColumn('clinic_staff', 'kyc_verified_by')) {
                            $table->unsignedBigInteger('kyc_verified_by')->nullable()->after('kyc_verified_at');
                        }
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors if already handled
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('clinic_staff')) {
                    Schema::connection($connection)->table('clinic_staff', function (Blueprint $table) use ($connection) {
                        $cols = array_filter([
                            'medical_syndicate_number',
                            'syndicate_card_path',
                            'medical_license_number',
                            'medical_license_path',
                            'facility_license_path',
                            'kyc_status',
                            'kyc_notes',
                            'kyc_verified_at',
                            'kyc_verified_by',
                        ], function ($col) use ($connection) {
                            return Schema::connection($connection)->hasColumn('clinic_staff', $col);
                        });

                        if (!empty($cols)) {
                            $table->dropColumn($cols);
                        }
                    });
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
