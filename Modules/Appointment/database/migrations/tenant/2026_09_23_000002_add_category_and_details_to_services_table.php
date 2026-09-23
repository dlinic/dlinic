<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تعديل جدول: services
 * إضافة: category_id, estimated_duration, description, instructions
 */
return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إضافة الحقول الجديدة لجدول الخدمات.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('branch_id')
                    ->constrained('categories')
                    ->nullOnDelete();
                $table->index('category_id');
            }

            if (!Schema::hasColumn('services', 'estimated_duration')) {
                $table->string('estimated_duration')->nullable()->after('price');
            }

            if (!Schema::hasColumn('services', 'description')) {
                $table->text('description')->nullable()->after('estimated_duration');
            }

            if (!Schema::hasColumn('services', 'instructions')) {
                $table->text('instructions')->nullable()->after('description');
            }
        });
    }

    /**
     * التراجع عن الـ Migration — حذف الحقول المضافة.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (Schema::hasColumn('services', 'category_id')) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            }

            if (Schema::hasColumn('services', 'estimated_duration')) {
                $table->dropColumn('estimated_duration');
            }

            if (Schema::hasColumn('services', 'description')) {
                $table->dropColumn('description');
            }

            if (Schema::hasColumn('services', 'instructions')) {
                $table->dropColumn('instructions');
            }
        });
    }
};
