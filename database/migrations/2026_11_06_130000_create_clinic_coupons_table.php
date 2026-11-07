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
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $conn) {
            try {
                if (!Schema::connection($conn)->hasTable('clinic_coupons')) {
                    Schema::connection($conn)->create('clinic_coupons', function (Blueprint $table) {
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
            } catch (\Throwable $e) {
                // Ignore connection exceptions during multi-database discovery
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
            config('tenancy.tenant_connection'),
        ]));

        foreach ($connections as $conn) {
            try {
                Schema::connection($conn)->dropIfExists('clinic_coupons');
            } catch (\Throwable $e) {}
        }
    }
};
