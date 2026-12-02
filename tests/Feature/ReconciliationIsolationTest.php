<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ReconciliationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unavailable_clinic_does_not_skip_the_next_clinic_and_the_command_reports_failure(): void
    {
        $blocked = Clinic::factory()->create();
        $healthy = Clinic::factory()->create();
        $manager = app(TenantManager::class);
        $visitedHealthy = false;
        $mock = \Mockery::mock(TenantManager::class)->makePartial();
        $mock->shouldReceive('runForRequiredClinicReadOnly')->with($blocked->id, \Mockery::type('callable'))
            ->once()->andThrow(new HttpException(409, 'Busy clinic'));
        $mock->shouldReceive('runForRequiredClinicReadOnly')->with($healthy->id, \Mockery::type('callable'))
            ->atLeast()->once()->andReturnUsing(function ($id, $callback) use ($manager, &$visitedHealthy) {
                $visitedHealthy = true;

                return $manager->runForRequiredClinicReadOnly($id, $callback);
            });
        app()->instance(TenantManager::class, $mock);

        $this->artisan('payments:reconcile')->assertExitCode(1);
        $this->assertTrue($visitedHealthy);
    }

    public function test_a_read_scan_rejects_raw_writes_and_explicit_operations_restore_the_read_context(): void
    {
        $clinic = Clinic::factory()->create();
        $manager = app(TenantManager::class);
        $manager->runForRequiredClinicReadOnly($clinic->id, function () use ($clinic, $manager): void {
            try {
                DB::table('patients')->insert(['clinic_id' => $clinic->id, 'name' => 'Forbidden scan write', 'phone' => '01099007777']);
                $this->fail('A read-only scan mutated a tenant table.');
            } catch (\LogicException $exception) {
                $this->assertStringContainsString('explicit writable clinic operation', $exception->getMessage());
            }
            $manager->runForRequiredClinic($clinic->id, fn () => DB::table('patients')->insert([
                'clinic_id' => $clinic->id, 'name' => 'Explicit operation', 'phone' => '01099008888',
            ]));
            try {
                DB::table('patients')->where('phone', '01099008888')->delete();
                $this->fail('The read context was not restored after an explicit operation.');
            } catch (\LogicException $exception) {
                $this->assertStringContainsString('explicit writable clinic operation', $exception->getMessage());
            }
        });
        $this->assertDatabaseMissing('patients', ['phone' => '01099007777']);
        $this->assertDatabaseHas('patients', ['phone' => '01099008888']);
    }
}
