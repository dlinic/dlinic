<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); // رقم الفرع التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // الفرع ده تابع لأنهي عيادة
            $table->string('name'); // اسم الفرع (مثلاً: فرع المهندسين)
            $table->string('address')->nullable(); // عنوان الفرع بالتفصيل
            $table->string('phone')->nullable(); // رقم تليفون الفرع
            $table->decimal('lat', 10, 7)->nullable(); // خط العرض (لتحديد الموقع على الخريطة)
            $table->decimal('lng', 10, 7)->nullable(); // خط الطول (لتحديد الموقع على الخريطة)
            $table->string('google_maps_url')->nullable(); // رابط جوجل ماب الجاهز يترسل للمريض في الواتساب
            $table->json('working_hours')->nullable(); // ساعات العمل الأساسية للفرع (اختياري، ممكن تتحط في جدول schedules بدل كده)
            $table->boolean('is_active')->default(true); // الفرع شغال دلوقتي ولا مقفول
            $table->timestamps(); // تاريخ الإنشاء والتعديل
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
