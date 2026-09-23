<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clinic_appointment_settings')) {
            Schema::create('clinic_appointment_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->boolean('is_time_slot_enabled')->default(true);
                $table->timestamps();

                $table->unique('clinic_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_appointment_settings');
    }
};
