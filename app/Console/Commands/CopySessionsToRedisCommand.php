<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Moving sessions from the database to Redis without signing anyone out: copies each
 * live database session into Redis (as the Redis session driver stores it), skipping
 * any session Redis already has. Run before and right after switching SESSION_DRIVER.
 */
class CopySessionsToRedisCommand extends Command
{
    protected $signature = 'sessions:copy-to-redis';

    protected $description = 'Copy live database sessions into Redis (keeps users signed in)';

    public function handle(): int
    {
        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $table = (string) config('session.table', 'sessions');
        $dbConnection = 'central';
        if (! config("database.connections.{$dbConnection}")) {
            $dbConnection = (string) config('database.default');
        }

        // The Redis session handler, built exactly as the app will use it.
        $handler = app('session')->driver('redis')->getHandler();
        if (method_exists($handler, 'getCache')) {
            // Database sessions name a database connection; Redis sessions use the default Redis one.
            $redisConnection = (string) config('session.connection');
            $handler->getCache()->getStore()->setConnection(config("database.redis.{$redisConnection}") ? $redisConnection : 'default');
        }

        $copied = 0;
        $skipped = 0;
        DB::connection($dbConnection)->table($table)
            ->where('last_activity', '>=', now()->subMinutes($lifetimeMinutes)->timestamp)
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($handler, &$copied, &$skipped) {
                foreach ($rows as $row) {
                    if ($handler->read($row->id) !== '') {
                        $skipped++;

                        continue;
                    }
                    $data = base64_decode((string) $row->payload, true);
                    if ($data === false) {
                        continue;
                    }
                    $handler->write($row->id, $data);
                    $copied++;
                }
            });

        $this->info("Sessions copied: {$copied}, already in Redis: {$skipped}");

        return self::SUCCESS;
    }
}
