<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class RunMediaStorageCleanupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(
        public readonly string $scope = 'all',
    ) {
        $this->onQueue(\App\Support\Queues::BACKGROUND);
    }

    public function handle(): void
    {
        if (in_array($this->scope, ['chat', 'all'], true)) {
            Artisan::call('chat-attachments:delete-expired');
        }

        if (in_array($this->scope, ['stories', 'all'], true)) {
            Artisan::call('clinic-stories:delete-expired');
        }

        if (in_array($this->scope, ['videos', 'all'], true)) {
            Artisan::call('clinic-videos:delete-expired');
        }
    }
}
