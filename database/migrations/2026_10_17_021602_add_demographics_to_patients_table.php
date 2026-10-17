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
        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                if (! Schema::hasColumn('patients', 'birth_date')) {
                    $table->date('birth_date')->nullable()->after('email');
                }
                if (! Schema::hasColumn('patients', 'gender')) {
                    $table->enum('gender', ['male', 'female'])->nullable()->after('birth_date');
                }
                if (! Schema::hasColumn('patients', 'age')) {
                    $table->unsignedTinyInteger('age')->nullable()->after('gender');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('patients', 'age')) $columns[] = 'age';
                if (Schema::hasColumn('patients', 'gender')) $columns[] = 'gender';
                if (Schema::hasColumn('patients', 'birth_date')) $columns[] = 'birth_date';
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
