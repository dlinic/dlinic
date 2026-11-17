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
        if (! Schema::hasTable('appointment_waitlists')) {
            Schema::create('appointment_waitlists', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->unsignedBigInteger('patient_id')->index();
                $table->unsignedBigInteger('doctor_id')->nullable()->index();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('service_id')->nullable()->index();
                $table->date('preferred_date')->index();
                $table->string('status', 30)->default('pending')->index(); // pending, notified, booked, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['clinic_id', 'status']);
                $table->index(['patient_id', 'status']);
                $table->index(['doctor_id', 'preferred_date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointment_waitlists');
    }
};
