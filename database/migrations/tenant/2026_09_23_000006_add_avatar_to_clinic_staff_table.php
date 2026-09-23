<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تعديل جدول: clinic_staff
 * إضافة حقل الصورة الشخصية: avatar
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إضافة حقل الصورة الشخصية لطاقم العيادة.
     */
    public function up(): void
    {
        if (Schema::hasTable('clinic_staff')) {
            Schema::table('clinic_staff', function (Blueprint $table) {
                if (!Schema::hasColumn('clinic_staff', 'avatar')) {
                    $table->string('avatar')->nullable()->after('bio');
                }
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف حقل الصورة الشخصية.
     */
    public function down(): void
    {
        if (Schema::hasTable('clinic_staff')) {
            Schema::table('clinic_staff', function (Blueprint $table) {
                if (Schema::hasColumn('clinic_staff', 'avatar')) {
                    $table->dropColumn('avatar');
                }
            });
        }
    }
};
