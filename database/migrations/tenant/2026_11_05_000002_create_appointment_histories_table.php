<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointment_histories')) {
            return;
        }

        Schema::create('appointment_histories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->unsignedBigInteger('appointment_id')->index();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('actor_type', 120)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->text('reason')->nullable();
            $table->json('old_slot')->nullable();
            $table->json('new_slot')->nullable();
            $table->timestamps();
            $table->index(['appointment_id', 'created_at'], 'appointment_histories_timeline_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_histories');
    }
};
