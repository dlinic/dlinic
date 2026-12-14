<?php

use App\Support\PerformanceIndexMigration;

// Audit report (database section): indexes for queries that scanned the whole table.
return new class extends PerformanceIndexMigration
{
    protected function indexes(): array
    {
        return ['chat_messages' => [
            'perf_chat_messages_conv_created' => ['chat_conversation_id', 'created_at'],
            'perf_chat_messages_conv_unread' => ['chat_conversation_id', 'sender_type', 'is_read'],
        ]];
    }
};
