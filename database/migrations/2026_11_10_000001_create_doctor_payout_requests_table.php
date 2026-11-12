<?php

declare(strict_types=1);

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

        foreach ($connections as $connection) {
            try {
                // Create doctor_payout_requests table
                if (!Schema::connection($connection)->hasTable('doctor_payout_requests')) {
                    Schema::connection($connection)->create('doctor_payout_requests', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->index();
                        $table->unsignedBigInteger('clinic_staff_id')->nullable()->index();
                        $table->decimal('requested_amount', 10, 2);
                        $table->string('payout_method', 50); // bank_transfer, mobile_wallet, instapay
                        $table->json('account_details')->nullable();
                        $table->string('status', 30)->default('pending')->index(); // pending, approved, completed, rejected, cancelled
                        $table->text('doctor_note')->nullable();
                        $table->text('admin_note')->nullable();
                        $table->string('transaction_reference', 100)->nullable();
                        $table->timestamp('processed_at')->nullable();
                        $table->unsignedBigInteger('processed_by')->nullable();
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
                // Log and continue gracefully across multi-database environments
                \Illuminate\Support\Facades\Log::warning("Doctor screens enhancement migration note on {$connection}: " . $e->getMessage());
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

        foreach ($connections as $connection) {
            try {
                if (Schema::connection($connection)->hasTable('doctor_payout_requests')) {
                    Schema::connection($connection)->dropIfExists('doctor_payout_requests');
                }

            } catch (\Throwable $e) {}
        }
    }
};
