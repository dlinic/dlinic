<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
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

        $multiDatabase = (bool) config('tenancy.multi_database', true)
            && config('database.default') !== 'sqlite'
            && ! app()->runningUnitTests();

        if (! $multiDatabase) {
            if (Schema::hasTable('chat_messages')) {
                $res = $chatService->purgeExpiredAttachments();
                $totalPurged += $res['purged'];
                $totalFailed += $res['failed'];
                $totalProcessed += $res['total'];
            }
        } else {
            try {
                $clinics = Clinic::query()->get();
                foreach ($clinics as $clinic) {
                    try {
                        $tenantManager->switchDatabase($clinic->getDatabaseName());
                        $tenantManager->setTenant($clinic);

                        if (! Schema::connection('tenant')->hasTable('chat_messages')) {
                            continue;
                        }

                        $res = $chatService->purgeExpiredAttachments();
                        $totalPurged += $res['purged'];
                        $totalFailed += $res['failed'];
                        $totalProcessed += $res['total'];
                    } catch (\Throwable $e) {
                        $totalFailed++;
                        $this->warn("Clinic {$clinic->id}: ".$e->getMessage());
                    }
                }
            } finally {
                $tenantManager->enableCentralBypass();
            }
        }

        $this->info("Purged {$totalPurged} of {$totalProcessed} expired chat attachments (failed: {$totalFailed}).");

        return self::SUCCESS;
    }
}
