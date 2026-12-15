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
        if (isset($this->requestReleases[$key])) {
            return;
        }
        if (isset($this->held[$key]) || ! $this->usesNamedLocks()) {
            // An inner operation may finish before the surrounding transaction.
            // Transfer its lease to the request rather than releasing it early.
            // (SQLite runtimes keep one exclusive lease per clinic.)
            $this->requestReleases[$key] = $this->held[$key] ?? $this->lease($key);

            return;
        }
        // Ordinary writing requests share the clinic: each holds one of SHARED_SLOTS slots, so
        // several can save at the same moment, while a database move or deletion (run(): the
        // gate plus every slot) still waits for all of them and keeps new ones out.
        $this->requestReleases[$key] = $this->sharedSlotLease($clinicId);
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

    /** Exclusive: no other operation and no writing request of this clinic runs meanwhile. */
    public function run(int $clinicId, callable $callback): mixed
    {
        return $this->acquire($this->clinicKey($clinicId), $callback, $clinicId);
    }

    public function runForDatabase(string $databaseName, callable $callback): mixed
    {
        $connection = DB::connection((new Clinic)->getConnectionName());
        $key = substr('database_operation:'.hash('sha256', $connection->getDatabaseName().'|'.$databaseName), 0, 64);

        return $this->acquire($key, $callback);
    }

    private function acquire(string $key, callable $callback, ?int $clinicId = null): mixed
    {
        if (isset($this->held[$key])) {
            return $callback();
        }
        $release = $clinicId !== null ? $this->exclusiveClinicLease($clinicId) : $this->lease($key);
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

    /** How many writing requests of one clinic may run at the same moment. */
    public const SHARED_SLOTS = 8;

    private const WAIT_SECONDS = 5;

    /** @return list<string> */
    private function slotKeys(int $clinicId): array
    {
        $hash = hash('sha256', DB::connection((new Clinic)->getConnectionName())->getDatabaseName().'|'.$clinicId);

        return array_map(fn (int $slot): string => substr("clinic_slot:{$slot}:{$hash}", 0, 64), range(0, self::SHARED_SLOTS - 1));
    }

    private function usesNamedLocks(): bool
    {
        return DB::connection((new Clinic)->getConnectionName())->getDriverName() === 'mysql';
    }

    private function busy(): \Symfony\Component\HttpKernel\Exception\HttpException
    {
        return new \Symfony\Component\HttpKernel\Exception\HttpException(409,
            __('توجد عملية أخرى قيد التنفيذ على هذه العيادة. حاول مرة أخرى بعد قليل.'), null, ['Retry-After' => '5']);
    }

    private function namedLock(\Illuminate\Database\Connection $connection, string $key, int $waitSeconds): bool
    {
        return (int) ($connection->selectOne('SELECT GET_LOCK(?, ?) AS acquired', [$key, max(0, $waitSeconds)], false)->acquired ?? 0) === 1;
    }

    private function releaseNamedLock(\Illuminate\Database\Connection $connection, string $key): void
    {
        $connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key], false);
    }

    /** The gate and every slot: waits for the clinic's writing requests to finish and keeps new ones out. */
    private function exclusiveClinicLease(int $clinicId): Closure
    {
        $gate = $this->clinicKey($clinicId);
        $releaseGate = $this->lease($gate);
        if (! $this->usesNamedLocks()) {
            return $releaseGate;
        }

        $connection = DB::connection((new Clinic)->getConnectionName());
        $deadline = microtime(true) + self::WAIT_SECONDS;
        $acquired = [];
        try {
            foreach ($this->slotKeys($clinicId) as $slot) {
                // A slot this session already holds (its own request write) is taken again: named locks nest.
                if (! $this->namedLock($connection, $slot, (int) ceil($deadline - microtime(true)))) {
                    throw $this->busy();
                }
                $acquired[] = $slot;
            }
        } catch (\Throwable $exception) {
            foreach ($acquired as $slot) {
                $this->releaseNamedLock($connection, $slot);
            }
            $releaseGate();
            throw $exception;
        }

        return $this->held[$gate] = function () use ($gate, $acquired, $connection, $releaseGate): void {
            if (! isset($this->held[$gate])) {
                return;
            }
            foreach ($acquired as $slot) {
                $this->releaseNamedLock($connection, $slot);
            }
            $releaseGate();
        };
    }

    /** One free slot, taken after passing the gate (so a waiting move or deletion is not starved). */
    private function sharedSlotLease(int $clinicId): Closure
    {
        $connection = DB::connection((new Clinic)->getConnectionName());
        $gate = $this->clinicKey($clinicId);
        if (! $this->namedLock($connection, $gate, self::WAIT_SECONDS)) {
            throw $this->busy();
        }
        try {
            $slots = $this->slotKeys($clinicId);
            $start = random_int(0, count($slots) - 1);
            $taken = null;
            for ($offset = 0; $offset < count($slots) && $taken === null; $offset++) {
                $candidate = $slots[($start + $offset) % count($slots)];
                if ($this->namedLock($connection, $candidate, 0)) {
                    $taken = $candidate;
                }
            }
            // Every slot busy: wait for one.
            if ($taken === null && $this->namedLock($connection, $slots[$start], self::WAIT_SECONDS)) {
                $taken = $slots[$start];
            }
            if ($taken === null) {
                throw $this->busy();
            }
        } finally {
            $this->releaseNamedLock($connection, $gate);
        }

        $released = false;

        return function () use ($connection, $taken, &$released): void {
            if ($released) {
                return;
            }
            $released = true;
            // MySQL also releases the lock if this worker's connection closes.
            $this->releaseNamedLock($connection, $taken);
        };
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
