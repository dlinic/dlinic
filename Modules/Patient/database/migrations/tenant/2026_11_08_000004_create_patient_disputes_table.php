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
        if (! Schema::hasTable('patient_disputes')) {
            Schema::create('patient_disputes', function (Blueprint $table) {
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_disputes');
    }
};
