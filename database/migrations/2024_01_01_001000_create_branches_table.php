<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: branches
 * الوصف: فروع العيادات
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); // المعرف الفريد
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // معرف العيادة
            $table->string('name'); // اسم الفرع
            $table->string('phone')->nullable(); // رقم هاتف الفرع
            $table->text('address'); // العنوان التفصيلي
            $table->string('google_maps_url')->nullable(); // رابط الموقع على خرائط جوجل
            $table->decimal('latitude', 10, 7)->nullable(); // خط العرض
            $table->decimal('longitude', 10, 7)->nullable(); // خط الطول
            $table->enum('status', ['active', 'inactive'])->default('active'); // حالة الفرع
            $table->timestamps(); // تاريخ الإنشاء والتحديث
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
