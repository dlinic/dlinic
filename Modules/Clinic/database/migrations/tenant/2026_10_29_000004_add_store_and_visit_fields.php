<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                if (! Schema::hasColumn('appointments', 'consultation_type')) {
                    $table->string('consultation_type', 30)->default('in_clinic')->after('service_id');
                }
                if (! Schema::hasColumn('appointments', 'visit_address')) {
                    $table->text('visit_address')->nullable()->after('consultation_type');
                }
                if (! Schema::hasColumn('appointments', 'visit_latitude')) {
                    $table->decimal('visit_latitude', 10, 7)->nullable()->after('visit_address');
                }
                if (! Schema::hasColumn('appointments', 'visit_longitude')) {
                    $table->decimal('visit_longitude', 10, 7)->nullable()->after('visit_latitude');
                }
            });
        }

        if (Schema::hasTable('prescriptions')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                if (! Schema::hasColumn('prescriptions', 'is_refillable')) {
                    $table->boolean('is_refillable')->default(false)->after('notes');
                }
                if (! Schema::hasColumn('prescriptions', 'refills_allowed')) {
                    $table->unsignedTinyInteger('refills_allowed')->default(0)->after('is_refillable');
                }
                if (! Schema::hasColumn('prescriptions', 'refills_used')) {
                    $table->unsignedTinyInteger('refills_used')->default(0)->after('refills_allowed');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prescriptions')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                foreach (['refills_used', 'refills_allowed', 'is_refillable'] as $column) {
                    if (Schema::hasColumn('prescriptions', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                foreach (['visit_longitude', 'visit_latitude', 'visit_address', 'consultation_type'] as $column) {
                    if (Schema::hasColumn('appointments', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
