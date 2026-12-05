<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: chat_conversations
 * الوصف: محادثات الشات بين العيادة والمريض
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->unsignedBigInteger('clinic_id')->nullable()->index(); // معرف العيادة
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete(); // معرف المريض
            $table->foreignId('clinic_staff_id')->nullable()->constrained('clinic_staff')->nullOnDelete(); // آخر موظف تعامل مع المحادثة
            $table->timestamp('last_message_at')->nullable(); // وقت آخر رسالة في المحادثة (لترتيب القائمة)
            $table->index(['clinic_id', 'last_message_at'], 'chat_conversations_clinic_last_message_idx'); // ترتيب صندوق الوارد لكل عيادة
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_conversations');
    }
};
