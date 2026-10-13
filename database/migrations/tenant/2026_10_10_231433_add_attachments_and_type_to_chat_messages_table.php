<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إضافة حقول المرفقات والتسجيلات الصوتية لجدول الرسائل.
     */
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('chat_messages', 'type')) {
                // نوع الرسالة: نص، تسجيل صوتي، أو ملف مرفق (الافتراضي نص)
                $table->string('type', 20)->default('text')->after('sender_id');
            }

            // تعديل حقل نص الرسالة ليصبح nullable لدعم الرسائل التي تحتوي على مرفق أو فويس فقط
            $table->text('message')->nullable()->change();

            if (! Schema::hasColumn('chat_messages', 'attachment_path')) {
                // مسار تخزين الملف المرفق أو التسجيل الصوتي
                $table->string('attachment_path')->nullable()->after('message');
            }

            if (! Schema::hasColumn('chat_messages', 'file_name')) {
                // الاسم الأصلي للملف (مثل Lab_Lipid_Profile.pdf)
                $table->string('file_name')->nullable()->after('attachment_path');
            }

            if (! Schema::hasColumn('chat_messages', 'file_size')) {
                // حجم الملف بصيغة نصية مقروءة (مثل 2.4 MB) أو بالبايت
                $table->string('file_size', 50)->nullable()->after('file_name');
            }

            if (! Schema::hasColumn('chat_messages', 'duration')) {
                // مدة التسجيل الصوتي بالثواني (مثال: 14 ثانية)
                $table->unsignedInteger('duration')->nullable()->after('file_size');
            }
        });
    }

    /**
     * التراجع عن الـ Migration.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn(['type', 'attachment_path', 'file_name', 'file_size', 'duration']);
            $table->text('message')->nullable(false)->change();
        });
    }
};
