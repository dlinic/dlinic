<?php

namespace App\Http\Controllers;

use App\Services\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * GET /health: 200 when everything the site needs works, 503 when something is down,
 * for an uptime monitor. Anyone sees only "ok"/"fail"; the per-check detail needs the
 * X-Health-Token header matching HEALTH_TOKEN in .env.
 */
class HealthCheckController extends Controller
{
    public const SCHEDULER_HEARTBEAT_KEY = 'health:scheduler-heartbeat';

    /** Oldest waiting job (seconds) before the queue counts as stuck. */
    private const QUEUE_STUCK_AFTER = 600;

    public function __invoke(Request $request): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn () => DB::connection('mysql')->select('select 1')),
            'clinic_database' => $this->check(fn () => DB::connection('tenant')->select('select 1')),
            'cache' => $this->check(function () {
                // A random value read back as written (Redis returns numbers as text).
                // Its own key per check: two checks at the same moment must not read each other's value.
                $value = bin2hex(random_bytes(8));
                $key = 'health:probe:'.$value;
                Cache::put($key, $value, 60);

                $ok = Cache::get($key) === $value;
                Cache::forget($key);

                return $ok;
            }),
            'scheduler' => $this->check(function () {
                $beat = (int) Cache::get(self::SCHEDULER_HEARTBEAT_KEY, 0);

                return $beat > 0 && now()->timestamp - $beat < 180;
            }),
            'queue' => $this->check(function () {
                if (config('queue.default') !== 'database') {
                    return true;
                }
                $oldest = DB::connection(config('queue.connections.database.connection'))
                    ->table(config('queue.connections.database.table', 'jobs'))
                    ->whereNull('reserved_at')
                    ->min('available_at');

                return $oldest === null || now()->timestamp - (int) $oldest < self::QUEUE_STUCK_AFTER;
            }),
            'disk' => $this->check(fn () => (@disk_free_space(base_path()) ?: 0) > 1024 * 1024 * 1024),
        ];

        $healthy = ! in_array(false, $checks, true);
        $payload = ['status' => $healthy ? 'ok' : 'fail'];

        $token = (string) config('app.health_token', '');
        if ($token !== '' && hash_equals($token, (string) $request->header('X-Health-Token', ''))) {
            $payload['checks'] = $checks;
            $payload['failed_jobs_24h'] = rescue(fn () => DB::connection(config('queue.failed.database'))->table(config('queue.failed.table', 'failed_jobs'))->where('failed_at', '>=', now()->subDay())->count(), null, false);
            $payload['time'] = now()->toIso8601String();
        }

        return response()->json($payload, $healthy ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }

    private function check(callable $probe): bool
    {
        try {
            return (bool) ($probe() ?? true) !== false;
        } catch (\Throwable) {
            return false;
        }
    }
}
