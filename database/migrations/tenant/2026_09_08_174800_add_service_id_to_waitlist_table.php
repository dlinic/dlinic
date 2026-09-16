<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل الـ Migration — إضافة service_id لجدول waitlist
     */
    public function up(): void
    {
        Schema::table('waitlist', function (Blueprint $table) {
            $table->foreignId('service_id')
                ->nullable()
                ->after('patient_id')
                ->constrained('services')
                ->nullOnDelete();
        });
    }

    /**
     * التراجع عن الـ Migration
     */
    public function down(): void
    {
        Schema::table('waitlist', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->dropColumn('service_id');
        });
    }
};
