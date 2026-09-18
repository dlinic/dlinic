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
        Schema::table('video_calls', function (Blueprint $table) {
            // Make appointment_id nullable since video call can exist independently
            if (Schema::hasColumn('video_calls', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->change();
            }

            if (!Schema::hasColumn('video_calls', 'clinic_id')) {
                $table->unsignedBigInteger('clinic_id')->nullable()->index()->after('id');
            }

            if (!Schema::hasColumn('video_calls', 'clinic_staff_id')) {
                $table->foreignId('clinic_staff_id')->nullable()->after('clinic_id')->constrained('clinic_staff')->nullOnDelete();
            }

            if (!Schema::hasColumn('video_calls', 'patient_id')) {
                $table->foreignId('patient_id')->nullable()->after('clinic_staff_id')->constrained('patients')->nullOnDelete();
            }

            if (!Schema::hasColumn('video_calls', 'patient_name')) {
                $table->string('patient_name')->nullable()->after('patient_id');
            }

            if (!Schema::hasColumn('video_calls', 'patient_phone')) {
                $table->string('patient_phone')->nullable()->after('patient_name');
            }

            if (!Schema::hasColumn('video_calls', 'booked_by_type')) {
                $table->enum('booked_by_type', ['patient', 'staff'])->default('patient')->after('patient_phone');
            }

            if (!Schema::hasColumn('video_calls', 'booked_by_id')) {
                $table->unsignedBigInteger('booked_by_id')->nullable()->after('booked_by_type');
            }

            if (!Schema::hasColumn('video_calls', 'call_date')) {
                $table->date('call_date')->nullable()->after('booked_by_id');
            }

            if (!Schema::hasColumn('video_calls', 'start_time')) {
                $table->time('start_time')->nullable()->after('call_date');
            }

            if (!Schema::hasColumn('video_calls', 'end_time')) {
                $table->time('end_time')->nullable()->after('start_time');
            }

            // WebRTC Room details
            if (!Schema::hasColumn('video_calls', 'call_token')) {
                $table->string('call_token', 64)->nullable()->unique()->after('room_id');
            }

            if (!Schema::hasColumn('video_calls', 'call_status')) {
                $table->string('call_status', 30)->default('pending_approval')->after('status');
            }

            if (!Schema::hasColumn('video_calls', 'payment_status')) {
                $table->enum('payment_status', ['unpaid', 'paid', 'refunded', 'failed'])->default('unpaid')->after('call_status');
            }

            if (!Schema::hasColumn('video_calls', 'refund_status')) {
                $table->enum('refund_status', ['none', 'pending', 'processed', 'failed'])->default('none')->after('payment_status');
            }

            if (!Schema::hasColumn('video_calls', 'payment_deadline_at')) {
                $table->timestamp('payment_deadline_at')->nullable()->after('refund_status');
            }

            if (!Schema::hasColumn('video_calls', 'payment_reference')) {
                $table->string('payment_reference')->nullable()->after('payment_deadline_at');
            }

            if (!Schema::hasColumn('video_calls', 'paid_amount')) {
                $table->decimal('paid_amount', 10, 2)->default(0.00)->after('payment_reference');
            }

            // Reasons & Reschedule
            if (!Schema::hasColumn('video_calls', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('paid_amount');
            }

            if (!Schema::hasColumn('video_calls', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('rejection_reason');
            }

            if (!Schema::hasColumn('video_calls', 'rescheduled_to_date')) {
                $table->date('rescheduled_to_date')->nullable()->after('cancellation_reason');
            }

            if (!Schema::hasColumn('video_calls', 'rescheduled_to_start_time')) {
                $table->time('rescheduled_to_start_time')->nullable()->after('rescheduled_to_date');
            }

            if (!Schema::hasColumn('video_calls', 'rescheduled_to_end_time')) {
                $table->time('rescheduled_to_end_time')->nullable()->after('rescheduled_to_start_time');
            }

            if (!Schema::hasColumn('video_calls', 'rescheduled_by')) {
                $table->enum('rescheduled_by', ['staff', 'patient'])->nullable()->after('rescheduled_to_end_time');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('video_calls', function (Blueprint $table) {
            if (Schema::hasColumn('video_calls', 'clinic_staff_id')) {
                $table->dropForeign(['clinic_staff_id']);
            }
            if (Schema::hasColumn('video_calls', 'patient_id')) {
                $table->dropForeign(['patient_id']);
            }

            $columnsToDrop = [
                'clinic_id',
                'clinic_staff_id',
                'patient_id',
                'patient_name',
                'patient_phone',
                'booked_by_type',
                'booked_by_id',
                'call_date',
                'start_time',
                'end_time',
                'call_token',
                'call_status',
                'payment_status',
                'refund_status',
                'payment_deadline_at',
                'payment_reference',
                'paid_amount',
                'rejection_reason',
                'cancellation_reason',
                'rescheduled_to_date',
                'rescheduled_to_start_time',
                'rescheduled_to_end_time',
                'rescheduled_by',
            ];

            $existing = array_filter($columnsToDrop, fn($col) => Schema::hasColumn('video_calls', $col));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
