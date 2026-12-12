<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nothing in a chat is ever deleted: the patient can only clear it from their own view
     * (messages up to patient_cleared_message_id stay hidden from them), and the clinic can only
     * archive it (it comes back by itself when the patient writes again).
     */
    public function up(): void
    {
        if (! Schema::hasTable('chat_conversations')) {
            return;
        }

        Schema::table('chat_conversations', function (Blueprint $table): void {
            if (! Schema::hasColumn('chat_conversations', 'patient_cleared_message_id')) {
                $table->unsignedBigInteger('patient_cleared_message_id')->nullable()->after('last_message_at');
            }
            if (! Schema::hasColumn('chat_conversations', 'patient_cleared_at')) {
                $table->timestamp('patient_cleared_at')->nullable()->after('patient_cleared_message_id');
            }
            if (! Schema::hasColumn('chat_conversations', 'clinic_archived_at')) {
                $table->timestamp('clinic_archived_at')->nullable()->after('patient_cleared_at');
            }
            if (! Schema::hasColumn('chat_conversations', 'clinic_archived_by')) {
                $table->unsignedBigInteger('clinic_archived_by')->nullable()->after('clinic_archived_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('chat_conversations')) {
            return;
        }

        Schema::table('chat_conversations', function (Blueprint $table): void {
            foreach (['clinic_archived_by', 'clinic_archived_at', 'patient_cleared_at', 'patient_cleared_message_id'] as $column) {
                if (Schema::hasColumn('chat_conversations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
