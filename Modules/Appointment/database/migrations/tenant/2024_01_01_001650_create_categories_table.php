<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول: categories
 * الوصف: تصنيفات الخدمات الطبية الخاصة بالعيادة
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إنشاء جدول التصنيفات.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable();
            $table->string('name');
            $table->string('name_en')->nullable(); // English name
            $table->timestamps();

            // فهرس العيادة لدعم تعدد المستأجرين (Multi-Tenancy)
            $table->index('clinic_id');
        });
    }

    /**
     * التراجع عن الـ Migration — حذف جدول التصنيفات.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
