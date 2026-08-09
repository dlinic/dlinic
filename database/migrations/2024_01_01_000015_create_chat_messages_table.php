<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id(); // رقم الرسالة التلقائي
            $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete(); // المحادثة اللي الرسالة دي جواها
            $table->enum('sender_type', ['staff', 'patient']); // مين بعت الرسالة: الطاقم ولا المريض
            $table->unsignedBigInteger('sender_id'); // رقم اللي بعت الرسالة (staff_id أو patient_id حسب النوع فوق)
            $table->text('message')->nullable(); // نص الرسالة
            $table->string('attachment_path')->nullable(); // مرفق لو في (صورة مثلاً)
            $table->timestamp('read_at')->nullable(); // وقت قراءة الرسالة (لو لسه مقروش، بتفضل null)
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
