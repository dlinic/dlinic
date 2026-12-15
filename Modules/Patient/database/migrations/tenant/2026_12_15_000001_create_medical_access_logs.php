<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Append-only record of who opened or downloaded a patient's medical data.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('medical_access_logs')) {
            return;
        }

        Schema::create('medical_access_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->string('action', 16);            // view | download
            $table->string('subject_type', 32);      // emr | prescription | lab_report | chat_attachment | family_file | medical_history
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('actor_type', 16)->nullable(); // staff | patient | admin
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('route', 120)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['clinic_id', 'patient_id', 'created_at'], 'medical_access_patient_idx');
            $table->index(['actor_type', 'actor_id', 'created_at'], 'medical_access_actor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_access_logs');
    }
};
