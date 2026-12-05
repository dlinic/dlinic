<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Modules\Chat\Services\ChatService;

class DeleteExpiredChatAttachments extends Command
{
    protected $signature = 'chat-attachments:delete-expired';

    protected $description = 'Purge expired temporary chat attachments across R2 and local storage';

    public function handle(ChatService $chatService, TenantManager $tenantManager): int
    {
        $totalPurged = 0;
        $totalFailed = 0;
        $totalProcessed = 0;

        $report = $tenantManager->forEachDatabaseWithReport(function () use ($chatService, &$totalPurged, &$totalFailed, &$totalProcessed): void {
            if (! Schema::hasTable('chat_messages')) {
                return;
            }

            $res = $chatService->purgeExpiredAttachments();
            $totalPurged += $res['purged'];
            $totalFailed += $res['failed'];
            $totalProcessed += $res['total'];
        });

        foreach ($report['failed'] as $database => $error) {
            $totalFailed++;
            $this->warn("Database {$database}: {$error}");
        }

        $this->info("Purged {$totalPurged} of {$totalProcessed} expired chat attachments (failed: {$totalFailed}).");

        return self::SUCCESS;
    }
}
