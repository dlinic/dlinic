<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Clinic;
use App\Services\Tenancy\ClinicOperationLock;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ClinicRequestWriteIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_writes_retain_the_operation_lease_through_the_outer_transaction_and_release_on_failure(): void
    {
        $clinic = Clinic::factory()->create();
        app(TenantManager::class)->setTenant($clinic);
        $locks = app(ClinicOperationLock::class);
        // Another worker (another PHP process with its own MySQL session) trying to take the clinic lock.
        // MySQL named locks are re-entrant within one session, so it must use its own connection.
        $competitor = fn (): bool => $this->otherSessionCanTakeClinicLock($locks, (int) $clinic->id);

        try {
            $locks->runForRequest(function () use ($locks, $competitor, $clinic): void {
                // A read-only request does not serialize other operations.
                $this->assertTrue($competitor());

                DB::transaction(function () use ($locks, $competitor, $clinic): void {
                    $locks->run($clinic->id, fn () => DB::table('patients')->insert([
                        'clinic_id' => $clinic->id, 'name' => 'Uncommitted request', 'phone' => '01099001122',
                    ]));
                    // Losing the cache/counter cannot allow cutover before commit.
                    Cache::flush();
                    $this->assertFalse($competitor(), 'Cutover entered an active write request.');
                    throw new \RuntimeException('Request failed before commit');
                });
            });
            $this->fail('Expected the request failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Request failed before commit', $exception->getMessage());
        }

        $this->assertDatabaseMissing('patients', ['phone' => '01099001122']);
        $this->assertTrue($competitor());
    }

    private function otherSessionCanTakeClinicLock(ClinicOperationLock $locks, int $clinicId): bool
    {
        $key = (new \ReflectionMethod($locks, 'clinicKey'))->invoke($locks, $clinicId);
        config(['database.connections.lock_competitor' => config('database.connections.'.DB::getDefaultConnection())]);
        $other = DB::connection('lock_competitor');
        $acquired = (int) $other->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$key])->acquired === 1;
        if ($acquired) {
            $other->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key]);
        }

        return $acquired;
    }
}
