<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('personal_access_tokens')) {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tokenable_type'); // نوع صاحب التوكن (ClinicStaff أو Patient - Polymorphic)
            $table->unsignedBigInteger('tokenable_id'); // معرف صاحب التوكن
            $table->string('name'); // اسم التوكن (مثال: staff-app أو patient-app)
            $table->string('token', 64)->unique(); // التوكن نفسه (مُشفّر Hash، فريد)
            $table->text('abilities')->nullable(); // الصلاحيات المرتبطة بالتوكن (guard:staff / guard:patient)
            $table->timestamp('last_used_at')->nullable(); // تاريخ آخر استخدام فعلي للتوكن
            $table->timestamp('expires_at')->nullable(); // تاريخ انتهاء صلاحية التوكن (إن وُجد)
            $table->timestamps(); // تاريخ الإنشاء والتحديث

            $table->index(['tokenable_type', 'tokenable_id']); // فهرسة للبحث السريع حسب صاحب التوكن
        });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
