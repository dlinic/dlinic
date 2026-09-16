<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: chat_messages
 * الوصف: رسائل الشات داخل كل محادثة
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('chat_conversation_id')->constrained()->cascadeOnDelete(); // معرف المحادثة
            $table->enum('sender_type', ['patient', 'staff']); // نوع المرسل (مريض أو موظف عيادة)
            $table->unsignedBigInteger('sender_id'); // معرف المرسل (patient_id أو clinic_staff_id حسب sender_type)
            $table->text('message'); // نص الرسالة
            $table->boolean('is_read')->default(false); // هل تمت قراءة الرسالة
            $table->timestamp('read_at')->nullable(); // وقت قراءة الرسالة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
