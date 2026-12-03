<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mobile_patient_notifications')) {
            return;
        }

        Schema::create('mobile_patient_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->unsignedBigInteger('patient_id')->index();
            if (Schema::hasTable('patients')) {
                $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            }
            $table->string('type', 40);
            $table->string('reference_type', 40)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('title', 180);
            $table->string('title_en', 180)->nullable(); // English title
            $table->text('message');
            $table->text('message_en')->nullable(); // English message
            $table->string('action_url')->nullable();
            $table->string('action_label', 80)->nullable();
            $table->string('action_label_en', 80)->nullable(); // English action label
            $table->string('icon', 40)->default('notifications');
            $table->string('color', 24)->default('primary');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['clinic_id', 'patient_id', 'created_at'], 'mpn_patient_created_idx');
            $table->index(['clinic_id', 'patient_id', 'read_at'], 'mpn_patient_read_idx');
            $table->index(['reference_type', 'reference_id'], 'mpn_reference_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_patient_notifications');
    }
};
