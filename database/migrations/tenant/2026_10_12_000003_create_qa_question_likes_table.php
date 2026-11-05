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
        if (!Schema::hasTable('qa_question_likes')) {
        Schema::create('qa_question_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->unsignedBigInteger('question_id')->index();
            $table->unsignedBigInteger('patient_id')->nullable()->index();
            $table->string('device_uuid', 64)->nullable()->index();
            $table->timestamps();

            $table->foreign('question_id')->references('id')->on('qa_questions')->cascadeOnDelete();
            $table->index(['clinic_id', 'question_id']);
            $table->index(['question_id', 'patient_id']);
            $table->index(['question_id', 'device_uuid']);
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qa_question_likes');
    }
};
