<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online consultation: how many days before it the patient may still move or cancel it,
 * and whether the call closes or goes on when its time is up.
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        if (! $schema->hasTable('clinic_video_settings') || $schema->hasColumn('clinic_video_settings', 'change_window_days')) {
            return;
        }
        $schema->table('clinic_video_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('change_window_days')->default(1)->after('payment_window_hours');
            // When the consultation time is up: 'continue' (the call goes on) or 'end' (it closes).
            $table->string('on_time_up', 20)->default('continue')->after('change_window_days');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        if ($schema->hasColumn('clinic_video_settings', 'change_window_days')) {
            $schema->table('clinic_video_settings', function (Blueprint $table) {
                $table->dropColumn(['change_window_days', 'on_time_up']);
            });
        }
    }
};
