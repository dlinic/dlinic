<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->string('day_of_week', 20)->change();
            });

            // Convert existing numeric day values to day strings
            $map = [
                0 => 'sunday',
                1 => 'monday',
                2 => 'tuesday',
                3 => 'wednesday',
                4 => 'thursday',
                5 => 'friday',
                6 => 'saturday',
            ];

            foreach ($map as $num => $name) {
                DB::table('schedules')->where('day_of_week', (string)$num)->update(['day_of_week' => $name]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('schedules')) {
            $map = [
                'sunday'    => 0,
                'monday'    => 1,
                'tuesday'   => 2,
                'wednesday' => 3,
                'thursday'  => 4,
                'friday'    => 5,
                'saturday'  => 6,
            ];

            foreach ($map as $name => $num) {
                DB::table('schedules')->where('day_of_week', $name)->update(['day_of_week' => (string)$num]);
            }

            Schema::table('schedules', function (Blueprint $table) {
                $table->unsignedTinyInteger('day_of_week')->change();
            });
        }
    }
};
