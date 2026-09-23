<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تعديل جدول: clinic_staff
 * إضافة حقول الملف المهني للطبيب: title, specialty, experience_years, featured_certificate, bio
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إضافة الحقول الجديدة لطاقم العيادة (الأطباء).
     */
    public function up(): void
    {
        if (Schema::hasTable('clinic_staff')) {
            Schema::table('clinic_staff', function (Blueprint $table) {
                if (!Schema::hasColumn('clinic_staff', 'title')) {
                    $table->string('title')->nullable()->after('name');
                }

                if (!Schema::hasColumn('clinic_staff', 'specialty')) {
                    $table->string('specialty')->nullable()->after('title');
                }

                if (!Schema::hasColumn('clinic_staff', 'experience_years')) {
                    $table->unsignedSmallInteger('experience_years')->nullable()->after('specialty');
                }

                if (!Schema::hasColumn('clinic_staff', 'featured_certificate')) {
                    $table->string('featured_certificate')->nullable()->after('experience_years');
                }

                if (!Schema::hasColumn('clinic_staff', 'bio')) {
                    $table->text('bio')->nullable()->after('featured_certificate');
                }
            });
        }
    }

    /**
     * التراجع عن الـ Migration — حذف الحقول المضافة.
     */
    public function down(): void
    {
        if (Schema::hasTable('clinic_staff')) {
            Schema::table('clinic_staff', function (Blueprint $table) {
                $columns = ['bio', 'featured_certificate', 'experience_years', 'specialty', 'title'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('clinic_staff', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
