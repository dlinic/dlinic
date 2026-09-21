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
        if (!Schema::hasTable('clinic_policies')) {
            Schema::create('clinic_policies', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable()->index();
                $table->string('type', 50); // 'terms', 'privacy'
                $table->string('title')->nullable();
                $table->longText('content');
                $table->unsignedBigInteger('updated_by_staff_id')->nullable()->index();
                $table->timestamps();

                $table->unique(['clinic_id', 'type'], 'clinic_policies_clinic_type_unique');
                $table->index(['clinic_id', 'type']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinic_policies');
    }
};
