<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->create('platform_broadcast_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_broadcast_id')->constrained('platform_broadcasts')->cascadeOnDelete();
            $table->string('token_hash', 64);
            $table->text('encrypted_token');
            $table->string('batch_id', 64);
            $table->string('status', 20)->default('pending');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
            $table->unique(['platform_broadcast_id', 'token_hash'], 'broadcast_delivery_recipient_unique');
            $table->index(['platform_broadcast_id', 'batch_id', 'status'], 'broadcast_delivery_batch_status');
        });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'central'))->dropIfExists('platform_broadcast_deliveries');
    }
};
