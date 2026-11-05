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
        if (!Schema::hasTable('chat_messages')) {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('chat_conversation_id')->constrained()->cascadeOnDelete(); // معرف المحادثة
            $table->enum('sender_type', ['patient', 'staff']); // نوع المرسل (مريض أو موظف عيادة)
            $table->unsignedBigInteger('sender_id'); // معرف المرسل (patient_id أو clinic_staff_id حسب sender_type)
            $table->string('type', 20)->default('text'); // نوع الرسالة: text أو voice أو attachment
            $table->text('message')->nullable(); // نص الرسالة
            $table->string('attachment_path')->nullable(); // مسار تخزين الملف المرفق أو التسجيل الصوتي
            $table->string('file_name')->nullable(); // الاسم الأصلي للملف
            $table->string('file_size', 50)->nullable(); // حجم الملف
            $table->unsignedInteger('duration')->nullable(); // مدة التسجيل الصوتي بالثواني
            $table->boolean('is_read')->default(false); // هل تمت قراءة الرسالة
            $table->timestamp('read_at')->nullable(); // وقت قراءة الرسالة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
