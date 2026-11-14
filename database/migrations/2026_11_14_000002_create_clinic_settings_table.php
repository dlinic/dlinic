<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clinic_settings')) {
            Schema::create('clinic_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->string('key', 100);
                $table->longText('value')->nullable();
                $table->timestamps();
                $table->unique(['clinic_id', 'key']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_settings');
    }
};
