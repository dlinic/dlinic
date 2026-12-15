<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chat messages carry their clinic, like the other clinic tables: a message can be scoped,
 * counted or cleaned up per clinic without joining its conversation. Filled from the
 * conversation for existing rows, and by ChatMessage itself for new ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chat_messages') || Schema::hasColumn('chat_messages', 'clinic_id')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('clinic_id')->nullable()->after('id');
            $table->index(['clinic_id', 'created_at'], 'chat_messages_clinic_created_index');
        });

        if (Schema::hasTable('chat_conversations')) {
            DB::table('chat_conversations')->select(['id', 'clinic_id'])->orderBy('id')
                ->chunkById(500, function ($conversations): void {
                    foreach ($conversations->groupBy('clinic_id') as $clinicId => $rows) {
                        DB::table('chat_messages')->whereNull('clinic_id')
                            ->whereIn('chat_conversation_id', $rows->pluck('id')->all())
                            ->update(['clinic_id' => $clinicId ?: null]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chat_messages') && Schema::hasColumn('chat_messages', 'clinic_id')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropIndex('chat_messages_clinic_created_index');
                $table->dropColumn('clinic_id');
            });
        }
    }
};
