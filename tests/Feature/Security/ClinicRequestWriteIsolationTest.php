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
        $competitor = new ClinicOperationLock;

        try {
            $locks->runForRequest(function () use ($locks, $competitor, $clinic): void {
                // A read-only request does not serialize other operations.
                $competitor->run($clinic->id, fn () => $this->assertTrue(true));

                DB::transaction(function () use ($locks, $competitor, $clinic): void {
                    $locks->run($clinic->id, fn () => DB::table('patients')->insert([
                        'clinic_id' => $clinic->id, 'name' => 'Uncommitted request', 'phone' => '01099001122',
                    ]));
                    // Losing the cache/counter cannot allow cutover before commit.
                    Cache::flush();
                    try {
                        $competitor->run($clinic->id, fn () => $this->fail('Cutover entered an active write request.'));
                        $this->fail('Expected an occupied clinic lock.');
                    } catch (HttpException $exception) {
                        $this->assertSame(409, $exception->getStatusCode());
                    }
                    throw new \RuntimeException('Request failed before commit');
                });
            });
            $this->fail('Expected the request failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Request failed before commit', $exception->getMessage());
        }

        $this->assertDatabaseMissing('patients', ['phone' => '01099001122']);
        $competitor->run($clinic->id, fn () => $this->assertTrue(true));
    }
}
