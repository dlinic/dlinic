<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments') && !Schema::hasColumn('appointments', 'consultation_type')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->string('consultation_type', 30)->default('in_clinic')->after('service_id');
            });
        }

        if (!Schema::hasTable('video_calls')) {
            return;
        }

        // Older installations had only the room shell. Add the fields required by
        // appointment-bound authorization without recreating or dropping the table.
        $legacyColumns = [
            'clinic_id' => static fn (Blueprint $table) => $table->unsignedBigInteger('clinic_id')->nullable(),
            'clinic_staff_id' => static fn (Blueprint $table) => $table->unsignedBigInteger('clinic_staff_id')->nullable(),
            'patient_id' => static fn (Blueprint $table) => $table->unsignedBigInteger('patient_id')->nullable(),
            'patient_name' => static fn (Blueprint $table) => $table->string('patient_name')->nullable(),
            'patient_phone' => static fn (Blueprint $table) => $table->string('patient_phone')->nullable(),
            'booked_by_type' => static fn (Blueprint $table) => $table->string('booked_by_type', 30)->default('patient'),
            'booked_by_id' => static fn (Blueprint $table) => $table->unsignedBigInteger('booked_by_id')->nullable(),
            'call_date' => static fn (Blueprint $table) => $table->date('call_date')->nullable(),
            'start_time' => static fn (Blueprint $table) => $table->time('start_time')->nullable(),
            'end_time' => static fn (Blueprint $table) => $table->time('end_time')->nullable(),
            'call_token' => static fn (Blueprint $table) => $table->string('call_token', 64)->nullable(),
            'call_status' => static fn (Blueprint $table) => $table->string('call_status', 30)->default('pending_approval'),
            'payment_status' => static fn (Blueprint $table) => $table->string('payment_status', 30)->default('unpaid'),
            'refund_status' => static fn (Blueprint $table) => $table->string('refund_status', 30)->default('none'),
            'payment_deadline_at' => static fn (Blueprint $table) => $table->timestamp('payment_deadline_at')->nullable(),
            'payment_reference' => static fn (Blueprint $table) => $table->string('payment_reference')->nullable(),
            'paid_amount' => static fn (Blueprint $table) => $table->decimal('paid_amount', 10, 2)->default(0),
            'rejection_reason' => static fn (Blueprint $table) => $table->text('rejection_reason')->nullable(),
            'cancellation_reason' => static fn (Blueprint $table) => $table->text('cancellation_reason')->nullable(),
            'rescheduled_to_date' => static fn (Blueprint $table) => $table->date('rescheduled_to_date')->nullable(),
            'rescheduled_to_start_time' => static fn (Blueprint $table) => $table->time('rescheduled_to_start_time')->nullable(),
            'rescheduled_to_end_time' => static fn (Blueprint $table) => $table->time('rescheduled_to_end_time')->nullable(),
            'rescheduled_by' => static fn (Blueprint $table) => $table->string('rescheduled_by', 30)->nullable(),
            'access_expires_at' => static fn (Blueprint $table) => $table->timestamp('access_expires_at')->nullable(),
        ];

        foreach ($legacyColumns as $column => $definition) {
            if (!Schema::hasColumn('video_calls', $column)) {
                Schema::table('video_calls', $definition);
            }
        }

        $hasIndex = collect(Schema::getIndexes('video_calls'))
            ->contains(static fn (array $index): bool => ($index['name'] ?? null) === 'video_calls_clinic_appointment_idx');
        if (Schema::hasColumn('video_calls', 'clinic_id')
            && Schema::hasColumn('video_calls', 'appointment_id')
            && !$hasIndex) {
            Schema::table('video_calls', function (Blueprint $table): void {
                $table->index(['clinic_id', 'appointment_id'], 'video_calls_clinic_appointment_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('video_calls')) {
            $hasIndex = collect(Schema::getIndexes('video_calls'))
                ->contains(static fn (array $index): bool => ($index['name'] ?? null) === 'video_calls_clinic_appointment_idx');
            if ($hasIndex) {
                Schema::table('video_calls', function (Blueprint $table): void {
                    $table->dropIndex('video_calls_clinic_appointment_idx');
                });
            }
        }

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'consultation_type')) {
            Schema::table('appointments', function (Blueprint $table): void {
                $table->dropColumn('consultation_type');
            });
        }
    }
};
