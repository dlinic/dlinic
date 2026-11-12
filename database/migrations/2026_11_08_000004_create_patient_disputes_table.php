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
                // patient_disputes table
                if (!Schema::connection($connection)->hasTable('patient_disputes')) {
                    Schema::connection($connection)->create('patient_disputes', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('patient_id')->index();
                        $table->unsignedBigInteger('clinic_id')->index();
                        $table->unsignedBigInteger('appointment_id')->nullable()->index();
                        $table->string('dispute_type')->default('medical_service'); // medical_service, refund, delay, behavior, other
                        $table->string('subject');
                        $table->text('description');
                        $table->string('status')->default('open')->index(); // open, under_review, resolved, rejected
                        $table->string('priority')->default('medium'); // low, medium, high, urgent
                        $table->text('admin_notes')->nullable();
                        $table->timestamp('resolved_at')->nullable();
                        $table->unsignedBigInteger('resolved_by')->nullable()->index();
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors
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
                Schema::connection($connection)->dropIfExists('patient_disputes');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
