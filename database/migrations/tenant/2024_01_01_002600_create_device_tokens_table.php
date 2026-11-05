<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: device_tokens
 * الوصف: توكنات الأجهزة لإرسال الإشعارات (Polymorphic بين المرضى والطاقم)
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        if (!Schema::hasTable('device_tokens')) {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->string('tokenable_type'); // نوع صاحب التوكن (Patient أو ClinicStaff)
            $table->unsignedBigInteger('tokenable_id'); // معرف صاحب التوكن
            $table->string('token')->unique(); // توكن الجهاز (Firebase Cloud Messaging)
            $table->enum('platform', ['android', 'ios'])->nullable(); // نوع نظام تشغيل الجهاز
            $table->timestamps(); // تاريخ الإنشاء والتحديث
            $table->index(['tokenable_type', 'tokenable_id']); // فهرسة للبحث السريع حسب صاحب التوكن
        });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
