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
                if (!Schema::connection($connection)->hasTable('push_notification_templates')) {
                    Schema::connection($connection)->create('push_notification_templates', function (Blueprint $table) {
                        $table->id();
                        $table->string('trigger_key')->unique();
                        $table->string('name');
                        $table->string('name_en')->nullable(); // English name
                        $table->string('title_template');
                        $table->string('title_template_en')->nullable(); // English title template
                        $table->text('body_template');
                        $table->text('body_template_en')->nullable(); // English body template
                        $table->string('target_audience', 50)->default('patient'); // patient, doctor, all
                        $table->string('variables_hint')->nullable();
                        $table->boolean('is_active')->default(true);
                        $table->timestamps();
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
                Schema::connection($connection)->dropIfExists('push_notification_templates');
            } catch (\Throwable $e) {
                // Ignore
            }
        }
    }
};
