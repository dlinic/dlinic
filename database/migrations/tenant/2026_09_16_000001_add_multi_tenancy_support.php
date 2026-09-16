<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add multi-tenancy support columns and indexes.
 *
 * 1. Add `is_central_tenant` to `clinics` to mark the platform-level hub clinic.
 * 2. Add `clinic_id` to `schedules` and `schedule_exceptions` for direct tenant scoping
 *    (these tables previously only linked to a clinic indirectly via branch→clinic).
 * 3. Add composite indexes on high-traffic tenant-scoped tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. clinics: mark central tenant (if table exists) ─────────
        if (Schema::hasTable('clinics')) {
            Schema::table('clinics', function (Blueprint $table) {
                $table->boolean('is_central_tenant')->default(false)->after('status');
                $table->index('is_central_tenant');
            });
        }

        // ── 2. schedules: add direct clinic_id ────────────────────────
        Schema::table('schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('clinic_id')->nullable()->after('id');
            $table->index(['clinic_id', 'branch_id']);
        });

        // ── 3. schedule_exceptions: add direct clinic_id ──────────────
        Schema::table('schedule_exceptions', function (Blueprint $table) {
            $table->unsignedBigInteger('clinic_id')->nullable()->after('id');
            $table->index(['clinic_id', 'date']);
        });

        // ── 4. payments: add direct clinic_id ─────────────────────────
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('clinic_id')->nullable()->after('id');
            $table->index(['clinic_id', 'status'], 'payments_clinic_status_idx');
        });

        // ── 5. Composite indexes on existing tenant-scoped tables ─────
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['clinic_id', 'status'], 'appointments_clinic_status_idx');
            $table->index(['clinic_id', 'appointment_date'], 'appointments_clinic_date_idx');
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->index(['clinic_id', 'phone'], 'patients_clinic_phone_idx');
        });

        Schema::table('clinic_staff', function (Blueprint $table) {
            $table->index(['clinic_id', 'staff_type'], 'clinic_staff_clinic_type_idx');
            $table->index(['clinic_id', 'is_active'], 'clinic_staff_clinic_active_idx');
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->index(['clinic_id', 'status'], 'branches_clinic_status_idx');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->index(['clinic_id', 'is_active'], 'services_clinic_active_idx');
        });

        Schema::table('waitlist', function (Blueprint $table) {
            $table->index(['clinic_id', 'status'], 'waitlist_clinic_status_idx');
        });
    }

    public function down(): void
    {
        // Remove composite indexes
        Schema::table('waitlist', function (Blueprint $table) {
            $table->dropIndex('waitlist_clinic_status_idx');
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('services_clinic_active_idx');
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropIndex('branches_clinic_status_idx');
        });
        Schema::table('clinic_staff', function (Blueprint $table) {
            $table->dropIndex('clinic_staff_clinic_active_idx');
            $table->dropIndex('clinic_staff_clinic_type_idx');
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex('patients_clinic_phone_idx');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_clinic_date_idx');
            $table->dropIndex('appointments_clinic_status_idx');
        });

        // Remove clinic_id from payments
        Schema::table('payments', function (Blueprint $table) {
            
            $table->dropColumn('clinic_id');
        });

        // Remove clinic_id from schedule_exceptions
        Schema::table('schedule_exceptions', function (Blueprint $table) {
            
            $table->dropColumn('clinic_id');
        });

        // Remove clinic_id from schedules
        Schema::table('schedules', function (Blueprint $table) {
            
            $table->dropColumn('clinic_id');
        });

        // Remove is_central_tenant from clinics (if table exists)
        if (Schema::hasTable('clinics')) {
            Schema::table('clinics', function (Blueprint $table) {
                $table->dropIndex(['is_central_tenant']);
                $table->dropColumn('is_central_tenant');
            });
        }
    }
};
