<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: services
 * الوصف: خدمات العيادة الطبية وأسعارها
 * ملاحظة: branch_id يقبل null؛ القيمة null تعني أن الخدمة سارية على مستوى جميع فروع العيادة.
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء الجدول.
     */
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('title');
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // فهارس لتحسين الأداء وسرعة الاستعلام
            $table->index('clinic_id');
            $table->index('branch_id');
            $table->index('is_active');
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الجدول.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
