<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Models\Clinic;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Serializes multi-step clinic operations without a lease expiring mid-operation. */
final class ClinicOperationLock
{
    private array $held = [];

    private int $requestDepth = 0;

    /** @var array<string, Closure> */
    private array $requestReleases = [];

    /** @var array<string, true> clinics whose freeze/pointer check passed while this request holds their lease */
    private array $verifiedWrites = [];

    /** Read requests take no lock; the first tenant write leases it through request completion. */
    public function runForRequest(callable $callback): mixed
    {
        $this->requestDepth++;
        try {
            return $callback();
        } finally {
            $this->requestDepth--;
            if ($this->requestDepth === 0) {
                $releases = array_reverse($this->requestReleases);
                $this->requestReleases = [];
                $this->verifiedWrites = [];
                foreach ($releases as $release) {
                    try {
                        $release();
                    } catch (\Throwable $exception) {
                        Log::warning('Unable to release a clinic request lock.', ['exception' => get_class($exception)]);
                    }
                }
            }
        }
    }

    public function holdForRequestWrite(int $clinicId): void
    {
        if ($this->requestDepth === 0) {
            return;
        }
        $key = $this->clinicKey($clinicId);
        if (! isset($this->requestReleases[$key])) {
            // An inner operation may finish before the surrounding transaction.
            // Transfer its lease to the request rather than releasing it early.
            $this->requestReleases[$key] = $this->held[$key] ?? $this->lease($key);
        }
    }

    /**
     * True when this request already holds the clinic's write lease and its freeze/pointer
     * check passed: a move or deletion needs the same lease, so nothing changed since.
     */
    public function writeAlreadyVerified(int $clinicId, string $connectionScope): bool
    {
        return $this->requestDepth > 0
            && isset($this->verifiedWrites[$this->clinicKey($clinicId).'|'.$connectionScope]);
    }

    public function markWriteVerified(int $clinicId, string $connectionScope): void
    {
        $key = $this->clinicKey($clinicId);
        if ($this->requestDepth > 0 && isset($this->requestReleases[$key])) {
            $this->verifiedWrites[$key.'|'.$connectionScope] = true;
        }
    }

    public function run(int $clinicId, callable $callback): mixed
    {
        return $this->acquire($this->clinicKey($clinicId), $callback);
    }

    public function runForDatabase(string $databaseName, callable $callback): mixed
    {
        $connection = DB::connection((new Clinic)->getConnectionName());
        $key = substr('database_operation:'.hash('sha256', $connection->getDatabaseName().'|'.$databaseName), 0, 64);

        return $this->acquire($key, $callback);
    }

    private function acquire(string $key, callable $callback): mixed
    {
        if (isset($this->held[$key])) {
            return $callback();
        }
        $release = $this->lease($key);
        try {
            return $callback();
        } finally {
            if (! isset($this->requestReleases[$key])) {
                $release();
            }
        }
    }

    private function clinicKey(int $clinicId): string
    {
        $connection = DB::connection((new Clinic)->getConnectionName());

        return substr('clinic_operation:'.hash('sha256', $connection->getDatabaseName().'|'.$clinicId), 0, 64);
    }

    /** Acquire on the primary connection: a replica cannot coordinate tenant cutover. */
    private function lease(string $key): Closure
    {
        $connection = DB::connection((new Clinic)->getConnectionName());

        if ($connection->getDriverName() === 'mysql') {
            $result = $connection->selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$key], false);
            if ((int) ($result->acquired ?? 0) !== 1) {
                throw new \Symfony\Component\HttpKernel\Exception\HttpException(409,
                    __('توجد عملية أخرى قيد التنفيذ على هذه العيادة. حاول مرة أخرى بعد قليل.'), null, ['Retry-After' => '5']);
            }

            return $this->held[$key] = function () use ($key, $connection): void {
                if (! isset($this->held[$key])) {
                    return;
                }
                unset($this->held[$key]);
                // MySQL also releases the lock if this worker's connection closes.
                $connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key], false);
            };
        }

        // SQLite runtimes share a local database. An OS lock has no expiring lease
        // and is released even if the PHP worker is killed.
        $directory = storage_path('framework/clinic-operation-locks');
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Unable to create clinic operation lock directory.');
        }
        $handle = fopen($directory.DIRECTORY_SEPARATOR.hash('sha256', $key).'.lock', 'c');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open clinic operation lock.');
        }
        $deadline = microtime(true) + 5;
        try {
            while (! flock($handle, LOCK_EX | LOCK_NB)) {
                if (microtime(true) >= $deadline) {
                    throw new \Symfony\Component\HttpKernel\Exception\HttpException(409,
                        __('توجد عملية أخرى قيد التنفيذ على هذه العيادة. حاول مرة أخرى بعد قليل.'), null, ['Retry-After' => '5']);
                }
                usleep(50_000);
            }
        } catch (\Throwable $exception) {
            fclose($handle);
            throw $exception;
        }

        return $this->held[$key] = function () use ($key, $handle): void {
            if (! isset($this->held[$key])) {
                return;
            }
            unset($this->held[$key]);
            flock($handle, LOCK_UN);
            fclose($handle);
        };
    }
}
