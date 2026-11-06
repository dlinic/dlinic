<?php

namespace Tests\Feature\Performance;

use App\Services\Mobile\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClinicFlowQueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('specialties')) {
            $this->artisan('migrate', ['--force' => true]);
        }
        if (! Schema::hasTable('patients')) {
            $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);
        }
    }

    public function test_directory_and_empty_slot_queries_stay_within_budget(): void
    {
        $queryCount = 0;
        DB::listen(static function () use (&$queryCount): void {
            $queryCount++;
        });

        $service = app(BookingService::class);
        $this->assertSame([], $service->getAvailableBranches(999999));
        $this->assertSame([], $service->getAvailableServices(999999));

        // These fail-closed paths are used by the mobile empty state and should not
        // fan out into unbounded fallback queries when a clinic has no catalog.
        $this->assertLessThanOrEqual(8, $queryCount);
    }
}
