<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add ephemeral storage, recipient ACK purge tracking, and medical archive links to chat_messages.
     */
    public function up(): void
    {
        if (! Schema::hasTable('chat_messages')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('chat_messages', 'storage_disk')) {
                $table->string('storage_disk', 40)->nullable()->after('attachment_path');
            }
            if (! Schema::hasColumn('chat_messages', 'file_size_bytes')) {
                $table->unsignedBigInteger('file_size_bytes')->nullable()->after('file_size');
            }
            if (! Schema::hasColumn('chat_messages', 'downloaded_by_recipient_at')) {
                $table->timestamp('downloaded_by_recipient_at')->nullable()->after('read_at');
            }
            if (! Schema::hasColumn('chat_messages', 'attachment_purged_at')) {
                $table->timestamp('attachment_purged_at')->nullable()->index()->after('downloaded_by_recipient_at');
            }
            if (! Schema::hasColumn('chat_messages', 'attachment_expires_at')) {
                $table->timestamp('attachment_expires_at')->nullable()->index()->after('attachment_purged_at');
            }
            if (! Schema::hasColumn('chat_messages', 'saved_lab_report_id')) {
                $table->unsignedBigInteger('saved_lab_report_id')->nullable()->after('attachment_expires_at');
            }
            if (! Schema::hasColumn('chat_messages', 'saved_prescription_id')) {
                $table->unsignedBigInteger('saved_prescription_id')->nullable()->after('saved_lab_report_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('chat_messages')) {
            return;
        }

        Schema::table('chat_messages', function (Blueprint $table): void {
            foreach ([
                'saved_prescription_id',
                'saved_lab_report_id',
                'attachment_expires_at',
                'attachment_purged_at',
                'downloaded_by_recipient_at',
                'file_size_bytes',
                'storage_disk',
            ] as $col) {
                if (Schema::hasColumn('chat_messages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
