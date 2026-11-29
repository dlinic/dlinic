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
        if (! Schema::hasTable('reviews')) {
            return;
        }

        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'is_published')) {
                $table->boolean('is_published')->default(true)->after('comment');
            }

            if (! Schema::hasColumn('reviews', 'moderation_note')) {
                $table->text('moderation_note')->nullable()->after('is_published');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('reviews')) {
            return;
        }

        Schema::table('reviews', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('reviews', 'is_published')) {
                $columnsToDrop[] = 'is_published';
            }
            if (Schema::hasColumn('reviews', 'moderation_note')) {
                $columnsToDrop[] = 'moderation_note';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
