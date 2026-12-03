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
        Schema::create('qa_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->unsignedBigInteger('doctor_id')->nullable()->index();
            $table->unsignedBigInteger('patient_id')->nullable()->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('question');
            $table->string('question_en')->nullable(); // English question
            $table->text('details')->nullable();
            $table->text('details_en')->nullable(); // English details
            $table->text('answer')->nullable();
            $table->text('answer_en')->nullable(); // English answer
            $table->text('doctor_note')->nullable();
            $table->text('doctor_note_en')->nullable(); // English doctor note
            $table->json('tags')->nullable();
            $table->json('tags_en')->nullable(); // English tags
            $table->string('status')->default('pending')->index(); // pending, answered, rejected
            $table->text('moderation_reason')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('is_anonymous')->default(true);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('shares_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('qa_categories')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qa_questions');
    }
};
