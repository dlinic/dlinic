<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online consultation set to go on past its time: for how many more minutes (when no booking follows).
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());
        if (! $schema->hasTable('clinic_video_settings') || $schema->hasColumn('clinic_video_settings', 'extension_minutes')) {
            return;
        }
        $schema->table('clinic_video_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('extension_minutes')->default(10);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        if ($schema->hasColumn('clinic_video_settings', 'extension_minutes')) {
            $schema->table('clinic_video_settings', function (Blueprint $table) {
                $table->dropColumn('extension_minutes');
            });
        }
    }
};
