<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_videos', function (Blueprint $table) {
            $table->id(); // رقم الفيديو التلقائي
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete(); // الفيديو ده بتاع أنهي عيادة
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // الفرع (اختياري)
            $table->foreignId('uploaded_by')->constrained('clinic_staff')->cascadeOnDelete(); // مين رفع الفيديو (دكتور أو سكرتيرة)
            $table->string('file_path'); // مكان تخزين الفيديو على السيرفر
            $table->integer('duration_seconds'); // مدة الفيديو بالثانية (أقصى حد 60 ثانية، بيتفحص في الكود)
            $table->timestamp('uploaded_at')->nullable(); // وقت الرفع
            $table->timestamp('expires_at')->nullable(); // وقت انتهاء الصلاحية (uploaded_at + 7 أيام) - بيتمسح تلقائي بعدها
            $table->timestamps(); // تاريخ الإنشاء والتعديل

            $table->index(['clinic_id', 'expires_at']); // فهرسة لتسريع البحث عن الفيديوهات المنتهية
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_videos');
    }
};
