<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id(); // رقم المحادثة التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // المحادثة دي في أنهي عيادة
            $table->foreignId('staff_id')->constrained('clinic_staff')->cascadeOnDelete(); // الطرف التاني هو الدكتور/السكرتيرة دي
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // المريض في المحادثة
            $table->timestamp('last_message_at')->nullable(); // وقت آخر رسالة (لترتيب المحادثات)
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_conversations');
    }
};
