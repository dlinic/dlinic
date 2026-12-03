<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: services
 * الوصف: خدمات العيادة الطبية وأسعارها وتفاصيلها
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
            $table->unsignedBigInteger('clinic_id')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('title');
            $table->string('title_en')->nullable(); // English title
            $table->decimal('price', 10, 2);
            $table->string('estimated_duration')->nullable();
            $table->string('estimated_duration_en')->nullable(); // English estimated duration
            $table->text('description')->nullable();
            $table->text('description_en')->nullable(); // English description
            $table->text('instructions')->nullable();
            $table->text('instructions_en')->nullable(); // English instructions
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // فهارس لتحسين الأداء وسرعة الاستعلام
            $table->index('clinic_id');
            $table->index('branch_id');
            $table->index('category_id');
            $table->index('is_active');
            $table->index(['clinic_id', 'is_active'], 'services_clinic_active_idx');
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
