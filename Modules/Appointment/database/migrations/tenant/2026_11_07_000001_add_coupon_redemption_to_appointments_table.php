<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointments')) return;
        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'coupon_id')) $table->unsignedBigInteger('coupon_id')->nullable()->index();
            if (! Schema::hasColumn('appointments', 'coupon_code')) $table->string('coupon_code', 50)->nullable();
            if (! Schema::hasColumn('appointments', 'coupon_discount')) $table->decimal('coupon_discount', 10, 2)->default(0);
            if (! Schema::hasColumn('appointments', 'coupon_used_at')) $table->timestamp('coupon_used_at')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('appointments')) return;
        Schema::table('appointments', function (Blueprint $table) {
            foreach (['coupon_id', 'coupon_code', 'coupon_discount', 'coupon_used_at'] as $column) {
                if (Schema::hasColumn('appointments', $column)) $table->dropColumn($column);
            }
        });
    }
};
