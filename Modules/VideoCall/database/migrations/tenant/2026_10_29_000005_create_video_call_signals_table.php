<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('video_call_signals')) {
            return;
        }

        Schema::create('video_call_signals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->foreignId('video_call_id')->constrained('video_calls')->cascadeOnDelete();
            $table->string('sender_type', 20);
            $table->unsignedBigInteger('sender_id');
            $table->string('type', 30);
            $table->json('payload');
            $table->timestamps();

            $table->index(['clinic_id', 'video_call_id', 'id'], 'video_call_signals_poll_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_call_signals');
    }
};
