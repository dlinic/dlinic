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
        $connections = [config('tenancy.central_connection', 'central')];

        foreach ($connections as $connection) {
            try {
                if (!Schema::connection($connection)->hasTable('in_app_banners')) {
                    Schema::connection($connection)->create('in_app_banners', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('title');
                        $table->string('title_en')->nullable(); // English title
                        $table->string('subtitle')->nullable();
                        $table->string('subtitle_en')->nullable(); // English subtitle
                        $table->string('badge_text')->nullable();
                        $table->string('badge_text_en')->nullable(); // English badge text
                        $table->string('image_path')->nullable();
                        $table->string('link_type', 50)->default('none'); // 'none', 'route', 'url', 'doctor', 'service'
                        $table->string('link_action')->nullable();
                        $table->string('background_color', 30)->default('#10b981');
                        $table->integer('display_order')->default(0);
                        $table->boolean('is_active')->default(true);
                        $table->timestamp('start_date')->nullable();
                        $table->timestamp('end_date')->nullable();
                        $table->timestamps();

                        $table->index(['is_active', 'display_order']);
                    });
                }
            } catch (\Throwable $e) {
                // Ignore connection errors if already handled
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connections = [config('tenancy.central_connection', 'central')];

        foreach ($connections as $connection) {
            try {
                Schema::connection($connection)->dropIfExists('in_app_banners');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
