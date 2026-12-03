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
        if (! Schema::hasTable('clinic_coupons')) {
            Schema::create('clinic_coupons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->string('code', 50);
                $table->string('discount_type', 20)->default('fixed'); // 'percentage' or 'fixed'
                $table->decimal('discount_value', 10, 2)->default(0.00);
                $table->date('start_date')->nullable();
                $table->date('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamps();

                $table->unique(['clinic_id', 'code']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_coupons');
    }
};
